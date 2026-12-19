"""PDF quality assurance: compare a generated PDF against OUR OWN approved template.

The template is (a) a JSON spec of expectations and (b) optionally an approved
baseline PDF. Nothing here copies metadata/identifiers from any PDF.
"""
from __future__ import annotations

from typing import Any

import fitz

from .analyzer import analyze_pdf

DEFAULT_SPEC = {
    "page_width_pt": 595.28, "page_height_pt": 841.89, "size_tolerance_pt": 2.0,
    "margin_pt": 18.0, "required_texts": [], "require_embedded_fonts": True,
    "position_tolerance_pt": 4.0, "overlap_min_area_pt2": 4.0,
}


def _spans(page: fitz.Page):
    for b in page.get_text("dict")["blocks"]:
        for l in b.get("lines", []):
            for s in l["spans"]:
                if s["text"].strip():
                    yield fitz.Rect(s["bbox"]), s["text"], s["font"], s["size"]


def _find(page: fitz.Page, text: str):
    r = page.search_for(text)
    return r[0] if r else None


def compare_pdfs(candidate: bytes, baseline: bytes | None = None, spec: dict | None = None) -> dict[str, Any]:
    sp = {**DEFAULT_SPEC, **(spec or {})}
    issues: list[dict[str, Any]] = []

    def issue(sev, cat, msg, **extra):
        issues.append({"severity": sev, "category": cat, "message": msg, **extra})

    doc = fitz.open(stream=candidate, filetype="pdf")
    info = analyze_pdf(candidate)
    page_texts = [p.get_text("text") for p in doc]
    full_text = "\n".join(page_texts)

    # page geometry
    for i, p in enumerate(doc):
        w, h = p.rect.width, p.rect.height
        if abs(w - sp["page_width_pt"]) > sp["size_tolerance_pt"] or abs(h - sp["page_height_pt"]) > sp["size_tolerance_pt"]:
            issue("error", "page_size", f"Page {i+1} is {w:.1f}x{h:.1f}pt; expected {sp['page_width_pt']}x{sp['page_height_pt']}pt")

    # fonts
    if sp["require_embedded_fonts"]:
        for f in info["fonts"]:
            if not f["embedded"]:
                issue("error", "fonts", f"Font '{f['name']}' is not embedded")

    # required information present
    for t in sp["required_texts"]:
        if t not in full_text and not any(doc[i].search_for(t) for i in range(doc.page_count)):
            issue("error", "missing_information", f"Required text not found: '{t}'")

    # overflow / clipping + overlap
    m = sp["margin_pt"]
    for i, p in enumerate(doc):
        safe = fitz.Rect(m, m, p.rect.width - m, p.rect.height - m)
        spans = list(_spans(p))
        for r, txt, font, size in spans:
            if r.x0 < safe.x0 - 0.5 or r.x1 > safe.x1 + 0.5 or r.y0 < safe.y0 - 0.5 or r.y1 > safe.y1 + 0.5:
                issue("error", "text_overflow", f"Page {i+1}: text outside safe area: '{txt[:40]}'", page=i + 1)
        for a in range(len(spans)):
            for b in range(a + 1, len(spans)):
                inter = spans[a][0] & spans[b][0]
                if not inter.is_empty and inter.get_area() > sp["overlap_min_area_pt2"]:
                    issue("error", "text_overlap", f"Page {i+1}: '{spans[a][1][:25]}' overlaps '{spans[b][1][:25]}'", page=i + 1)

    # baseline comparison
    visual = None
    if baseline:
        bdoc = fitz.open(stream=baseline, filetype="pdf")
        binfo = analyze_pdf(baseline)
        if bdoc.page_count != doc.page_count:
            issue("info", "page_count", f"Page count differs: candidate {doc.page_count}, baseline {bdoc.page_count} (may be due to data volume)")
        bfonts = {f["name"].split("+")[-1] for f in binfo["fonts"]}
        cfonts = {f["name"].split("+")[-1] for f in info["fonts"]}
        for n in sorted(bfonts - cfonts):
            issue("warning", "fonts", f"Font in approved template not used: {n}")
        for n in sorted(cfonts - bfonts):
            issue("warning", "fonts", f"Font not in approved template: {n}")
        # anchor alignment on page 1
        tol = sp["position_tolerance_pt"]
        for t in sp["required_texts"]:
            rb, rc = _find(bdoc[0], t), _find(doc[0], t)
            if rb and rc and (abs(rb.x0 - rc.x0) > tol or abs(rb.y0 - rc.y0) > tol):
                issue("warning", "alignment", f"'{t}' moved by dx={rc.x0-rb.x0:.1f}, dy={rc.y0-rb.y0:.1f}pt vs template")
            elif rb and not rc:
                issue("error", "missing_information", f"'{t}' present in template but missing in candidate")
        # logo / image placement
        bi, ci = bdoc[0].get_image_info(), doc[0].get_image_info()
        if len(bi) != len(ci):
            issue("warning", "layout", f"Image count on page 1 differs (template {len(bi)}, candidate {len(ci)})")
        else:
            for a, b in zip(bi, ci):
                ra, rb2 = fitz.Rect(a["bbox"]), fitz.Rect(b["bbox"])
                if max(abs(ra.x0-rb2.x0), abs(ra.y0-rb2.y0), abs(ra.width-rb2.width), abs(ra.height-rb2.height)) > tol:
                    issue("warning", "layout", "Image/logo position or size differs from template")
        # coarse visual diff on page 1
        pa = bdoc[0].get_pixmap(dpi=50, colorspace=fitz.csGRAY)
        pb = doc[0].get_pixmap(dpi=50, colorspace=fitz.csGRAY)
        if (pa.width, pa.height) == (pb.width, pb.height):
            diff = sum(abs(x - y) for x, y in zip(pa.samples, pb.samples)) / (255 * len(pa.samples))
            visual = {"page1_mean_pixel_difference": round(diff, 4),
                      "note": "Content differs by design when data differs; use as a regression hint only."}

    summary = {"errors": sum(i["severity"] == "error" for i in issues),
               "warnings": sum(i["severity"] == "warning" for i in issues),
               "infos": sum(i["severity"] == "info" for i in issues)}
    return {"passed": summary["errors"] == 0, "summary": summary, "issues": issues,
            "candidate": {"pages": doc.page_count, "sha256": info["sha256"],
                          "fonts": [f["name"] for f in info["fonts"]]},
            "visual": visual, "spec": sp}


def render_page_png(data: bytes, page: int = 1, dpi: int = 110) -> bytes:
    doc = fitz.open(stream=data, filetype="pdf")
    if not 1 <= page <= doc.page_count:
        raise ValueError("page out of range")
    return doc[page - 1].get_pixmap(dpi=dpi).tobytes("png")
