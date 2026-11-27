$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$dataDirectory = Join-Path $repoRoot '.local\postgres-data'
$pgCtl = 'C:\Program Files\PostgreSQL\18\bin\pg_ctl.exe'

if (Test-Path (Join-Path $dataDirectory 'PG_VERSION')) {
    & $pgCtl --pgdata="$dataDirectory" --mode=fast --wait stop
    if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL did not stop cleanly.' }
}
