"""Digital signature inspection using pyHanko.

Status taxonomy (never conflated):
  NO_SIGNATURE, INVALID, VALID_UNTRUSTED, TRUSTED_VALID, UNVERIFIABLE
Trust requires explicit trust roots supplied by the operator (TRUST_ROOTS_DIR);
without them a cryptographically valid signature is at most VALID_UNTRUSTED.
"""
from __future__ import annotations

import io
import os
from pathlib import Path
from typing import Any

from pyhanko.pdf_utils.reader import PdfFileReader
from pyhanko.sign.validation import validate_pdf_signature
from pyhanko_certvalidator import ValidationContext
from pyhanko.keys import load_cert_from_pemder

SUMMARIES = {
    "NO_SIGNATURE": "The document has no digital signature.",
    "INVALID": "A signature is present but failed cryptographic validation (document altered or signature malformed).",
    "VALID_UNTRUSTED": "Signature is cryptographically valid, but the certificate chain is not trusted by the configured trust roots.",
    "TRUSTED_VALID": "Signature is valid and the certificate chains to a configured trust root.",
    "UNVERIFIABLE": "A signature exists but could not be evaluated.",
}


def _trust_roots() -> list:
    d = os.environ.get("TRUST_ROOTS_DIR")
    roots = []
    if d and Path(d).is_dir():
        for p in Path(d).iterdir():
            if p.suffix.lower() in (".pem", ".crt", ".cer", ".der"):
                try:
                    roots.append(load_cert_from_pemder(str(p)))
                except Exception:
                    pass
    return roots


def _cert_info(cert) -> dict[str, Any]:
    return {
        "subject": cert.subject.human_friendly,
        "issuer": cert.issuer.human_friendly,
        "serial": hex(cert.serial_number),
        "not_before": cert["tbs_certificate"]["validity"]["not_before"].native.isoformat(),
        "not_after": cert["tbs_certificate"]["validity"]["not_after"].native.isoformat(),
        "self_signed": cert.self_signed != "no",
    }


def inspect_signatures(data: bytes) -> dict[str, Any]:
    try:
        reader = PdfFileReader(io.BytesIO(data), strict=False)
        sigs = reader.embedded_signatures
    except Exception as e:  # malformed
        return {"count": 0, "overall_status": "UNVERIFIABLE", "summary": f"Signature scan failed: {e}", "signatures": []}
    if not sigs:
        return {"count": 0, "overall_status": "NO_SIGNATURE", "summary": SUMMARIES["NO_SIGNATURE"], "signatures": []}

    roots = _trust_roots()
    out, statuses = [], []
    for s in sigs:
        entry: dict[str, Any] = {"field": s.field_name, "byte_range": list(s.byte_range) if s.byte_range else None}
        try:
            entry["signer_cert"] = _cert_info(s.signer_cert)
            entry["chain_certs"] = [_cert_info(c) for c in s.other_embedded_certs]
        except Exception:
            pass
        try:
            vc = ValidationContext(trust_roots=roots, allow_fetching=False) if roots else \
                ValidationContext(trust_roots=[], allow_fetching=False)
            st = validate_pdf_signature(s, signer_validation_context=vc if roots else None)
            entry.update({
                "intact": bool(st.intact), "valid": bool(st.valid),
                "trusted": bool(st.trusted), "coverage": st.coverage.name,
                "modification_level": st.modification_level.name if st.modification_level else None,
                "signing_time": st.signer_reported_dt.isoformat() if st.signer_reported_dt else None,
                "timestamp_token": bool(st.timestamp_validity),
                "timestamp_valid": bool(st.timestamp_validity and st.timestamp_validity.valid),
                "revocation": "not checked (offline mode)",
                "trust_roots_configured": bool(roots),
            })
            if not (st.intact and st.valid):
                status = "INVALID"
            elif st.trusted:
                status = "TRUSTED_VALID"
            else:
                status = "VALID_UNTRUSTED"
        except Exception as e:
            entry["error"] = str(e)
            status = "UNVERIFIABLE"
        entry["status"] = status
        statuses.append(status)
        out.append(entry)

    for worst in ("INVALID", "UNVERIFIABLE", "VALID_UNTRUSTED", "TRUSTED_VALID"):
        if worst in statuses:
            overall = worst
            break
    return {"count": len(out), "overall_status": overall, "summary": SUMMARIES[overall], "signatures": out,
            "note": "Revocation (OCSP/CRL) is not checked in offline mode."}
