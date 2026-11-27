$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$dataDirectory = Join-Path $repoRoot '.local\postgres-data'
$pgCtl = 'C:\Program Files\PostgreSQL\18\bin\pg_ctl.exe'

if (-not (Test-Path (Join-Path $dataDirectory 'PG_VERSION'))) {
    throw 'The project database has not been initialized. Run scripts/setup-postgres.ps1 first.'
}

& $pgCtl --pgdata="$dataDirectory" status
if ($LASTEXITCODE -eq 0) {
    Write-Host 'The project PostgreSQL database is already running.'
    exit 0
}

& $pgCtl --pgdata="$dataDirectory" --log="$repoRoot\.local\postgres.log" --options='-p 5433 -h 127.0.0.1' --wait start
if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL did not start.' }
