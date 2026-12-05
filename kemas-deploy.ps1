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
$phpDilewati = @('router.php', 'UjianSiswaController.php', 'murid.php', 'config.contoh.php')
if (-not $DenganCek) { $phpDilewati += 'cek-lingkungan.php' }
$php = Get-ChildItem -File -Filter *.php | Where-Object { $phpDilewati -notcontains $_.Name }
$rootLain = @(
  'login.css', 'landing.css',
  'login.js', 'buat_ulangan.js', 'hasil_ulangan.js', 'jaadwal_ulangan.js',
  'kelola.js', 'profil.js', 'soal.js',
  'manifest.json',
  'template-import-soal.docx'
)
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
if (-not $TanpaKunci) {
  if (Test-Path "config.php") { Copy-Item "config.php" $dist -Force }
  else { Write-Host "  PERINGATAN: config.php lokal tidak ada; buat di server." -ForegroundColor Yellow }
}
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