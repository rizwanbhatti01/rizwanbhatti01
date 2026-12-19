"""Technical PDF analysis. Reports facts only; never asserts bank authenticity."""
from __future__ import annotations

import hashlib
import io
import re
from typing import Any

import fitz  # PyMuPDF
from pypdf import PdfReader

from .signatures import inspect_signatures

DISCLAIMER = (
    "Technical properties (metadata, fonts, hashes, signatures) describe the file only. "
    "They do not prove that a document was issued by a bank."
)


def _pdf_version(data: bytes) -> str | None:
    m = re.match(rb"%PDF-(\d\.\d)", data[:1024])
    return m.group(1).decode() if m else None


def _fonts(doc: fitz.Document) -> list[dict[str, Any]]:
    seen: dict[tuple, dict[str, Any]] = {}
    for pno in range(doc.page_count):
        for f in doc.get_page_fonts(pno, full=True):
            xref, ext, ftype, basefont, name, encoding = f[0], f[1], f[2], f[3], f[4], f[5]
            key = (basefont, ftype)
            if key in seen:
                seen[key]["pages"].append(pno + 1)
                continue
            # Embedded if a font file stream exists (ext != 'n/a')
            embedded = ext not in ("n/a", "", None)
            subset = bool(re.match(r"^[A-Z]{6}\+", basefont or ""))
            seen[key] = {
                "name": basefont, "type": ftype, "encoding": encoding,
                "embedded": embedded, "subset": subset, "file_format": ext if embedded else None,
                "pages": [pno + 1],
            }
    return list(seen.values())


def _images(doc: fitz.Document) -> list[dict[str, Any]]:
    out, seen = [], set()
    for pno in range(doc.page_count):
        for img in doc.get_page_images(pno, full=True):
            xref = img[0]
            if xref in seen:
                continue
            seen.add(xref)
            try:
                info = doc.extract_image(xref)
                fmt = info.get("ext")
            except Exception:
                info, fmt = {}, None
            out.append({
                "xref": xref, "page": pno + 1, "width": img[2], "height": img[3],
                "bpc": img[4], "colorspace": img[5], "filter": img[-1] if img else None,
                "format": fmt, "bytes": len(info.get("image", b"")) if info else None,
            })
    return out


def _permissions(doc: fitz.Document) -> dict[str, bool]:
    p = doc.permissions
    return {
        "print": bool(p & fitz.PDF_PERM_PRINT),
        "modify": bool(p & fitz.PDF_PERM_MODIFY),
        "copy": bool(p & fitz.PDF_PERM_COPY),
        "annotate": bool(p & fitz.PDF_PERM_ANNOTATE),
    }


def _has_js(reader: PdfReader, doc: fitz.Document) -> bool:
    try:
        root = reader.trailer["/Root"]
        if "/Names" in root and "/JavaScript" in root["/Names"]:
            return True
        if "/OpenAction" in root:
            oa = root["/OpenAction"].get_object()
            if hasattr(oa, "get") and oa.get("/S") == "/JavaScript":
                return True
        for page in reader.pages:
            for a in page.get("/Annots", []) or []:
                act = a.get_object().get("/A")
                if act and act.get_object().get("/S") == "/JavaScript":
                    return True
    except Exception:
        pass
    return False


def _attachments(reader: PdfReader) -> list[dict[str, Any]]:
    try:
        return [
            {"name": n, "bytes": sum(len(c) for c in contents)}
            for n, contents in reader.attachments.items()
        ]
    except Exception:
        return []


def _xmp(reader: PdfReader) -> dict[str, Any]:
    try:
        meta = reader.xmp_metadata
    except Exception:
        meta = None
    if meta is None:
        return {"present": False}
    return {
        "present": True,
        "producer": getattr(meta, "pdf_producer", None),
        "creator_tool": getattr(meta, "xmp_creator_tool", None),
        "create_date": str(getattr(meta, "xmp_create_date", "") or "") or None,
        "modify_date": str(getattr(meta, "xmp_modify_date", "") or "") or None,
        "title": None,
    }


