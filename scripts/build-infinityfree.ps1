param(
    [string]$Domain = "https://your-domain.infinityfreeapp.com",
    [string]$DbHost = "sqlXXX.infinityfree.com",
    [string]$DbName = "if0_XXXXXXXX_wims",
    [string]$DbUser = "if0_XXXXXXXX",
    [string]$DbPassword = "",
    [string]$MailUser = "",
    [string]$MailPassword = ""
)

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

Write-Host "Building frontend assets..."
npm run build

Write-Host "Checking public storage link..."
if (-not (Test-Path (Join-Path $ProjectRoot "public\storage"))) {
    php artisan storage:link
}

Write-Host "Clearing local Laravel caches..."
php artisan optimize:clear

$OutputRoot = Join-Path $ProjectRoot "outputs\infinityfree"
$Htdocs = Join-Path $OutputRoot "htdocs"
$LaravelRoot = Join-Path $Htdocs "laravel"

if (Test-Path $OutputRoot) {
    Remove-Item $OutputRoot -Recurse -Force
}
New-Item -ItemType Directory -Force -Path $Htdocs | Out-Null
New-Item -ItemType Directory -Force -Path $LaravelRoot | Out-Null

Get-ChildItem -Path (Join-Path $ProjectRoot "public") -Force | ForEach-Object {
    Copy-Item $_.FullName -Destination $Htdocs -Recurse -Force
}

foreach ($Name in @("app", "bootstrap", "config", "database", "resources", "routes", "storage", "vendor", "tests")) {
    Copy-Item (Join-Path $ProjectRoot $Name) -Destination $LaravelRoot -Recurse -Force
}

foreach ($Name in @("artisan", "composer.json", "composer.lock", "package.json", "package-lock.json", "phpunit.xml")) {
    Copy-Item (Join-Path $ProjectRoot $Name) -Destination $LaravelRoot -Force
}

$EnvTemplate = Get-Content (Join-Path $ProjectRoot ".env.example") -Raw
$GeneratedKey = (& php artisan key:generate --show --no-ansi).Trim()
$EnvTemplate = $EnvTemplate.Replace("APP_KEY=", "APP_KEY=$GeneratedKey")
$EnvTemplate = $EnvTemplate.Replace("APP_URL=https://your-domain.infinityfreeapp.com", "APP_URL=$Domain")
$EnvTemplate = $EnvTemplate.Replace("DB_HOST=sqlXXX.infinityfree.com", "DB_HOST=$DbHost")
$EnvTemplate = $EnvTemplate.Replace("DB_DATABASE=if0_XXXXXXXX_wims", "DB_DATABASE=$DbName")
$EnvTemplate = $EnvTemplate.Replace("DB_USERNAME=if0_XXXXXXXX", "DB_USERNAME=$DbUser")
$EnvTemplate = $EnvTemplate.Replace("DB_PASSWORD=", "DB_PASSWORD=$DbPassword")
if ($MailUser) {
    $EnvTemplate = $EnvTemplate.Replace("MAIL_USERNAME=`"your-email@gmail.com`"", "MAIL_USERNAME=`"$MailUser`"")
    $EnvTemplate = $EnvTemplate.Replace("MAIL_FROM_ADDRESS=`"your-email@gmail.com`"", "MAIL_FROM_ADDRESS=`"$MailUser`"")
}
if ($MailPassword) {
    $EnvTemplate = $EnvTemplate.Replace("MAIL_PASSWORD=`"your-gmail-app-password`"", "MAIL_PASSWORD=`"$MailPassword`"")
}
Set-Content -Path (Join-Path $LaravelRoot ".env") -Value $EnvTemplate -Encoding UTF8

$Index = @'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$laravelRoot = __DIR__ . '/laravel';

if (file_exists($laravelRoot . '/storage/framework/maintenance.php')) {
    require $laravelRoot . '/storage/framework/maintenance.php';
}

require $laravelRoot . '/vendor/autoload.php';

/** @var Application $app */
$app = require_once $laravelRoot . '/bootstrap/app.php';

$app->handleRequest(Request::capture());
'@
Set-Content -Path (Join-Path $Htdocs "index.php") -Value $Index -Encoding UTF8

$Htaccess = @'
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
'@
Set-Content -Path (Join-Path $Htdocs ".htaccess") -Value $Htaccess -Encoding UTF8

$Protect = @'
# Block direct access to Laravel source folders.
<FilesMatch "^(\.env|composer\.json|composer\.lock|package\.json|artisan|phpunit\.xml)$">
    Require all denied
</FilesMatch>
'@
Set-Content -Path (Join-Path $LaravelRoot ".htaccess") -Value $Protect -Encoding UTF8

Write-Host "Creating deployment archive..."
$ZipPath = Join-Path $ProjectRoot "outputs\infinityfree-wims.zip"
if (Test-Path $ZipPath) {
    Remove-Item $ZipPath -Force
}
$SevenZip = "C:\Program Files\7-Zip\7z.exe"
if (Test-Path $SevenZip) {
    & $SevenZip a -tzip -mx=5 $ZipPath (Join-Path $OutputRoot "htdocs") | Out-Null
} else {
    throw "7-Zip is required to package the vendor directory: $SevenZip"
}

Write-Host "Deployment package created: $ZipPath"
Write-Host "Upload the contents of: $Htdocs"
