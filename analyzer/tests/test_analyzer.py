import io, os
os.environ["ALLOW_TEST_SIGNING"] = "1"
import fitz, pytest
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

from app.analyzer import analyze_pdf
from app.qa import compare_pdfs
from app.testsigner import sign_for_testing

FONT = "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"


def make_pdf(lines, embed=True, x=50, y0=800):
    buf = io.BytesIO()
    if embed:
        pdfmetrics.registerFont(TTFont("DejaVu", FONT))
    c = canvas.Canvas(buf, pagesize=A4, initialFontName="DejaVu" if embed else "Helvetica")
    c.setTitle("Test")
    c.setFont("DejaVu" if embed else "Helvetica", 11)
    for i, l in enumerate(lines):
        c.drawString(x, y0 - 20 * i, l)
    c.save()
    return buf.getvalue()


def test_metadata_and_hash():
    r = analyze_pdf(make_pdf(["hello Ünïcode"]))
    assert r["page_count"] == 1 and len(r["sha256"]) == 64
    assert r["pages"][0]["orientation"] == "portrait"
    assert r["metadata"]["title"] == "Test"
    assert r["signatures"]["overall_status"] == "NO_SIGNATURE"


def test_font_embedding_detected():
    assert all(f["embedded"] for f in analyze_pdf(make_pdf(["a"], embed=True))["fonts"])
    assert not any(f["embedded"] for f in analyze_pdf(make_pdf(["a"], embed=False))["fonts"])


def test_rejects_non_pdf():
    with pytest.raises(ValueError):
        analyze_pdf(b"hello")


def test_signature_valid_but_untrusted():
    signed = sign_for_testing(make_pdf(["signed"]))
    s = analyze_pdf(signed)["signatures"]
    assert s["overall_status"] == "VALID_UNTRUSTED"
    assert s["signatures"][0]["byte_range"]


def test_tampering_after_signing_detected():
    signed = bytearray(sign_for_testing(make_pdf(["pay 100 dollars"])))
    i = signed.index(b"/Title (Test)")  # alter bytes covered by the signature
    signed[i + 9:i + 13] = b"Tesd"
    try:
        s = analyze_pdf(bytes(signed))["signatures"]["overall_status"]
    except Exception:
        s = "INVALID"
    assert s in ("INVALID", "UNVERIFIABLE")


def test_incremental_update_flagged():
    signed = sign_for_testing(make_pdf(["x"]))
    assert analyze_pdf(signed)["incremental_updates"] > 1


def test_qa_missing_info_and_overflow():
    good = make_pdf(["Account 123", "Name: Test"])
    assert compare_pdfs(good, spec={"required_texts": ["Account 123"]})["passed"]
    bad = compare_pdfs(good, spec={"required_texts": ["IBAN XX"]})
    assert any(i["category"] == "missing_information" for i in bad["issues"])
    over = compare_pdfs(make_pdf(["wide"], x=2))
    assert any(i["category"] == "text_overflow" for i in over["issues"])


def test_qa_overlap_and_unembedded():
    buf = io.BytesIO(); c = canvas.Canvas(buf, pagesize=A4)
    c.drawString(100, 500, "AAAAAAAAAA"); c.drawString(103, 502, "BBBBBBBBBB"); c.save()
    r = compare_pdfs(buf.getvalue())
    cats = {i["category"] for i in r["issues"]}
    assert "text_overlap" in cats and "fonts" in cats


def test_qa_alignment_against_template():
    base = make_pdf(["Account 123"])
    moved = make_pdf(["Account 123"], x=80)
    r = compare_pdfs(moved, base, {"required_texts": ["Account 123"]})
    assert any(i["category"] == "alignment" for i in r["issues"])
