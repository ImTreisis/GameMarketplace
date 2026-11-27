$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
$postgresBin = 'C:\Program Files\PostgreSQL\18\bin'
$dataDirectory = Join-Path $repoRoot '.local\postgres-data'
$temporaryPasswordFile = Join-Path $repoRoot '.local\postgres-init-password.txt'
$envFile = Join-Path $repoRoot 'backend\.env'
$envExampleFile = Join-Path $repoRoot 'backend\.env.example'

if (-not (Test-Path (Join-Path $postgresBin 'initdb.exe'))) {
    throw "PostgreSQL 18 command line tools were not found at $postgresBin."
}

if (Test-Path (Join-Path $dataDirectory 'PG_VERSION')) {
    throw "The project database already exists at $dataDirectory. Use scripts/start-postgres.ps1 to start it."
}

if (-not (Test-Path $envFile)) {
    Copy-Item -LiteralPath $envExampleFile -Destination $envFile
}

New-Item -ItemType Directory -Force -Path (Split-Path -Parent $dataDirectory) | Out-Null
$passwordBytes = [System.Security.Cryptography.RandomNumberGenerator]::GetBytes(32)
$databasePassword = [Convert]::ToHexString($passwordBytes)
[System.IO.File]::WriteAllText($temporaryPasswordFile, $databasePassword, [System.Text.Encoding]::ASCII)

try {
    & (Join-Path $postgresBin 'initdb.exe') `
        --pgdata="$dataDirectory" `
        --username=marketplace_dev `
        --pwfile="$temporaryPasswordFile" `
        --auth-host=scram-sha-256 `
        --auth-local=scram-sha-256 `
        --encoding=UTF8

    if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL could not initialize the project database.' }

    & (Join-Path $postgresBin 'pg_ctl.exe') `
        --pgdata="$dataDirectory" `
        --log="$repoRoot\.local\postgres.log" `
        --options='-p 5433 -h 127.0.0.1' `
        --wait start

    if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL could not start the project database.' }

    $env:PGPASSWORD = $databasePassword
    & (Join-Path $postgresBin 'createdb.exe') --host=127.0.0.1 --port=5433 --username=marketplace_dev game_marketplace
    if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL could not create the game_marketplace database.' }

    $envContent = Get-Content -LiteralPath $envFile -Raw
    if ($envContent -match '(?m)^APP_KEY=\s*$') {
        $appKey = [Convert]::ToBase64String([System.Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
        $envContent = [regex]::Replace($envContent, '(?m)^APP_KEY=\s*$', "APP_KEY=base64:$appKey")
    }
    $settings = @{
        APP_NAME = 'PixelVault'
        DB_CONNECTION = 'pgsql'
        DB_HOST = '127.0.0.1'
        DB_PORT = '5433'
        DB_DATABASE = 'game_marketplace'
        DB_USERNAME = 'marketplace_dev'
        DB_PASSWORD = $databasePassword
    }
    foreach ($name in $settings.Keys) {
        $pattern = "(?m)^$name=.*$"
        $line = "$name=$($settings[$name])"
        if ($envContent -match $pattern) {
            $envContent = [regex]::Replace($envContent, $pattern, $line)
        } else {
            $envContent += "`n$line"
        }
    }
    Set-Content -LiteralPath $envFile -Value $envContent -NoNewline
    Write-Host 'Project PostgreSQL database is ready on 127.0.0.1:5433. Its password is stored only in backend/.env.'
} finally {
    Remove-Item -LiteralPath $temporaryPasswordFile -Force -ErrorAction SilentlyContinue
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
}
