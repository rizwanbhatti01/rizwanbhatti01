#!/usr/bin/env bash
# Start all three services (Linux/macOS). Stop with Ctrl+C.
set -e; root="$(cd "$(dirname "$0")/.." && pwd)"
trap 'kill 0' EXIT
(cd "$root/analyzer" && ANALYZER_TOKEN="${ANALYZER_TOKEN:-dev-only-change-me}" ${PYBIN:-.venv/bin}/uvicorn app.main:app --port 8001) &
(cd "$root/backend" && php artisan serve --port 8000) &
(cd "$root/frontend" && npm run dev) &
wait
