# jalankan-publik.ps1
# Menyalakan web ulangan-kk supaya bisa dibuka publik lewat Cloudflare Tunnel,
# lengkap dengan watchdog: kalau terowongan putus/mati, otomatis dinyalakan lagi.
#
# Cara pakai:
#   powershell -ExecutionPolicy Bypass -File .\jalankan-publik.ps1
#   powershell -ExecutionPolicy Bypass -File .\jalankan-publik.ps1 -Port 8010
#   powershell -ExecutionPolicy Bypass -File .\jalankan-publik.ps1 -TanpaWatchdog
#
# Yang dilakukan:
#   1. nyalakan php -S 127.0.0.1:<port> pakai router.php (kalau belum jalan)
#   2. buka cloudflared quick tunnel ke port itu  → URL https://xxxx.trycloudflare.com
#   3. simpan URL ke url-publik.txt + tampilkan di layar
#   4. tiap 20 detik: cek terowongan masih hidup; kalau mati / tidak menjawab,
#      nyalakan ulang dan tampilkan URL baru
#   Ctrl+C = server + tunnel ikut mati.
#
# Catatan jaringan: sebagian jaringan (DPI / Internet Positif) mematikan QUIC
# (UDP 7844), jadi cloudflared putus-nyambung terus. Karena itu default di sini
# dipakai --protocol http2 (lewat TCP 443) yang jauh lebih tahan.
# Kalau quick tunnel gagal total, script pindah ke jalur ambil kredensial
# manual lewat HTTP/2 (butuh node + tunnel-cloudflare-http2.mjs).

param(
  [int]$Port = 8000,
  [switch]$TanpaWatchdog
)

$ErrorActionPreference = 'Stop'
$folder      = Split-Path -Parent $MyInvocation.MyCommand.Path
$php         = 'C:\Users\alokg\php\php.exe'
$cloudflared = 'C:\Program Files (x86)\cloudflared\cloudflared.exe'
$log         = Join-Path $env:TEMP 'cloudflared-ulangan.log'
$berkasUrl   = Join-Path $folder 'url-publik.txt'

if ($env:PHP_EXE)         { $php = $env:PHP_EXE }
if ($env:CLOUDFLARED_EXE) { $cloudflared = $env:CLOUDFLARED_EXE }

# --- satu instance saja -----------------------------------------------------
# Mutex "Global\" tidak bisa diandalkan di akun pengguna biasa (butuh privilege
# khusus), dan kalau gagal justru bikin dua watchdog jalan bareng -> dua tunnel
# -> URL saling ganti. Jadi diperiksa lewat daftar proses: kalau ada powershell
# lain yang menjalankan script ini, keluar.
$lain = Get-CimInstance Win32_Process -Filter "Name='powershell.exe'" -ErrorAction SilentlyContinue |
        Where-Object { $_.CommandLine -and $_.CommandLine -like '*jalankan-publik*' -and $_.ProcessId -ne $PID }
if ($lain) {
  Write-Host "tunnel sudah dijalankan proses lain (PID $($lain[0].ProcessId -join ', ')) - keluar." -ForegroundColor DarkYellow
  exit 0
}

if (!(Test-Path $php))         { throw "php.exe tidak ada di $php" }
if (!(Test-Path $cloudflared)) { throw "cloudflared.exe tidak ada di $cloudflared" }
if (!(Test-Path (Join-Path $folder 'router.php'))) { throw "router.php tidak ada di $folder" }

# ---------------------------------------------------------------------------
# 1. server php
# ---------------------------------------------------------------------------
$server = $null
$dipakai = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
if ($dipakai) {
  Write-Host "port $Port sudah dipakai (PID $($dipakai[0].OwningProcess)) - pakai server yang ada." -ForegroundColor DarkGray
} else {
  Write-Host "menyalakan php di http://127.0.0.1:$Port ..." -ForegroundColor Cyan
  $server = Start-Process -FilePath $php `
    -ArgumentList @('-d', 'display_errors=0', '-S', "127.0.0.1:$Port", 'router.php') `
    -WorkingDirectory $folder -PassThru -WindowStyle Hidden
  Start-Sleep -Seconds 2
  if ($server.HasExited) { throw "server php gagal jalan (keluar dengan kode $($server.ExitCode))" }
}

