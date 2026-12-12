$ErrorActionPreference = "Continue"

function Write-Section([string]$Title) {
    Write-Host ""
    Write-Host ("========== {0} ==========" -f $Title)
}

$root = (Get-Location).Path
Write-Host "Repository root: $root"
Write-Host "Read-only audit: no files will be changed; no tests will be run."

Write-Section "1. GIT BASELINE"
git log -5 --oneline
Write-Host ""
$status = @(git status --short)
Write-Host ("Git status entries: {0}" -f $status.Count)
$staged = @($status | Where-Object { $_ -match '^[AMDRC]' })
$unstaged = @($status | Where-Object { $_ -match '^.[AMDRC]' })
$untracked = @($status | Where-Object { $_ -match '^\?\?' })
Write-Host ("Staged entries: {0}" -f $staged.Count)
Write-Host ("Unstaged tracked entries: {0}" -f $unstaged.Count)
Write-Host ("Untracked entries: {0}" -f $untracked.Count)
Write-Host "Day 20-related files:"
$status | Where-Object { $_ -match 'V7\.4-Day20|docs/testing|coverage' } | Select-Object -First 30

Write-Section "2. DAY 20 DOCUMENTS"
if (Test-Path "docs\testing") {
    Get-ChildItem "docs\testing" -File |
        Select-Object Name, Length, LastWriteTime |
        Format-Table -AutoSize
} else {
    Write-Host "docs\testing directory is missing."
}

Write-Section "3. BACKEND TEST STRUCTURE"
if (Test-Path "tests") {
    Get-ChildItem "tests" -Directory | Select-Object -ExpandProperty Name
    Write-Host ""
    Get-ChildItem "tests" -Recurse -File -Filter "*.php" |
        Group-Object { $_.DirectoryName.Substring($root.Length).TrimStart('\') } |
        Sort-Object Name |
        Select-Object Name, Count |
        Format-Table -AutoSize
    Write-Host ("Total *Test.php files: {0}" -f @(Get-ChildItem "tests" -Recurse -File -Filter "*Test.php").Count)
} else {
    Write-Host "tests directory is missing."
}

Write-Section "4. BACKEND TEST TOOLING AND COVERAGE CONFIG"
if (Test-Path "composer.json") {
    $composer = Get-Content "composer.json" -Raw | ConvertFrom-Json
    foreach ($name in @("phpunit/phpunit","pestphp/pest","pestphp/pest-plugin","nunomaduro/collision","phpstan/phpstan","larastan/larastan")) {
        $v = $null
        if ($composer.require) { $v = $composer.require.$name }
        if (-not $v -and $composer.'require-dev') { $v = $composer.'require-dev'.$name }
        Write-Host ("{0}: {1}" -f $name, $(if ($v) { $v } else { "NOT DECLARED" }))
    }
} else {
    Write-Host "composer.json missing."
}
if (Test-Path "phpunit.xml") {
    Select-String -Path "phpunit.xml" -Pattern "coverage|include|processUncoveredFiles|source|directory" |
        ForEach-Object { "{0}: {1}" -f $_.LineNumber, $_.Line.Trim() }
} else {
    Write-Host "phpunit.xml missing."
}
Write-Host "PHP version:"
php -v 2>&1 | Select-Object -First 2
Write-Host "Coverage-related installed packages (if Composer is available):"
composer show --direct 2>&1 | Select-String -Pattern "phpunit|pest|coverage|collision" | Select-Object -First 20

Write-Section "5. FRONTEND TEST TOOLING"
$frontendPath = if (Test-Path "frontend\package.json") { "frontend" } elseif (Test-Path "..\frontend\package.json") { "..\frontend" } else { $null }
if ($frontendPath) {
    Write-Host ("Frontend path: {0}" -f $frontendPath)
    $pkg = Get-Content (Join-Path $frontendPath "package.json") -Raw | ConvertFrom-Json
    foreach ($name in @("vitest","@vitest/coverage-v8","@vitest/coverage-istanbul","playwright","@playwright/test")) {
        $v = $null
        if ($pkg.dependencies) { $v = $pkg.dependencies.$name }
        if (-not $v -and $pkg.devDependencies) { $v = $pkg.devDependencies.$name }
        Write-Host ("{0}: {1}" -f $name, $(if ($v) { $v } else { "NOT DECLARED" }))
    }
    Write-Host "Test/coverage config files:"
    Get-ChildItem $frontendPath -File -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -match 'vitest|jest|playwright|coverage' } |
        Select-Object -ExpandProperty Name
    Write-Host "Relevant package scripts:"
    if ($pkg.scripts) {
        $pkg.scripts.PSObject.Properties |
            Where-Object { $_.Name -match 'test|coverage|lint' } |
            ForEach-Object { "{0}: {1}" -f $_.Name, $_.Value }
    }
} else {
    Write-Host "Frontend package.json not found at frontend\ or ..\frontend\."
}

Write-Section "6. EXISTING COVERAGE EVIDENCE"
$coverageCandidates = @(
    "coverage\clover.xml",
    "coverage\coverage-summary.json",
    "coverage\lcov.info",
    "frontend\coverage\clover.xml",
    "frontend\coverage\coverage-summary.json",
    "frontend\coverage\lcov.info",
    "..\frontend\coverage\clover.xml",
    "..\frontend\coverage\coverage-summary.json",
    "..\frontend\coverage\lcov.info",
    "storage\coverage\clover.xml",
    "build\coverage\clover.xml"
)
$foundCoverage = $false
foreach ($file in $coverageCandidates) {
    if (Test-Path $file) {
        $foundCoverage = $true
        $item = Get-Item $file
        Write-Host ("FOUND {0} | {1} bytes | {2}" -f $file, $item.Length, $item.LastWriteTime)
        if ($file -like "*clover.xml" -and $item.Length -lt 50000000) {
            try {
                [xml]$xml = Get-Content $file -Raw
                $metrics = $xml.SelectSingleNode("//metrics")
                if ($metrics -and [double]$metrics.statements -gt 0) {
                    $pct = [math]::Round(([double]$metrics.coveredstatements / [double]$metrics.statements) * 100, 2)
                    Write-Host ("  Clover statement coverage: {0}% ({1}/{2})" -f $pct, $metrics.coveredstatements, $metrics.statements)
                }
            } catch {
                Write-Host "  Could not parse Clover XML."
            }
        }
        if ($file -like "*coverage-summary.json" -and $item.Length -lt 5000000) {
            Get-Content $file -Raw | Write-Host
        }
    }
}
if (-not $foundCoverage) { Write-Host "No known coverage report found in standard paths." }

Write-Section "7. DAY 20 REQUIREMENTS CHECKLIST"
@(
    "20.1 Quality principles — document committed as dd6020e6; content evidence already reviewed in conversation",
    "20.2 Quality pyramid — Unit -> Integration -> API -> E2E",
    "20.3 Ownership — Developers: Unit/Integration; QA: E2E/Exploratory/Regression",
    "20.4 Categories — Unit, Integration, Feature, API, E2E, Performance, Security",
    "20.5 Tools — Pest PHP and Vitest",
    "20.6 Coverage — Backend >=80%; Critical Modules >=90%; Frontend >=70%"
) | ForEach-Object { Write-Host $_ }

Write-Section "AUDIT COMPLETE"
Write-Host "Send the complete output. This script is read-only and has not staged, edited, deleted, or committed anything."
