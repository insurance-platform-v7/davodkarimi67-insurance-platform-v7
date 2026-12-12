# Day 27.3 - Runtime Encryption/TLS Audit (READ-ONLY)
# Run from Laravel backend root. Does not print secret values or modify project files.
$ErrorActionPreference = 'Continue'
$Root = (Get-Location).Path
Write-Host "===== DAY 27.3 RUNTIME ENCRYPTION AUDIT V2 (READ-ONLY) ====="
Write-Host "Root: $Root"
Write-Host "Secret values are never printed. No apply/restart/deploy performed."

function Section($name) { Write-Host "`n--- $name ---" }
function Status($name,$value) { Write-Host ("{0} => {1}" -f $name,$value) }
function Read-TextSafe($path) {
  if (Test-Path -LiteralPath $path) { return [System.IO.File]::ReadAllText((Resolve-Path -LiteralPath $path)) }
  return $null
}

Section '1. Runtime / tools'
$phpCmd = Get-Command php -ErrorAction SilentlyContinue
$kubectlCmd = Get-Command kubectl -ErrorAction SilentlyContinue
$dockerCmd = Get-Command docker -ErrorAction SilentlyContinue
if ($phpCmd) { $phpVersion = (php -v 2>$null | Select-Object -First 1); Status 'PHP' $phpVersion } else { Status 'PHP' 'NOT_FOUND' }
if ($kubectlCmd) { Status 'kubectl' 'AVAILABLE' } else { Status 'kubectl' 'NOT_FOUND' }
if ($dockerCmd) { Status 'Docker CLI' 'AVAILABLE' } else { Status 'Docker CLI' 'NOT_FOUND' }

Section '2. Laravel effective safe config'
if (Test-Path '.\artisan') {
  foreach ($key in @('app.cipher','database.default','database.connections.pgsql.sslmode','filesystems.default','backup.password')) {
    $raw = (& php artisan config:show $key 2>&1 | Out-String).Trim()
    if ($LASTEXITCODE -eq 0 -and $raw) {
      if ($key -eq 'backup.password') {
        if ($raw -match '(?i)(null|empty|false|\[\])\s*$') { Status $key 'NOT_SET_OR_EMPTY' } else { Status $key 'SET_OR_CONFIGURED (value hidden)' }
      } else {
        $lines = $raw -split "`r?`n" | Where-Object { $_.Trim() -and $_ -notmatch '^\s*'+[regex]::Escape($key)+'\s*$' }
        $last = ($lines | Select-Object -Last 1).Trim()
        if ($last.Length -gt 120) { $last = $last.Substring(0,120) }
        Status $key $last
      }
    } else { Status $key 'UNAVAILABLE' }
  }
} else { Status 'Laravel artisan' 'NOT_IN_CURRENT_DIRECTORY' }

Section '3. PostgreSQL runtime TLS (if DB reachable)'
if (Test-Path '.\artisan') {
  $phpCode = 'try { $r=Illuminate\\Support\\Facades\\DB::select("SELECT ssl, version, cipher FROM pg_stat_ssl WHERE pid=pg_backend_pid()"); foreach($r as $x){ echo "ssl=".(($x->ssl)?"TRUE":"FALSE")."; version=".(($x->version)?:"NULL")."; cipher=".(($x->cipher)?:"NULL").PHP_EOL; } } catch (Throwable $e) { echo "DB_TLS_QUERY_UNAVAILABLE: ".get_class($e).PHP_EOL; }'
  $out = (& php artisan tinker --execute="$phpCode" 2>&1 | Out-String).Trim()
  if ($out -match '(?i)ssl=TRUE') { Status 'PostgreSQL current connection' 'TLS_ACTIVE (version/cipher shown below)' }
  elseif ($out -match '(?i)ssl=FALSE') { Status 'PostgreSQL current connection' 'TLS_NOT_ACTIVE' }
  else { Status 'PostgreSQL current connection' 'NOT_VERIFIED (DB unavailable, tinker unavailable, or query unsupported)' }
  # Output only the safe ssl/version/cipher result lines; suppress exception details.
  foreach ($line in ($out -split "`r?`n")) {
    if ($line -match '^ssl=(TRUE|FALSE); version=([^;]+); cipher=([^;]+)$') { Write-Host $line }
  }
} else { Status 'PostgreSQL runtime query' 'SKIPPED (artisan unavailable)' }

