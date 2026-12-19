# Bank Statement Studio

Internal tooling for an authorized bank team: statement PDF generation with configurable branding, a PDF technical
analyzer, PDF quality assurance against **your own** approved templates, and a digital-signing architecture.

| Part | Path | Stack |
|---|---|---|
| Frontend | `frontend/` | Next.js 16, TypeScript, Tailwind |
| API | `backend/` | Laravel 13 REST API, Sanctum tokens, SQLite (local) / Oracle (production, read-only) |
| PDF analysis + QA | `analyzer/` | Python, FastAPI, PyMuPDF, pypdf, pyHanko |

## Key design rules
* **Fixtures vs. bank records** – local data is a *test fixture*. Fixture statements are tagged internally (`statements.is_demo`,
  reference `BSS-FX-…`, PDF keyword `test-fixture`, footer provenance line) and can never be bank-verified. Official issuance
  (`LedgerRepository` → Oracle) requires verified KYC address + unlocked production + authoritative ledger; fixtures cannot pass that path.
* There is no diagonal watermark; the PDF is clean. Documents *not* built from authorized bank records carry a small footer
  provenance line (`config/bank.php → fixture_provenance_text`). This is intentional so fixture output can't be mistaken for a bank-issued record.
* **Production is locked** until every `AUTH_*` reference is set *and* `PRODUCTION_ENABLED=true` and `APP_MODE=production`. The software only records references; it never grants authorization.
* No manual balance/address/transaction editing exists in production mode; `address_verified` is not settable through the API.
* No cloning of other institutions' identity, metadata, signatures or certificates. QA compares against templates you create.
* Signing is disabled by default (`SIGNING_DRIVER=none`). `test` = isolated self-signed signer (never trusted). `hsm` = future.

## Run locally
Requirements: PHP 8.3 (+sqlite, mbstring, dom, gd, bcmath), Composer, Node 20+, Python 3.11+.
On Windows 11 use the same commands in PowerShell (`py -m venv`, `.\venv\Scripts\activate`).

```bash
# 1. Analyzer service (port 8001)
cd analyzer && python -m venv .venv && source .venv/bin/activate && pip install -r requirements.txt
ANALYZER_TOKEN=dev-only-change-me uvicorn app.main:app --port 8001      # add ALLOW_TEST_SIGNING=1 for the isolated test signer

# 2. API (port 8000)
cd backend && composer install && cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan serve --port 8000        # set SIGNING_DRIVER=test in .env to try test signing

# 3. Frontend (port 3000)
cd frontend && npm install && cp .env.example .env.local && npm run dev
# The UI calls /api on its own origin; Next proxies to Laravel (BACKEND_URL, default http://127.0.0.1:8000) - no CORS needed.
```
Seeded local users (password `ChangeMe-Local-123`, **change/remove outside a laptop**): `super@`, `admin@`, `dev@`, `auditor@`, `viewer@` `studio.test`.

Helper scripts: `scripts/setup-windows.ps1`, `scripts/start-windows.ps1` (Windows 11), `scripts/start-linux.sh`.

## Tests
```bash
cd backend && php artisan test            # decimal math, missing-address block, PDF generation/font embedding, RBAC, masking, audit chain, signing default
cd analyzer && pytest                     # metadata, fonts, hash, signature valid/untrusted/tampered, QA overflow/overlap/alignment
```

## Features
* **Generator** – A4 PDF via replaceable `PdfEngine` (Dompdf, embedded DejaVu subset, Unicode, wrapped addresses, repeated table headers, page X of Y, multi-page), live branding preview, authenticated + audited download.
* **Analyzer** – version, size, pages/dimensions, metadata, XMP, fonts (embedded/subset), images, annotations, forms, attachments, JavaScript, encryption/permissions, links, `%%EOF` count, SHA-256, signatures
  (`NO_SIGNATURE` / `INVALID` / `VALID_UNTRUSTED` / `TRUSTED_VALID` / `UNVERIFIABLE`; trust only with roots in `TRUST_ROOTS_DIR`; revocation not checked offline). JSON report download.
* **QA** – required text, safe-area overflow, text overlap, non-embedded fonts, page size, alignment/logo drift and pixel diff vs your approved baseline PDF.
* **Security** – Sanctum bearer tokens (no cookies ⇒ no CSRF surface; CORS limited to `FRONTEND_URL`), role/ability matrix (`app/Support/Roles.php`), login/API/upload rate limits, validated uploads, masking, hash-chained audit log, private storage.

## Docs
`docs/ORACLE_INTEGRATION.md`, `docs/PRODUCTION_CHECKLIST.md`, `docs/SECURITY_CHECKLIST.md`, `docs/SIGNING.md`.

## Remaining work
* Oracle adapter needs `yajra/laravel-oci8` and DBA-approved views/columns (see guide); untested without a bank DB.
* HSM/PKCS#11 signer, trusted timestamps, OCSP/CRL checks.
* Verification portal on a bank-controlled domain + QR (endpoint stub `GET /api/verify/{ref}` returns minimal data only).
* Retention/deletion jobs, MFA/SSO, automated E2E browser tests (a manual browser pass was only partly possible; see below).
* Revocation (admin/super admin, audited, reflected by `/api/verify`) and DB-level append-only audit triggers (SQLite) are implemented; port the triggers to Oracle for production.
