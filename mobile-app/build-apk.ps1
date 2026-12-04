# Build APK release PIST & CO.
# Jalankan dari folder mobile-app:  powershell -ExecutionPolicy Bypass -File .\build-apk.ps1
$ErrorActionPreference = 'Stop'
$env:JAVA_HOME = 'C:\Program Files\Java\jdk-21.0.12.1'
$env:ANDROID_HOME = Join-Path $env:LOCALAPPDATA 'Android\Sdk'

npx cap sync android
Push-Location android
try { .\gradlew.bat assembleRelease --no-daemon } finally { Pop-Location }

New-Item -ItemType Directory -Force dist | Out-Null
$version = (Select-String -Path android\app\build.gradle -Pattern 'versionName "(.+)"').Matches[0].Groups[1].Value
Copy-Item android\app\build\outputs\apk\release\app-release.apk "dist\PISTCO-v$version.apk" -Force
Write-Host "APK siap: dist\PISTCO-v$version.apk"