# ---------------------------------------------------------------------------
# 2. util
# ---------------------------------------------------------------------------
$polaUrl = 'https://(?!api\.)[a-z0-9-]+\.trycloudflare\.com'

function Baca-Log {
  if (Test-Path $log) { return (Get-Content $log -Raw -ErrorAction SilentlyContinue) }
  return $null
}

function Tunggu-Url([object]$proses, [string]$pola, [int]$detik = 25) {
  for ($i = 0; $i -lt $detik; $i++) {
    Start-Sleep -Seconds 1
    $teks = Baca-Log
    if ($teks) {
      $m = [regex]::Match($teks, $pola)
      if ($m.Success) { return $m.Value }
    }
    if ($proses.HasExited) { return $null }
  }
  return $null
}

function Matikan([object]$proses) {
  if ($proses -and !$proses.HasExited) {
    Stop-Process -Id $proses.Id -Force -ErrorAction SilentlyContinue
  }
}

function Coba-QuickTunnel([string]$protocol) {
  if (Test-Path $log) { Remove-Item $log -Force -ErrorAction SilentlyContinue }
  $argumen = @('tunnel', '--no-autoupdate', '--edge-ip-version', '4', '--url', "http://127.0.0.1:$Port")
  if ($protocol) { $argumen += @('--protocol', $protocol) }
  $p = Start-Process -FilePath $cloudflared -ArgumentList $argumen `
    -RedirectStandardError $log -PassThru -WindowStyle Hidden
  $u = Tunggu-Url $p $polaUrl 40
  if ($u) { return @{ proses = $p; url = $u } }
  Matikan $p
  return $null
}

function Coba-TokenTunnel {
  Write-Host 'quick tunnel biasa gagal, pindah ke jalur HTTP/2 (kredensial manual) ...' -ForegroundColor Yellow
  $node = (Get-Command node -ErrorAction SilentlyContinue).Source
  if (!$node) { throw 'node tidak ditemukan di PATH, jalur HTTP/2 tidak bisa dipakai' }
  $ambil = Join-Path $folder 'tunnel-cloudflare-http2.mjs'
  if (!(Test-Path $ambil)) { throw "$ambil tidak ada" }

  $info = ((& $node $ambil 2>&1 | Out-String).Trim()) | ConvertFrom-Json
  if (!$info.hostname) { throw 'gagal ambil kredensial quick tunnel lewat HTTP/2' }

  $jsonToken = @{ a = $info.account_tag; t = $info.id; s = $info.secret } | ConvertTo-Json -Compress
  $token = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($jsonToken))

  if (Test-Path $log) { Remove-Item $log -Force -ErrorAction SilentlyContinue }
  $p = Start-Process -FilePath $cloudflared `
    -ArgumentList @('tunnel', '--no-autoupdate', '--edge-ip-version', '4', '--url', "http://127.0.0.1:$Port", 'run', '--token', $token) `
    -RedirectStandardError $log -PassThru -WindowStyle Hidden

  for ($i = 0; $i -lt 25; $i++) {
    Start-Sleep -Seconds 1
    $teks = Baca-Log
    if ($teks -and $teks -match 'Registered tunnel connection') { break }
    if ($p.HasExited) { break }
  }
  if ($p.HasExited) { throw "cloudflared (jalur HTTP/2) mati. cek log: $log" }
  return @{ proses = $p; url = "https://$($info.hostname)" }
}

function Nyalakan-Tunnel {
  # QUIC (UDP 7844) sering diblokir jaringan Indonesia -> putus-nyambung.
  # Selalu utamakan http2 (TCP 443), coba 2x dengan waktu tunggu lega.
  for ($c = 1; $c -le 2; $c++) {
    Write-Host "mencoba quick tunnel via http2 (percobaan $c/2) ..." -ForegroundColor DarkGray
    $hasil = Coba-QuickTunnel 'http2'
    if ($hasil) { return $hasil }
    Start-Sleep -Seconds 3
  }
  Write-Host 'http2 gagal 2x, coba protokol default (quic) ...' -ForegroundColor Yellow
  $hasil = Coba-QuickTunnel $null
  if ($hasil) { return $hasil }
  return Coba-TokenTunnel
}

function Tulis-Banner([string]$url) {
  $isi = @(
    '',
    '==================================================',
    "  WEB PUBLIK : $url",
    "  LOKAL      : http://127.0.0.1:$Port",
    '==================================================',
    '  URL berubah kalau terowongan dinyalakan ulang.',
    '  Ctrl+C untuk stop.'
  )
  Write-Host ($isi -join "`n") -ForegroundColor Green
  Set-Content -Path $berkasUrl -Value $url -Encoding ascii
}

