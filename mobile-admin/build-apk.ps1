$ErrorActionPreference = 'Stop'

$RepoRoot = Resolve-Path (Join-Path $PSScriptRoot '..')
$LocalPathFile = Join-Path $RepoRoot '.admin-path.local'
$AdminPath = ''

if (Test-Path $LocalPathFile) {
    foreach ($rawLine in (Get-Content -Path $LocalPathFile -Encoding UTF8)) {
        $line = $rawLine.Trim()
        if (-not $line -or $line.StartsWith('#')) { continue }
        $value = if ($line.Contains('=')) { $line.Substring($line.IndexOf('=') + 1).Trim() } else { $line }
        $value = $value.Trim('"', "'").Trim()
        if ($value) {
            $AdminPath = $value
            break
        }
    }
}

Push-Location $PSScriptRoot
try {
    if ($AdminPath) {
        Write-Host 'Injecting private local ADMIN_PATH into EDC-Admin.apk (from .admin-path.local)...' -ForegroundColor Cyan
        flutter build apk --release "--dart-define=ADMIN_BASE_URL=$AdminPath"
    } else {
        Write-Host 'No .admin-path.local found: building EDC-Admin.apk with first-launch setup screen...' -ForegroundColor Yellow
        flutter build apk --release
    }

    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }

    $SourceApk = Join-Path $PSScriptRoot 'build\app\outputs\flutter-apk\app-release.apk'
    $DestApk = Join-Path $PSScriptRoot 'build\app\outputs\flutter-apk\EDC-Admin.apk'
    Copy-Item -Path $SourceApk -Destination $DestApk -Force
    Write-Host "Ready: $DestApk" -ForegroundColor Green
} finally {
    Pop-Location
}