Section '4. Kubernetes ingress TLS (read-only)'
if (Get-Command kubectl -ErrorAction SilentlyContinue) {
  $ctx = (& kubectl config current-context 2>$null | Out-String).Trim()
  Status 'kubectl context' $(if ($ctx) { $ctx } else { 'NO_CONTEXT' })
  if ($ctx) {
    $ing = (& kubectl get ingress -A -o json 2>$null | Out-String)
    if ($LASTEXITCODE -eq 0 -and $ing) {
      try {
        $obj = $ing | ConvertFrom-Json
        $found = $false
        foreach ($item in $obj.items) {
          $found = $true
          $tlsHosts = @(); $secretNames = @()
          foreach ($t in $item.spec.tls) { $tlsHosts += @($t.hosts); if ($t.secretName) { $secretNames += $t.secretName } }
          Status ("Ingress {0}/{1}" -f $item.metadata.namespace,$item.metadata.name) $(if ($tlsHosts.Count -gt 0 -and $secretNames.Count -gt 0) { 'TLS_CONFIGURED' } else { 'TLS_NOT_CONFIGURED_IN_SPEC' })
          if ($tlsHosts.Count) { Status 'TLS hosts' ($tlsHosts -join ',') }
          if ($secretNames.Count) { Status 'TLS secret names (names only)' ($secretNames -join ',') }
        }
        if (-not $found) { Status 'Ingress resources' 'NONE_FOUND' }
      } catch { Status 'Ingress JSON parse' 'FAILED' }
    } else { Status 'Ingress query' 'UNAVAILABLE (cluster/context/permissions)' }
  }
} else { Status 'Kubernetes ingress audit' 'kubectl NOT_FOUND' }

Section '5. Static TLS/encryption configuration signals'
$files = @(
  'config\database.php','config\filesystems.php','config\app.php','config\backup.php',
  'infrastructure\compose.yaml','infrastructure\k8s\base\ingress.yaml',
  'infrastructure\k8s\base\deployment.yaml','app\Services\Issuance\PolicyDocumentService.php',
  'app\Services\Claim\ClaimDocumentService.php'
)
foreach ($rel in $files) {
  $txt = Read-TextSafe $rel
  if ($null -eq $txt) { Status $rel 'MISSING' ; continue }
  $flags = @()
  if ($txt -match '(?i)sslmode\s*[:=].*(require|verify-ca|verify-full)') { $flags += 'PG_TLS_STRICT_MODE_SIGNAL' }
  if ($txt -match '(?i)sslmode\s*[:=].*prefer') { $flags += 'PG_SSLMODE_PREFER_SIGNAL' }
  if ($txt -match '(?i)tls\s*:\s*') { $flags += 'TLS_CONFIG_SIGNAL' }
  if ($txt -match '(?i)secretName\s*:') { $flags += 'TLS_OR_SECRET_REFERENCE_SIGNAL' }
  if ($txt -match '(?i)public') { $flags += 'PUBLIC_STORAGE_OR_PUBLIC_KEYWORD_SIGNAL' }
  if ($txt -match '(?i)private|local') { $flags += 'PRIVATE_OR_LOCAL_STORAGE_SIGNAL' }
  if ($txt -match '(?i)encrypt|cipher|AES|Crypt::') { $flags += 'ENCRYPTION_SIGNAL' }
  if ($flags.Count -eq 0) { $flags = @('NO_MATCHING_SIGNAL') }
  Status $rel ($flags -join ', ')
}

Section '6. Safe storage / backup directory metadata'
foreach ($p in @('storage\app','storage\app\private','storage\app\public','storage\app\backups','storage\backups')) {
  if (Test-Path -LiteralPath $p) {
    $count = (Get-ChildItem -LiteralPath $p -Force -File -ErrorAction SilentlyContinue | Measure-Object).Count
    Status $p ("PRESENT; top-level files={0} (filenames omitted)" -f $count)
  } else { Status $p 'NOT_PRESENT' }
}

Section '7. Result'
Write-Host 'Audit is evidence gathering only. Config presence does not prove TLS 1.3 or encryption-at-rest.'
Write-Host '===== AUDIT COMPLETE ====='
