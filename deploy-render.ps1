# deploy-render.ps1
# Bikin Web Service di Render lewat API (tanpa klik dashboard), set env var
# Supabase, lalu tunggu sampai live dan tampilkan URL-nya.
#
# Cara pakai:
#   powershell -ExecutionPolicy Bypass -File .\deploy-render.ps1 `
#     -ApiKey "rnd_xxxxxxxx"
#
# atau simpan kunci dulu (lebih aman, tidak lewat riwayat terminal):
#   .secrets\render-key.txt   <- isi 1 baris: kunci API Render
#   lalu: powershell -ExecutionPolicy Bypass -File .\deploy-render.ps1
#
# Kunci Render: dashboard.render.com -> Account Settings -> API Keys -> Create.

param(
  [string]$ApiKey,
  [string]$Nama   = 'ujianku',
  [string]$Repo   = 'https://github.com/vidibakar-dev/ulangan-kk',
  [string]$Branch = 'main',
  [string]$Region = 'singapore',
  [string]$Plan   = 'free',
  [string]$HealthCheck = '/landing.php'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$api  = 'https://api.render.com/v1'

# ---------- 1. kunci API ----------
if (-not $ApiKey) { $ApiKey = $env:RENDER_API_KEY }
$berkasKunci = Join-Path $root '.secrets\render-key.txt'
if (-not $ApiKey -and (Test-Path $berkasKunci)) { $ApiKey = (Get-Content $berkasKunci -Raw).Trim() }
if (-not $ApiKey) { throw "Kunci Render belum ada. Taruh di .secrets\render-key.txt atau pakai -ApiKey `"rnd_...`"." }

$H = @{ Authorization = "Bearer $ApiKey"; 'Content-Type' = 'application/json'; Accept = 'application/json' }

function Panggil($metode, $jalur, $isi) {
  $p = @{ Method = $metode; Uri = "$api$jalur"; Headers = $H }
  if ($isi) { $p.Body = ($isi | ConvertTo-Json -Depth 12) }
  try { return Invoke-RestMethod @p }
  catch {
    $pesan = $_.Exception.Message
    if ($_.ErrorDetails.Message) { $pesan = $_.ErrorDetails.Message }
    throw "Render API $metode $jalur gagal: $pesan"
  }
}

# ---------- 2. kredensial Supabase (dari env / config.php / .env) ----------
$sbUrl = $env:SUPABASE_URL
$sbKey = $env:SUPABASE_KEY
if (-not $sbKey) { $sbKey = $env:SUPABASE_SERVICE_KEY }

$cfg = Join-Path $root 'config.php'
if ((-not $sbUrl -or -not $sbKey) -and (Test-Path $cfg)) {
  $t = Get-Content $cfg -Raw
  if (-not $sbUrl -and $t -match "'url'\s*=>\s*'([^']+)'")  { $sbUrl = $Matches[1] }
  if (-not $sbKey -and $t -match "'key'\s*=>\s*'([^']+)'")  { $sbKey = $Matches[1] }
}
if ((-not $sbUrl -or -not $sbKey) -and (Test-Path (Join-Path $root '.env'))) {
  foreach ($b in Get-Content (Join-Path $root '.env')) {
    if ($b -match '^SUPABASE_URL=(.+)$' -and -not $sbUrl) { $sbUrl = $Matches[1].Trim(" `t`"'") }
    if ($b -match '^SUPABASE_SERVICE_KEY=(.+)$' -and -not $sbKey) { $sbKey = $Matches[1].Trim(" `t`"'") }
  }
}
if (-not $sbUrl -or -not $sbKey) { throw 'Kredensial Supabase tidak ketemu (cek config.php / .env).' }

# ---------- 3. owner + cek service yang sudah ada ----------
$owners = Panggil GET '/owners?limit=1'
$ownerId = $owners[0].owner.id
Write-Host "Owner: $ownerId"

$daftar = Panggil GET '/services?limit=100'
$lama = $daftar | Where-Object { $_.service.name -eq $Nama } | Select-Object -First 1

if ($lama) {
  $svcId = $lama.service.id
  Write-Host "Service '$Nama' sudah ada ($svcId) -> update env var + redeploy."
  Panggil PUT "/services/$svcId" @{ serviceDetails = @{ env = 'docker'; plan = $Plan; region = $Region
      healthCheckPath = $HealthCheck; envSpecificDetails = @{ dockerfilePath = './Dockerfile' } } } | Out-Null
} else {
  Write-Host "Bikin service baru '$Nama'..."
  $body = @{
    type          = 'web_service'
    name          = $Nama
    ownerId       = $ownerId
    repo          = $Repo
    branch        = $Branch
    autoDeploy    = 'yes'
    envVars       = @(
      @{ key = 'SUPABASE_URL'; value = $sbUrl },
      @{ key = 'SUPABASE_KEY'; value = $sbKey }
    )
    serviceDetails = @{
      env               = 'docker'
      plan              = $Plan
      region            = $Region
      healthCheckPath   = $HealthCheck
      envSpecificDetails = @{ dockerfilePath = './Dockerfile' }
    }
  }
  $buat = Panggil POST '/services' $body
  $svcId = $buat.service.id
  Write-Host "Service dibuat: $svcId"
}

# pastikan env var terisi (kalau service sudah ada sebelumnya)
Panggil PUT "/services/$svcId/env-vars" @(
  @{ key = 'SUPABASE_URL'; value = $sbUrl },
  @{ key = 'SUPABASE_KEY'; value = $sbKey }
) | Out-Null
Write-Host 'Env var SUPABASE_URL & SUPABASE_KEY tersimpan.'

# ---------- 4. deploy + tunggu ----------
$dep = Panggil POST "/services/$svcId/deploys" @{ clearCache = 'do_not_clear' }
Write-Host "Deploy mulai: $($dep.id)"

for ($i = 1; $i -le 60; $i++) {
  Start-Sleep -Seconds 10
  $s = Panggil GET "/services/$svcId"
  $d = Panggil GET "/services/$svcId/deploys?limit=1"
  $status = $d[0].deploy.status
  Write-Host ("[{0,2}0s] status: {1}" -f $i, $status)
  if ($status -eq 'live')  { break }
  if ($status -eq 'build_failed' -or $status -eq 'canceled') {
    $log = Panggil GET "/services/$svcId/deploys/$($d[0].deploy.id)/events?limit=40"
    $log | ForEach-Object { "  $($_.event.timestamp) $($_.event.type): $($_.event.text)" }
    throw "Deploy gagal ($status)."
  }
}

$url = (Panggil GET "/services/$svcId").service.serviceDetails.url
if (-not $url) { $url = "https://$Nama.onrender.com" }
Write-Host ''
Write-Host "SELESAI. URL: $url" -ForegroundColor Green
Write-Host "Tes: $url/landing.php"