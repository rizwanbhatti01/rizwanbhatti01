# Bank Statement Studio - Windows 11 local setup (PowerShell). Run from the repository root.
$ErrorActionPreference = "Stop"
function Need($c, $hint) { if (-not (Get-Command $c -ErrorAction SilentlyContinue)) { throw "Missing '$c'. $hint" } }
Need php "Install PHP 8.3 (enable extensions: sqlite3, pdo_sqlite, mbstring, dom, gd, bcmath, fileinfo, zip, curl)."
Need composer "https://getcomposer.org"; Need node "Install Node 20+"; Need py "Install Python 3.11+ (py launcher)"

Write-Host "== Analyzer =="
Push-Location analyzer
py -m venv .venv; .\.venv\Scripts\python -m pip install -r requirements.txt
Pop-Location

Write-Host "== Backend =="
Push-Location backend
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
if (-not (Test-Path database\database.sqlite)) { New-Item database\database.sqlite -ItemType File | Out-Null }
php artisan migrate --seed --force
Pop-Location

Write-Host "== Frontend =="
Push-Location frontend
npm install
if (-not (Test-Path .env.local)) { Copy-Item .env.example .env.local }
Pop-Location
Write-Host "Done. Start everything with: .\scripts\start-windows.ps1"
