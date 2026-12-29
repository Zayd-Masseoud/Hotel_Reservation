# Installation Windows (ASCII uniquement pour compatibilite PowerShell 5)
Set-Location $PSScriptRoot

function Test-Php($exe) {
    if (-not $exe -or -not (Test-Path $exe)) { return $false }
    & $exe -n -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);" 2>$null | Out-Null
    return ($LASTEXITCODE -eq 0)
}
function Find-Php {
    $list = @()
    $cmd = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($cmd) { $list += $cmd.Source }
    $list += 'C:\xampp\php\php.exe', 'C:\php\php.exe'
    $globs = 'C:\wamp64\bin\php\*\php.exe', 'C:\laragon\bin\php\*\php.exe', "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP*\php.exe"
    foreach ($g in $globs) { $list += Get-ChildItem $g -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | ForEach-Object { $_.FullName } }
    foreach ($p in $list) { if (Test-Php $p) { return $p } }
    return $null
}

$php = Find-Php
if (-not $php) {
    Write-Host '==> PHP 8.2+ introuvable : installation avec winget'
    winget install --id PHP.PHP.8.3 -e --accept-source-agreements --accept-package-agreements
    $php = Find-Php
}
if (-not $php) { Write-Host 'ERREUR : installez PHP 8.2+ (ou XAMPP recent) puis relancez.' -ForegroundColor Red; exit 1 }
Write-Host "PHP : $php"

# Active les extensions necessaires sans modifier le php.ini du PC
$loaded = & $php -m 2>$null
$ini = @()
$need = 'pdo_sqlite', 'mbstring', 'fileinfo', 'openssl', 'curl', 'zip'
foreach ($e in $need) {
    $dll = Join-Path (Split-Path $php) "ext\php_$e.dll"
    if (($loaded -notcontains $e) -and (Test-Path $dll)) { $ini += "extension=$e" }
}
if ($ini.Count -gt 0) {
    New-Item -ItemType Directory -Force 'php-conf' | Out-Null
    $ext = Join-Path (Split-Path $php) 'ext'
    $ini = @("extension_dir=`"$ext`"") + $ini
    Set-Content -Path 'php-conf\extensions.ini' -Value $ini -Encoding ASCII
    $env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php-conf'
}

& $php bin/setup.php @args
if ($LASTEXITCODE -ne 0) { exit 1 }

$port = if ($env:PORT) { $env:PORT } else { '8000' }
Write-Host ''
Write-Host "Site : http://127.0.0.1:$port   (Ctrl+C pour arreter)" -ForegroundColor Green
Start-Process "http://127.0.0.1:$port"
& $php -S "127.0.0.1:$port" -t public
