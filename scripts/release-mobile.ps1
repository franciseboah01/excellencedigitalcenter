<#
.SYNOPSIS
    Compile EDC-App.apk (release signé & obfusqué), l'envoie sur Alwaysdata et active automatiquement
    la notification de mise à jour pour tous les utilisateurs.

.EXAMPLE
    .\scripts\release-mobile.ps1 -Version "1.0.0" -BuildNumber 9 -Notes "Bannières promo et images catalogue"
    .\scripts\release-mobile.ps1 -Version "1.0.1" -BuildNumber 10 -Notes "Correctif important" -Force
#>
param(
    [Parameter(Mandatory = $true)]
    [ValidatePattern('^\d+\.\d+\.\d+$')]
    [string]$Version,

    [Parameter(Mandatory = $true)]
    [int]$BuildNumber,

    [string]$Notes = "Améliorations et nouveautés EDC.",

    [switch]$Force,

    [string]$SshTarget = "excellencedc@ssh-excellencedc.alwaysdata.net",
    [string]$ApiBaseUrl = "https://excellencedc.alwaysdata.net/api/v1"
)

$ErrorActionPreference = "Stop"
$RepoRoot = Split-Path -Parent $PSScriptRoot
$PubspecPath = Join-Path $RepoRoot "mobile\pubspec.yaml"
$AppVersionPath = Join-Path $RepoRoot "mobile\lib\config\app_version.dart"
$MobileDir = Join-Path $RepoRoot "mobile"

Write-Host "==> 1/4 Mise à jour de la version vers $Version+$BuildNumber..." -ForegroundColor Cyan
$utf8NoBom = New-Object System.Text.UTF8Encoding $false

$pubspec = [System.IO.File]::ReadAllText($PubspecPath, $utf8NoBom)
$pubspec = [regex]::Replace($pubspec, '(?m)^version:\s*.*$', "version: $Version+$BuildNumber")
[System.IO.File]::WriteAllText($PubspecPath, $pubspec, $utf8NoBom)

$appVer = [System.IO.File]::ReadAllText($AppVersionPath, $utf8NoBom)
$appVer = [regex]::Replace($appVer, "static const String current = '[^']+';", "static const String current = '$Version';")
[System.IO.File]::WriteAllText($AppVersionPath, $appVer, $utf8NoBom)

Write-Host "==> 2/4 Compilation de EDC-App.apk (release signé & obfusqué)..." -ForegroundColor Cyan
Push-Location $MobileDir
try {
    flutter build apk --release --obfuscate --split-debug-info=build/symbols --dart-define="API_BASE_URL=$ApiBaseUrl"
    if ($LASTEXITCODE -ne 0) {
        throw "La compilation Flutter a échoué."
    }
} finally {
    Pop-Location
}

$BuiltApk = Join-Path $MobileDir "build\app\outputs\flutter-apk\app-release.apk"
$ApkPath = Join-Path $MobileDir "build\app\outputs\flutter-apk\EDC-App.apk"
if (-not (Test-Path $BuiltApk)) {
    throw "APK compilé introuvable : $BuiltApk"
}
# Toujours écraser EDC-App.apk avec le tout nouvel app-release.apk compilé par Flutter
Copy-Item $BuiltApk $ApkPath -Force

Write-Host "==> 3/4 Envoi de EDC-App.apk sur Alwaysdata..." -ForegroundColor Cyan
ssh $SshTarget "mkdir -p ~/www/edc/backend/public/downloads && chmod 755 ~/www/edc/backend/public/downloads"
if ($LASTEXITCODE -ne 0) { throw "Échec SSH (mkdir downloads)." }
scp $ApkPath "${SshTarget}:/home/excellencedc/www/edc/backend/public/downloads/EDC-App.apk"
if ($LASTEXITCODE -ne 0) { throw "Échec de l'envoi SCP de EDC-App.apk." }

Write-Host "==> 4/4 Activation automatique de la notification de mise à jour v$Version sur le serveur..." -ForegroundColor Cyan
$forceFlag = if ($Force) { "--force" } else { "" }
$safeNotes = $Notes.Replace("'", "")
ssh $SshTarget "cd ~/www/edc/backend && chmod 644 public/downloads/EDC-App.apk && php artisan app:publish-release $Version $forceFlag --notes='$safeNotes'"
if ($LASTEXITCODE -ne 0) { throw "Échec de php artisan app:publish-release sur Alwaysdata." }

Write-Host ""
Write-Host "SUCCÈS : EDC-App.apk v$Version est en ligne et la notification de mise à jour est activée !" -ForegroundColor Green