def analyze_pdf(data: bytes, filename: str = "upload.pdf") -> dict[str, Any]:
    sha256 = hashlib.sha256(data).hexdigest()
    base = {"filename": filename, "size_bytes": len(data), "sha256": sha256,
            "pdf_version": _pdf_version(data), "disclaimer": DISCLAIMER}
    if not data.startswith(b"%PDF-") and b"%PDF-" not in data[:1024]:
        raise ValueError("Not a PDF file (missing %PDF- header)")

    doc = fitz.open(stream=data, filetype="pdf")
    encrypted = doc.is_encrypted
    base["encryption"] = {"encrypted": encrypted, "needs_password": doc.needs_pass}
    if doc.needs_pass:
        base.update({"page_count": None, "notes": ["Password required; no further inspection."]})
        return base
    reader = PdfReader(io.BytesIO(data))

    md = doc.metadata or {}
    pages = []
    for i, page in enumerate(doc):
        r = page.rect
        w_pt, h_pt = r.width, r.height
        pages.append({
            "page": i + 1, "width_pt": round(w_pt, 2), "height_pt": round(h_pt, 2),
            "width_mm": round(w_pt / 72 * 25.4, 1), "height_mm": round(h_pt / 72 * 25.4, 1),
            "orientation": "landscape" if w_pt > h_pt else "portrait", "rotation": page.rotation,
            "text_chars": len(page.get_text("text").strip()),
        })

    annots, links = [], []
    for i, page in enumerate(doc):
        for a in page.annots() or []:
            annots.append({"page": i + 1, "type": a.type[1]})
        for l in page.get_links():
            if l.get("uri"):
                links.append({"page": i + 1, "uri": l["uri"]})

    form_fields = []
    try:
        for name, f in (reader.get_fields() or {}).items():
            form_fields.append({"name": name, "type": str(f.get("/FT")), "has_value": f.get("/V") is not None})
    except Exception:
        pass

    base.update({
        "page_count": doc.page_count,
        "pages": pages,
        "metadata": {
            "title": md.get("title") or None, "author": md.get("author") or None,
            "subject": md.get("subject") or None, "keywords": md.get("keywords") or None,
            "creator": md.get("creator") or None, "producer": md.get("producer") or None,
            "creation_date": md.get("creationDate") or None, "modification_date": md.get("modDate") or None,
        },
        "xmp": _xmp(reader),
        "fonts": _fonts(doc),
        "images": _images(doc),
        "annotations": annots,
        "form_fields": form_fields,
        "embedded_files": _attachments(reader),
        "javascript_present": _has_js(reader, doc),
        "encryption": {"encrypted": encrypted, "needs_password": False,
                       "permissions": _permissions(doc)},
        "hyperlinks": links,
        "incremental_updates": data.count(b"%%EOF"),
        "signatures": inspect_signatures(data),
    })
    base["findings"] = _findings(base)
    return base


def _findings(r: dict[str, Any]) -> list[dict[str, str]]:
    f: list[dict[str, str]] = []
    def add(sev, msg): f.append({"severity": sev, "message": msg})
    nonembedded = [x["name"] for x in r["fonts"] if not x["embedded"]]
    if nonembedded:
        add("warning", f"Fonts not embedded: {', '.join(nonembedded)}")
    if r["fonts"] and not nonembedded:
        add("info", "All fonts are embedded.")
    if r["javascript_present"]:
        add("warning", "Document contains JavaScript.")
    if r["embedded_files"]:
        add("warning", f"{len(r['embedded_files'])} embedded file(s) present.")
    if r["incremental_updates"] > 1:
        add("review", f"File has {r['incremental_updates']} %%EOF markers (incremental updates). "
                      "This can be legitimate (signing) or indicate post-issue edits.")
    if all(p["text_chars"] == 0 for p in r["pages"]):
        add("warning", "No extractable text (scanned or image-only document).")
    sigs = r["signatures"]
    add("info", f"Signature status: {sigs['overall_status']} — {sigs['summary']}")
    return f
