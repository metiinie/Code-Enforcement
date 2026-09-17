# ==============================================================================
# ICAMS Docker & Configuration Verification Script
# ==============================================================================
Write-Host "======================================================================" -ForegroundColor Cyan
Write-Host "         ICAMS PHASE 16 DOCKER & CI/CD VERIFICATION MATRIX           " -ForegroundColor Cyan
Write-Host "======================================================================" -ForegroundColor Cyan

$baseDir = Resolve-Path "$PSScriptRoot\.."
$failures = 0

function Test-CheckItem {
    param (
        [string]$Description,
        [bool]$Condition,
        [string]$ErrorMsg = "FAILED"
    )
    if ($Condition) {
        Write-Host "  [PASS] $Description" -ForegroundColor Green
    } else {
        Write-Host "  [FAIL] $Description - $ErrorMsg" -ForegroundColor Red
        $script:failures++
    }
}

Write-Host "`n1. Checking Required Docker & Orchestration Files..." -ForegroundColor Yellow
Test-CheckItem "backend/Dockerfile exists" (Test-Path "$baseDir\backend\Dockerfile")
Test-CheckItem "backend/docker/nginx.conf exists" (Test-Path "$baseDir\backend\docker\nginx.conf")
Test-CheckItem "backend/docker/supervisord.conf exists" (Test-Path "$baseDir\backend\docker\supervisord.conf")
Test-CheckItem "backend/docker/php.ini exists" (Test-Path "$baseDir\backend\docker\php.ini")
Test-CheckItem "backend/docker/entrypoint.sh exists" (Test-Path "$baseDir\backend\docker\entrypoint.sh")
Test-CheckItem "frontend/citizen/Dockerfile exists" (Test-Path "$baseDir\frontend\citizen\Dockerfile")
Test-CheckItem "frontend/field/Dockerfile exists" (Test-Path "$baseDir\frontend\field\Dockerfile")
Test-CheckItem "frontend/field/nginx.conf exists" (Test-Path "$baseDir\frontend\field\nginx.conf")
Test-CheckItem "docker-compose.yml exists" (Test-Path "$baseDir\docker-compose.yml")
Test-CheckItem ".env.docker.example exists" (Test-Path "$baseDir\.env.docker.example")
Test-CheckItem ".github/workflows/ci.yml exists" (Test-Path "$baseDir\.github\workflows\ci.yml")

Write-Host "`n2. Checking Package Isolation & Folder Hygiene..." -ForegroundColor Yellow
$rootPackages = Get-ChildItem -Path "$baseDir" -Filter "package*.json" -File
Test-CheckItem "Zero package.json or lockfiles at project root" ($rootPackages.Count -eq 0) "Found $($rootPackages.Count) package file(s) at root"
Test-CheckItem "Backend has isolated composer.json" (Test-Path "$baseDir\backend\composer.json")
Test-CheckItem "Frontend has isolated package.json" (Test-Path "$baseDir\frontend\package.json")

Write-Host "`n3. Checking Next.js Standalone Configuration..." -ForegroundColor Yellow
$nextConfig = Get-Content "$baseDir\frontend\citizen\next.config.ts" -Raw
Test-CheckItem "Next.js output is configured to 'standalone'" ($nextConfig -match "output:\s*['""]standalone['""]")

Write-Host "`n4. Checking Docker Compose Service Declarations..." -ForegroundColor Yellow
$composeContent = Get-Content "$baseDir\docker-compose.yml" -Raw
Test-CheckItem "Compose defines 'mysql' service" ($composeContent -match "mysql:")
Test-CheckItem "Compose defines 'redis' service" ($composeContent -match "redis:")
Test-CheckItem "Compose defines 'backend' service" ($composeContent -match "backend:")
Test-CheckItem "Compose defines 'citizen' service" ($composeContent -match "citizen:")
Test-CheckItem "Compose defines 'field' service" ($composeContent -match "field:")
Test-CheckItem "Compose defines 'icams-network'" ($composeContent -match "icams-network:")

Write-Host "`n5. Checking Port Mapping Alignment..." -ForegroundColor Yellow
Test-CheckItem "Backend mapped to port 8000" ($composeContent -match ":8000`"")
Test-CheckItem "Citizen mapped to port 3000" ($composeContent -match ":3000`"")
Test-CheckItem "Field PWA mapped to port 3001" ($composeContent -match ":3001`"")
Test-CheckItem "MySQL mapped to port 3306" ($composeContent -match ":3306`"")
Test-CheckItem "Redis mapped to port 6379" ($composeContent -match ":6379`"")

Write-Host "`n======================================================================" -ForegroundColor Cyan
if ($failures -eq 0) {
    Write-Host "  RESULT: ALL DOCKER & CI/CD VERIFICATIONS PASSED (0 ERRORS)!" -ForegroundColor Green
    Write-Host "======================================================================" -ForegroundColor Cyan
    exit 0
} else {
    Write-Host "  RESULT: $failures VERIFICATION CHECK(S) FAILED!" -ForegroundColor Red
    Write-Host "======================================================================" -ForegroundColor Cyan
    exit 1
}
