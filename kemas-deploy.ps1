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
  [switch]$TanpaKunci,
  [switch]$TanpaZip,
  [switch]$DenganCek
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
# cek-lingkungan.php hanya ikut kalau diminta (-DenganCek), supaya tidak
# ter-upload ulang setiap update setelah halaman itu dihapus dari hosting.
if (-not $DenganCek) { $phpDilewati += 'cek-lingkungan.php' }
$php = Get-ChildItem -File -Filter *.php | Where-Object { $phpDilewati -notcontains $_.Name }

# css & js root yang benar-benar dipanggil halaman (sisanya skrip dev)
$rootLain = @(
  'login.css', 'landing.css',
  'login.js', 'buat_ulangan.js', 'hasil_ulangan.js', 'jaadwal_ulangan.js',
  'kelola.js', 'profil.js', 'soal.js',
  'manifest.json',
  # dirujuk oleh tautan "Unduh template Word" di kelola_soal.php.
  # Tanpa ini tombolnya 404 di hosting (file hanya ada di mesin lokal).
  'template-import-soal.docx'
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
if ($DenganCek) {
  Write-Host "  (cek-lingkungan.php ikut - hapus lagi setelah dipakai)" -ForegroundColor DarkYellow
}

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

# ============================================================
#  BIKIN ZIP SIAP UPLOAD
#  JANGAN pakai Compress-Archive atau ZipFile::CreateFromDirectory di sini.
#  Di PowerShell 5.1 / .NET Framework keduanya menulis BACKSLASH pada nama
#  entri ("api\admin.php"). Saat di-extract di Linux (Plesk/cPanel), backslash
#  dianggap bagian nama berkas, jadi folder api\ dan assets\ TIDAK terbentuk
#  dan situs rusak. Zip dibuat manual per entri dengan '/' sebagai pemisah.
# ============================================================
if (-not $TanpaZip) {
  Add-Type -AssemblyName System.IO.Compression
  Add-Type -AssemblyName System.IO.Compression.FileSystem

  $zipPath = Join-Path $akar 'ujianku.zip'
  if (Test-Path $zipPath) { Remove-Item $zipPath -Force }

  $fsZip = [System.IO.File]::Open($zipPath, [System.IO.FileMode]::CreateNew)
  $arsip = New-Object System.IO.Compression.ZipArchive($fsZip, [System.IO.Compression.ZipArchiveMode]::Create)
  foreach ($f in (Get-ChildItem $dist -Recurse -File | Sort-Object FullName)) {
    $rel = $f.FullName.Substring($dist.Length + 1).Replace('\', '/')
    $en = $arsip.CreateEntry($rel, [System.IO.Compression.CompressionLevel]::Optimal)
    $st = $en.Open()
    $data = [System.IO.File]::ReadAllBytes($f.FullName)
    $st.Write($data, 0, $data.Length)
    $st.Close()
  }
  $arsip.Dispose()
  $fsZip.Close()

  # verifikasi cepat: pastikan tidak ada backslash & folder penting utuh
  $cek = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
  $nama = $cek.Entries | ForEach-Object { $_.FullName }
  $cek.Dispose()
  $salah = ($nama | Where-Object { $_ -match '\\' }).Count

  Write-Host ""
  Write-Host ("ZIP siap upload: {0}" -f $zipPath) -ForegroundColor Green
  Write-Host ("  {0} entri, {1:N0} KB, backslash salah: {2}" -f $nama.Count, ((Get-Item $zipPath).Length / 1KB), $salah)
  if ($salah -gt 0) { Write-Host "  PERINGATAN: zip berisi backslash, jangan diupload." -ForegroundColor Red }
  if (-not ($nama -contains '.htaccess')) { Write-Host "  PERINGATAN: .htaccess tidak masuk zip." -ForegroundColor Red }
}

Write-Host ""
Write-Host "Langkah upload:" -ForegroundColor Cyan
Write-Host "  1. buka File Manager hosting, masuk folder akar web"
Write-Host "     (Plesk: httpdocs | cPanel: public_html)"
Write-Host "  2. hapus berkas bawaan (index.html halaman default)"
Write-Host "  3. Upload 'ujianku.zip' lalu klik kanan -> Extract Files, extract DI FOLDER ITU"
Write-Host "  4. hapus ujianku.zip setelah selesai"
Write-Host "  5. tes /landing.php, lalu /cek-lingkungan.php (harus semua OK)"
Write-Host "  6. HAPUS cek-lingkungan.php setelah beres"