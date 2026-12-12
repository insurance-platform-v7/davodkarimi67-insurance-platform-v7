
# V9 Final Blueprint Audit - READ ONLY
# Run from: C:\Users\Asus NP\insurance-platform\backend
# Reads only docs\architecture\V9-Master-Blueprint.md
# Does not modify project files.

$ErrorActionPreference = "Stop"

$blueprint = Join-Path (Get-Location) "docs\architecture\V9-Master-Blueprint.md"

if (-not (Test-Path -LiteralPath $blueprint)) {
    Write-Host "BLOCKED: Blueprint not found at $blueprint" -ForegroundColor Red
    exit 2
}

$content = Get-Content -LiteralPath $blueprint -Raw

$checks = @(
    @{ Day="01"; Name="V9 purpose and scope"; Terms=@("V1","V8","Enterprise Architecture Map","Business Capability Map","Domain Architecture","Solution Architecture","Technology Architecture","Delivery Architecture","Operations Architecture","Traceability Matrix","Master Roadmap") },
    @{ Day="02"; Name="Enterprise Vision"; Terms=@("Modern","Modular","Scalable","Secure","Cloud-Native","Insurance Platform") },
    @{ Day="03"; Name="Architecture layers"; Terms=@("Business","Application","Data","Technology","Operations") },
    @{ Day="04"; Name="Identity and Access"; Terms=@("Authentication","Authorization","User Management","RBAC") },
    @{ Day="05"; Name="Customer and Quote capabilities"; Terms=@("Customer Lifecycle","Customer Search","Customer Profile","Quote Creation","Premium Calculation","Quote Approval") },
    @{ Day="06"; Name="Policy and Payment capabilities"; Terms=@("Policy Issuance","Policy Renewal","Policy Cancellation","Payment Processing","Reconciliation","Refunds") },
    @{ Day="07"; Name="Formula and Reporting"; Terms=@("Formula Authoring","Versioning","Execution","Operational Reports","Management Dashboards","KPIs") },
    @{ Day="08"; Name="Core domains"; Terms=@("Identity","Customer","Quote","Policy","Payment","Formula") },
    @{ Day="09"; Name="Supporting domains"; Terms=@("Notification","Audit","Reporting","Integration") },
    @{ Day="10"; Name="Domain relationship"; Terms=@("Customer","Quote","Policy","Payment") },
    @{ Day="11"; Name="Frontend architecture"; Terms=@("Nuxt 3","TypeScript","PrimeVue","TailwindCSS") },
    @{ Day="12"; Name="Backend and data services"; Terms=@("Laravel 12","PHP 8.4","Modular Monolith","PostgreSQL","Redis","Laravel Horizon") },
    @{ Day="13"; Name="End-to-end solution flow"; Terms=@("Frontend","API Layer","Application Services","Domain Services","Persistence Layer") },
    @{ Day="14"; Name="Frontend and backend layers"; Terms=@("Controller","Action","Service","Repository","Model","Page","Store","API") },
    @{ Day="15"; Name="Data types and entities"; Terms=@("Master Data","Transactional Data","Reference Data","Customer","User","Product","Policy","Payment","Quote") },
    @{ Day="16"; Name="Data Governance"; Terms=@("Validation","Audit","Retention","Backup") },
    @{ Day="17"; Name="Technology architecture"; Terms=@("Kubernetes","Docker","GitHub Actions","Prometheus","Grafana","Sentry","Loki","Promtail") },
    @{ Day="18"; Name="Security architecture"; Terms=@("Laravel Sanctum","RBAC","Vault","Kubernetes Secrets","AES-256","TLS 1.3") },
    @{ Day="19"; Name="Quality architecture"; Terms=@("Unit","Integration","API","E2E","Pest","Vitest","Playwright","k6","OWASP ZAP") },
    @{ Day="20"; Name="DevOps architecture"; Terms=@("Code","Build","Test","Scan","Deploy","MVP","Beta","Pilot","Production") },
    @{ Day="21"; Name="Operations and SLA targets"; Terms=@("Incident","Problem","Change","Capacity","99.9%","500ms","P95") },
    @{ Day="22"; Name="Migration flow"; Terms=@("Discover","Map","Cleanse","Migrate","Validate") },
    @{ Day="23"; Name="Go-live flow"; Terms=@("Readiness","Approval","Launch","Hypercare","BAU") },
    @{ Day="24"; Name="Delivery architecture"; Terms=@("Agile Scrum","2 Weeks","4 Weeks") },
    @{ Day="25"; Name="Governance bodies"; Terms=@("Steering Committee","Architecture Board","Release Board","Change Board") },
    @{ Day="26"; Name="Risk categories"; Terms=@("Technical","Business","Operational","Security","Vendor") },
    @{ Day="27"; Name="Financial architecture"; Terms=@("People","Infrastructure","Licensing","Operations") },
    @{ Day="28"; Name="KPI framework"; Terms=@("85%","95%","99.9%","Critical Vulnerabilities","0") },
    @{ Day="29"; Name="Traceability"; Terms=@("Business Goal","Capability","Feature","Module","API","Test","Release","IssuePolicy API","Release 1.0") },
    @{ Day="30"; Name="Roadmap phases 1-2"; Terms=@("Foundation","Identity","RBAC","CI/CD","Monitoring","Core Business","Customer","Quote","Policy") },
    @{ Day="31"; Name="Roadmap phases 3-5"; Terms=@("Business Expansion","Formula Engine","Payments","Reporting","Production Readiness","Performance","Security","Migration","Go-Live","Hypercare","BAU Transition") },
    @{ Day="32"; Name="Principles and NFR"; Terms=@("API First","Cloud Native","Security By Design","Automation First","Observability First","Modularity","Horizontal Scaling","Modular Architecture") },
    @{ Day="33"; Name="Final consolidation"; Terms=@("Final Outcome","unresolved","Production","quality","security","stable operations","future growth") }
)

