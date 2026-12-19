import json
import os

from fastapi import Depends, FastAPI, File, Form, Header, HTTPException, UploadFile
from fastapi.responses import Response

from .analyzer import analyze_pdf
from .qa import compare_pdfs, render_page_png
from .testsigner import sign_for_testing

MAX_BYTES = int(os.environ.get("MAX_PDF_BYTES", 15 * 1024 * 1024))
app = FastAPI(title="Bank Statement Studio PDF Analyzer", docs_url=None, redoc_url=None)


def auth(x_service_token: str | None = Header(default=None)):
    expected = os.environ.get("ANALYZER_TOKEN")
    if not expected or x_service_token != expected:
        raise HTTPException(401, "invalid service token")


def read_pdf(f: UploadFile) -> bytes:
    data = f.file.read(MAX_BYTES + 1)
    if len(data) > MAX_BYTES:
        raise HTTPException(413, "file too large")
    if b"%PDF-" not in data[:1024]:
        raise HTTPException(422, "not a PDF")
    return data


@app.get("/health")
def health():
    return {"status": "ok"}


@app.post("/analyze", dependencies=[Depends(auth)])
def analyze(file: UploadFile = File(...)):
    data = read_pdf(file)
    try:
        return analyze_pdf(data, file.filename or "upload.pdf")
    except Exception as e:
        raise HTTPException(422, f"cannot analyze: {e}")


@app.post("/qa/compare", dependencies=[Depends(auth)])
def qa(candidate: UploadFile = File(...), baseline: UploadFile | None = File(None), spec: str = Form("{}")):
    c = read_pdf(candidate)
    b = read_pdf(baseline) if baseline else None
    try:
        return compare_pdfs(c, b, json.loads(spec))
    except Exception as e:
        raise HTTPException(422, f"cannot compare: {e}")


@app.post("/render", dependencies=[Depends(auth)])
def render(file: UploadFile = File(...), page: int = Form(1)):
    try:
        return Response(render_page_png(read_pdf(file), page), media_type="image/png")
    except ValueError as e:
        raise HTTPException(422, str(e))


@app.post("/sign-test", dependencies=[Depends(auth)])
def sign_test(file: UploadFile = File(...)):
    try:
        return Response(sign_for_testing(read_pdf(file)), media_type="application/pdf")
    except PermissionError as e:
        raise HTTPException(403, str(e))
