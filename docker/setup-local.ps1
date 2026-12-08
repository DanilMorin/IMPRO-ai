$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot

function New-LocalPassword {
    $bytes = New-Object byte[] 24
    $random = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $random.GetBytes($bytes)
        return [BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant()
    } finally {
        $random.Dispose()
    }
}

$mysqlEnv = Join-Path $PSScriptRoot '.env_mysql'
$mysqlPassword = if (Test-Path -LiteralPath $mysqlEnv) {
    $line = Get-Content -LiteralPath $mysqlEnv | Where-Object { $_ -match '^MYSQL_ROOT_PASSWORD=' }
    if ($line) { ($line -replace '^MYSQL_ROOT_PASSWORD=', '').Trim().Trim('"').Trim("'") }
}
if (-not $mysqlPassword) {
    $mysqlPassword = New-LocalPassword
}

$replacements = @{
    '__LOCAL_MYSQL_PASSWORD__' = $mysqlPassword
    '__LOCAL_POSTGRES_PASSWORD__' = (New-LocalPassword)
    '__LOCAL_PUSH_KEY__' = (New-LocalPassword)
}
$templates = @(Get-ChildItem -LiteralPath $PSScriptRoot -Filter '.env*_example' -File -Force)
$templates += Get-Item -LiteralPath (Join-Path $projectRoot '.env_ai_example') -Force
foreach ($template in $templates) {
    $destination = $template.FullName -replace '_example$', ''
    if (Test-Path -LiteralPath $destination) { continue }
    $contents = [IO.File]::ReadAllText($template.FullName)
    foreach ($placeholder in $replacements.Keys) {
        $contents = $contents.Replace($placeholder, $replacements[$placeholder])
    }
    [IO.File]::WriteAllText($destination, $contents, [Text.UTF8Encoding]::new($false))
}

$certDirectory = Join-Path $PSScriptRoot 'confs/nginx/certs/example.com'
$missing = @('fullchain.pem', 'chain.pem', 'privkey.pem', 'dhparam.pem') | Where-Object {
    -not (Test-Path -LiteralPath (Join-Path $certDirectory $_) -PathType Leaf)
}
if (@($missing).Count -gt 0) {
    if (@($missing).Count -lt 4) {
        throw 'TLS directory is incomplete. Keep a backup of existing certificates and complete the set before retrying.'
    }

    $configuration = docker compose --project-directory $PSScriptRoot config --format json
    if ($LASTEXITCODE -ne 0) { throw 'Could not read the Docker Compose configuration.' }
    $image = ($configuration | ConvertFrom-Json).services.nginx.image
    New-Item -ItemType Directory -Path $certDirectory -Force | Out-Null
    $certPath = (Resolve-Path -LiteralPath $certDirectory).Path
    $generate = 'set -eu; openssl req -x509 -nodes -newkey rsa:2048 -days 365 -subj /CN=localhost -addext subjectAltName=DNS:localhost,IP:127.0.0.1 -keyout /tmp/privkey.pem -out /tmp/fullchain.pem; openssl genpkey -genparam -algorithm DH -pkeyopt group:ffdhe2048 -out /tmp/dhparam.pem; cp /tmp/fullchain.pem /tmp/chain.pem; cp /tmp/privkey.pem /tmp/fullchain.pem /tmp/chain.pem /tmp/dhparam.pem /certs/'
    docker run --rm --network none --mount "type=bind,source=$certPath,target=/certs" --entrypoint sh $image -c $generate
    if ($LASTEXITCODE -ne 0) { throw 'Could not generate local nginx certificates.' }
}

Write-Output 'Local Docker configuration is ready.'
