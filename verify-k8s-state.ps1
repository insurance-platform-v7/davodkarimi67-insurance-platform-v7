
$ErrorActionPreference = "Continue"

Write-Host "`n=== LOCAL DEPLOYMENT WITH LINE NUMBERS ===" -ForegroundColor Cyan
$i = 0
Get-Content infrastructure\k8s\base\deployment.yaml | ForEach-Object {
    $i++
    "{0,3}: {1}" -f $i, $_
}

Write-Host "`n=== LIVE DEPLOYMENT JSON ===" -ForegroundColor Cyan
kubectl get deployment backend -n default -o json |
    ConvertFrom-Json |
    Select-Object -ExpandProperty spec |
    Select-Object -ExpandProperty template |
    Select-Object -ExpandProperty spec |
    Select-Object -ExpandProperty containers |
    Select-Object name, image, imagePullPolicy |
    Format-List

Write-Host "`n=== BASE / STAGE / PROD KUSTOMIZE ===" -ForegroundColor Cyan

$targets = @(
    "infrastructure\k8s\base",
    "infrastructure\k8s\stage",
    "infrastructure\k8s\prod"
)

foreach ($target in $targets) {
    Write-Host "`n--- $target ---" -ForegroundColor Yellow

    if (-not (Test-Path (Join-Path $target "kustomization.yaml"))) {
        Write-Host "MISSING KUSTOMIZATION"
        continue
    }

    kubectl kustomize $target *> $null
    Write-Host "Exit code: $LASTEXITCODE"
}

Write-Host "`n=== LIVE POD AND IMAGE ===" -ForegroundColor Cyan
kubectl get pods -n default -l app=backend -o json |
    ConvertFrom-Json |
    Select-Object -ExpandProperty items |
    ForEach-Object {
        [PSCustomObject]@{
            Pod = $_.metadata.name
            Phase = $_.status.phase
            Ready = (($_.status.containerStatuses | Where-Object name -eq "backend").ready)
            Image = (($_.status.containerStatuses | Where-Object name -eq "backend").image)
        }
    } |
    Format-Table -AutoSize

Write-Host "`nRead-only verification finished. No changes applied."
