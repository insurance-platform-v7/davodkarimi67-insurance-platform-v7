
$ErrorActionPreference = "Continue"

Write-Host "`n=== 1. SOURCE INGRESS ===" -ForegroundColor Cyan
Get-Content infrastructure\k8s\base\ingress.yaml

Write-Host "`n=== 2. RENDERED PRODUCTION INGRESS ===" -ForegroundColor Cyan
$rendered = kubectl kustomize infrastructure\k8s\prod
if ($LASTEXITCODE -ne 0) {
    Write-Host "Kustomize render failed." -ForegroundColor Red
    exit 1
}

$docs = ($rendered -join "`n") -split '(?m)^---\s*$'
$ingress = $docs | Where-Object {
    $_ -match '(?m)^kind:\s*Ingress\s*$' -and
    $_ -match '(?m)^\s*name:\s*insurance-ingress-prod\s*$'
}

if (-not $ingress) {
    Write-Host "Production Ingress not found in rendered output." -ForegroundColor Red
} else {
    $ingress
}

Write-Host "`n=== 3. LIVE NAMESPACE ===" -ForegroundColor Cyan
kubectl get namespace production --ignore-not-found

Write-Host "`n=== 4. LIVE DEFAULT BACKEND ===" -ForegroundColor Cyan
kubectl get deployment backend -n default `
    -o custom-columns="NAME:.metadata.name,READY:.status.readyReplicas,IMAGE:.spec.template.spec.containers[0].image"

Write-Host "`nRead-only checks completed. No resources changed." -ForegroundColor Green