Write-Host "`n========== V9 FINAL BLUEPRINT AUDIT (READ ONLY) ==========" -ForegroundColor Cyan
Write-Host "File: $blueprint"
Write-Host "No project files will be changed.`n"

$missingTotal = 0
$sectionErrors = 0

foreach ($check in $checks) {
    $dayNumber = [int]$check.Day

    # Find this day's heading, not a mention elsewhere in the document.
    $headingPattern = '(?m)^#{2,3}\s+Day\s+0?' + $dayNumber + '\b.*$'
    $heading = [regex]::Match($content, $headingPattern)

    if (-not $heading.Success) {
        $sectionErrors++
        $missingTotal += $check.Terms.Count
        Write-Host ("Day {0}: SECTION NOT FOUND - {1}" -f $check.Day, $check.Name) -ForegroundColor Yellow
        continue
    }

    $sectionStart = $heading.Index
    $sectionEnd = $content.Length

    # Locate the next numbered Day heading.
    $nextHeadingPattern = '(?m)^#{2,3}\s+Day\s+0?(\d{1,2})\b.*$'
    $nextMatches = [regex]::Matches($content, $nextHeadingPattern)

    foreach ($nextHeading in $nextMatches) {
        $nextDay = [int]$nextHeading.Groups[1].Value

        if ($nextHeading.Index -gt $sectionStart -and $nextDay -gt $dayNumber) {
            $sectionEnd = $nextHeading.Index
            break
        }
    }

    $sectionContent = $content.Substring(
        $sectionStart,
        $sectionEnd - $sectionStart
    )

    $missing = @()

    foreach ($term in $check.Terms) {
        if ($sectionContent.IndexOf(
            $term,
            [StringComparison]::OrdinalIgnoreCase
        ) -lt 0) {
            $missing += $term
        }
    }

    if ($missing.Count -eq 0) {
        Write-Host ("Day {0}: CONTENT CHECK OK - {1}" -f $check.Day, $check.Name) -ForegroundColor Green
    }
    else {
        $missingTotal += $missing.Count
        Write-Host ("Day {0}: MISSING {1} - {2}" -f $check.Day, $missing.Count, $check.Name) -ForegroundColor Yellow
        Write-Host ("  Missing terms: " + ($missing -join " | "))
    }
}

# Document-level gates
$hasUnresolved = $content -match '(?i)unresolved'
$hasFinalOutcome = $content -match '(?i)Final Outcome'
$hasSourceV1V8 = ($content -match '(?i)V1') -and ($content -match '(?i)V8')
$hasGrafanaBlocker = ($content -match '(?i)Grafana') -and ($content -match '(?i)blocker')

Write-Host "`n========== FINAL GATES ==========" -ForegroundColor Cyan
Write-Host ("Unresolved / missing-reference section present: {0}" -f $hasUnresolved)
Write-Host ("Final Outcome present: {0}" -f $hasFinalOutcome)
Write-Host ("V1 and V8 references present: {0}" -f $hasSourceV1V8)
Write-Host ("Grafana blocker documented: {0}" -f $hasGrafanaBlocker)
Write-Host ("Missing source-term count: {0}" -f $missingTotal)
Write-Host ("Day sections not found: {0}" -f $sectionErrors)

if (
    $missingTotal -eq 0 -and
    $sectionErrors -eq 0 -and
    $hasUnresolved -and
    $hasFinalOutcome -and
    $hasSourceV1V8 -and
    $hasGrafanaBlocker
) {
    Write-Host "`nSTRUCTURAL CONTENT AUDIT: PASS" -ForegroundColor Green
    Write-Host "Keyword/structure check only; this does not prove implementation or source evidence validity."
}
else {
    Write-Host "`nSTRUCTURAL CONTENT AUDIT: REVIEW REQUIRED" -ForegroundColor Yellow
    Write-Host "Review missing terms, section boundaries, and document-level gates."
}
