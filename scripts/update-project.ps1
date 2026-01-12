Write-Host "=== UPDATE PROJECT START ===" -ForegroundColor Cyan

# 1. Update Composer dependencies
if (Test-Path "composer.json") {
    Write-Host "Updating Composer dependencies..." -ForegroundColor Yellow
    composer update
} else {
    Write-Host "composer.json not found, skipping Composer update." -ForegroundColor DarkGray
}

# 2. Update Node dependencies
if (Test-Path "package.json") {
    Write-Host "Updating NPM dependencies..." -ForegroundColor Yellow
    npm update
} else {
    Write-Host "package.json not found, skipping NPM update." -ForegroundColor DarkGray
}

# 3. Rebuild styles (prod)
Write-Host "Rebuilding styles (SCSS + Tailwind)..." -ForegroundColor Yellow
npm run build:prod

Write-Host "=== UPDATE PROJECT DONE ===" -ForegroundColor Green