function Cek-Sehat([string]$url) {
  # jaringan sini kadang gagal resolusi DNS sesaat ("lookup ... i/o timeout").
  # coba 3x dulu sebelum dianggap mati, supaya URL tidak gampang ikut ganti.
  for ($c = 1; $c -le 3; $c++) {
    try {
      $r = Invoke-WebRequest -Uri "$url/landing.php" -Method Get -UseBasicParsing -TimeoutSec 15
      if ($r.StatusCode -ge 200 -and $r.StatusCode -lt 500) { return $true }
    } catch {
      # dibiarkan: coba lagi
    }
    if ($c -lt 3) { Start-Sleep -Seconds 4 }
  }
  return $false
}

# ---------------------------------------------------------------------------
# 3. nyalakan + jaga
# ---------------------------------------------------------------------------
$tunnel = $null
$url    = $null
$gagalBerturut = 0
$percobaan = 0

try {
  while ($true) {
    $percobaan++
    Write-Host "membuka terowongan cloudflare (percobaan $percobaan) ..." -ForegroundColor Cyan
    $t = Nyalakan-Tunnel
    $tunnel = $t.proses
    $url    = $t.url
    Tulis-Banner $url
    $gagalBerturut = 0

    # pantau terus
    while ($true) {
      Start-Sleep -Seconds 20
      if ($tunnel.HasExited) {
        Write-Host 'cloudflared mati - dinyalakan ulang.' -ForegroundColor Yellow
        break
      }
      if ($server -and $server.HasExited) {
        Write-Host 'server php mati - coba nyalakan lagi ...' -ForegroundColor Yellow
        $server = Start-Process -FilePath $php `
          -ArgumentList @('-d', 'display_errors=0', '-S', "127.0.0.1:$Port", 'router.php') `
          -WorkingDirectory $folder -PassThru -WindowStyle Hidden
      }
      if ($TanpaWatchdog) { continue }

      if (Cek-Sehat $url) {
        $gagalBerturut = 0
      } else {
        $gagalBerturut++
        Write-Host "cek publik gagal ($gagalBerturut/15) ..." -ForegroundColor DarkYellow
        # toleransi ~5 menit: cloudflared biasanya menyambung sendiri tanpa
        # ganti hostname. restart proses = hostname baru, jadi jangan keburu.
        if ($gagalBerturut -ge 15) {
          Write-Host 'terowongan tidak menjawab - restart.' -ForegroundColor Yellow
          Matikan $tunnel
          break
        }
      }
    }
    Matikan $tunnel
  }
} finally {
  Matikan $tunnel
  Matikan $server
  Write-Host 'server + tunnel dimatikan.' -ForegroundColor DarkGray
}