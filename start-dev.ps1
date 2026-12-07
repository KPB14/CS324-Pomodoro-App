param(
    [string]$PhpPath = 'C:\xampp\php\php.exe',
    [switch]$Cloudflare
)

$ErrorActionPreference = 'Stop'
if (!(Test-Path -LiteralPath $PhpPath)) {
    throw "PHP was not found at $PhpPath. Install XAMPP or pass -PhpPath with your php.exe location."
}
if (!$env:DB_DSN -or !$env:DB_USER -or !(Test-Path Env:DB_PASSWORD)) {
    throw 'Set DB_DSN, DB_USER, and DB_PASSWORD in this terminal first.'
}

$previousProxySetting = $env:DEV_TRUST_LOCAL_PROXY
try {
    $env:DEV_TRUST_LOCAL_PROXY = if ($Cloudflare) { '1' } else { '0' }
    & $PhpPath -S 127.0.0.1:8080 -t $PSScriptRoot "$PSScriptRoot\dev-router.php"
} finally {
    $env:DEV_TRUST_LOCAL_PROXY = $previousProxySetting
}
