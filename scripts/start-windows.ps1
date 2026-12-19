# Starts analyzer (8001), API (8000) and frontend (3000) in separate windows.
$root = Split-Path -Parent $PSScriptRoot
$token = "dev-only-change-me"   # must match ANALYZER_TOKEN in backend\.env
Start-Process powershell -WorkingDirectory "$root\analyzer" -ArgumentList "-NoExit","-Command","`$env:ANALYZER_TOKEN='$token'; .\.venv\Scripts\uvicorn app.main:app --port 8001"
Start-Process powershell -WorkingDirectory "$root\backend"  -ArgumentList "-NoExit","-Command","php artisan serve --port 8000"
Start-Process powershell -WorkingDirectory "$root\frontend" -ArgumentList "-NoExit","-Command","npm run dev"
Write-Host "Open http://localhost:3000"
