# ============================================================
#  kemas-deploy.ps1 - siapkan folder yang siap di-upload ke hosting
#
#  Hasilnya folder `dist\` berisi HANYA berkas yang dipakai aplikasi.
#  Yang tidak perlu (skrip dev, SQL, dokumen, prototipe .html, kunci lokal
#  yang aman) tidak ikut, jadi tidak ada yang bisa bocor di hosting.
#
#  Pakai:
#     powershell -ExecutionPolicy Bypass -File .\kemas-deploy.ps1
#     powershell -ExecutionPolicy Bypass -File .\kemas-deploy.ps1 -TanpaKunci
#
#  -TanpaKunci : jangan salin config.php (nanti buat sendiri di server).
#  Tanpa flag itu, config.php lokal (berisi service_role) ikut tersalin
#  supaya situs langsung jalan. Folder dist\ berisi rahasia -> jangan
#  di-commit / dibagikan.
# ============================================================

param(
  [string]$Tujuan = "dist",
  [switch]$TanpaKunci
)

$ErrorActionPreference = "Stop"
$akar = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $akar

$dist = Join-Path $akar $Tujuan
if (Test-Path $dist) { Remove-Item $dist -Recurse -Force }
New-Item -ItemType Directory -Force -Path $dist | Out-Null

# ---------- daftar berkas ----------

# halaman & logika PHP di root (semua *.php kecuali berkas khusus lokal)
$phpDilewati = @('router.php', 'UjianSiswaController.php', 'murid.php', 'config.contoh.php')
$php = Get-ChildItem -File -Filter *.php | Where-Object { $phpDilewati -notcontains $_.Name }

# css & js root yang benar-benar dipanggil halaman (sisanya skrip dev)
$rootLain = @(
  'login.css', 'landing.css',
  'login.js', 'buat_ulangan.js', 'hasil_ulangan.js', 'jaadwal_ulangan.js',
  'kelola.js', 'profil.js', 'soal.js',
  'manifest.json'
)

# ---------- salin ----------
foreach ($f in $php) { Copy-Item $f.FullName $dist -Force }
foreach ($n in $rootLain) {
  if (Test-Path $n) { Copy-Item $n $dist -Force }
  else { Write-Host "  (lewat) $n tidak ada" -ForegroundColor DarkYellow }
}

Copy-Item "assets" $dist -Recurse -Force
Copy-Item "api" $dist -Recurse -Force
Copy-Item ".htaccess" $dist -Force
Copy-Item "cek-lingkungan.php" $dist -Force

# config.php: berisi service_role -> hanya kalau diminta
if (-not $TanpaKunci) {
  if (Test-Path "config.php") { Copy-Item "config.php" $dist -Force }
  else { Write-Host "  PERINGATAN: config.php lokal tidak ada; buat di server." -ForegroundColor Yellow }
}

# folder data/ untuk catatan rate-limit login + penjaga .htaccess
$data = Join-Path $dist "data"
New-Item -ItemType Directory -Force -Path $data | Out-Null
@'
<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
  Deny from all
</IfModule>
'@ | Set-Content -Path (Join-Path $data ".htaccess") -Encoding ASCII

# ---------- ringkasan ----------
$semua = Get-ChildItem $dist -Recurse -File
$ukuran = [math]::Round((($semua | Measure-Object Length -Sum).Sum / 1KB), 0)

Write-Host ""
Write-Host "SELESAI. Folder siap upload: $dist" -ForegroundColor Green
Write-Host ("  {0} berkas, {1} KB" -f $semua.Count, $ukuran)
Write-Host ""
Write-Host "Tidak ikut (dan memang tidak boleh ikut):" -ForegroundColor DarkGray
Write-Host "  *.sql, *.md, *.mjs, *.ps1, *.docx, *.html (prototipe), package*.json,"
Write-Host "  Dockerfile, render.yaml, .env*, .dockerignore, .gitignore,"
Write-Host "  node_modules/, _dev/, audit*/, migrations/, .secrets/, .wrangler/,"
Write-Host "  db.js, index.js, seeds.js, router.php, murid.php, UjianSiswaController.php"
Write-Host ""
if (-not $TanpaKunci) {
  Write-Host "PERINGATAN: dist\config.php berisi SERVICE_ROLE KEY." -ForegroundColor Yellow
  Write-Host "  - jangan di-commit ke git (dist/ sudah masuk .gitignore)" -ForegroundColor Yellow
  Write-Host "  - upload lewat FTP / File Manager, jangan zippy dibagikan" -ForegroundColor Yellow
}
Write-Host ""
Write-Host "Langkah upload (InfinityFree):" -ForegroundColor Cyan
Write-Host "  1. Control Panel -> Online File Manager -> buka htdocs/"
Write-Host "  2. hapus isi bawaan (kalau ada), lalu upload SEMUA isi dist\ ke htdocs/"
Write-Host "     (upload dalam bentuk zip lalu Extract lebih cepat)"
Write-Host "  3. buka https://domainmu/cek-lingkungan.php -> semua harus OK"
Write-Host "  4. buka https://domainmu/cek-lingkungan.php?teks=1 untuk menyalin hasil"
Write-Host "  5. HAPUS cek-lingkungan.php setelah beres"