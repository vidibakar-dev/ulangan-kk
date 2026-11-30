#Requires -Version 5.1
<#
  unggah-dist.ps1 - unggah isi folder dist\ ke hosting lewat FTP.

  Dibuat untuk hosting bersama (cPanel / DirectAdmin / ByetHost / InfinityFree).
  Tidak perlu FileZilla, tidak perlu klik-klik. Folder dibuat otomatis.

  Pakai:
    powershell -ExecutionPolicy Bypass -File .\unggah-dist.ps1 `
      -Server "ftpupload.net" -Pengguna "if0_12345678" -Sandi "rahasia" `
      -Tujuan "htdocs" -Domain "https://ujianku.rf.gd"

  Lihat-lihat dulu tanpa mengunggah apa pun (aman):
      ... -Uji

  Parameter:
    -Server    alamat FTP (tanpa ftp://). Contoh: ftpupload.net / ftp.domainmu.com
    -Pengguna  username FTP
    -Sandi     password FTP
    -Tujuan    folder akar web di hosting. Umumnya: htdocs / public_html / www
               /httpdocs. Kalau ragu, jalankan -Uji dulu dan lihat daftar folder.
    -Port      default 21
    -Lokal     default dist
    -Domain    opsional. Kalau diisi, setelah unggah skrip memeriksa domainnya.
    -Tls       pakai FTP-over-TLS (kalau hosting mewajibkan)
    -Uji       hanya menampilkan rencana, tidak mengunggah
    -Timpa     unggah ulang semua berkas (default: lewati yang ukurannya sama)
#>
param(
  [Parameter(Mandatory = $true)][string]$Server,
  [Parameter(Mandatory = $true)][string]$Pengguna,
  [Parameter(Mandatory = $true)][string]$Sandi,
  [string]$Tujuan = "htdocs",
  [int]$Port = 21,
  [string]$Lokal = "dist",
  [string]$Domain = "",
  [switch]$Tls,
  [switch]$Uji,
  [switch]$Timpa
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $Lokal)) {
  throw "Folder '$Lokal' tidak ada. Jalankan dulu: powershell -ExecutionPolicy Bypass -File .\kemas-deploy.ps1"
}

$akar = (Resolve-Path $Lokal).Path
$berkas = Get-ChildItem $akar -Recurse -File | Sort-Object FullName
if (-not $berkas) { throw "Folder '$Lokal' kosong." }

$kred = New-Object System.Net.NetworkCredential($Pengguna, $Sandi)
$basis = "ftp://{0}:{1}" -f $Server, $Port
if ($Tls) { [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.SecurityProtocolType]::Tls12 }

$Tujuan = $Tujuan.Trim('/')

function Ftp-BuatRequest([string]$jalur, [string]$metode) {
  $r = [System.Net.FtpWebRequest]::Create("$basis/$jalur")
  $r.Credentials = $kred
  $r.Method = $metode
  $r.UseBinary = $true
  $r.UsePassive = $true
  $r.KeepAlive = $false
  $r.EnableSsl = $Tls.IsPresent
  $r.Timeout = 30000
  $r.ReadWriteTimeout = 90000
  return $r
}

function Ftp-Ada([string]$jalur) {
  try {
    $r = Ftp-BuatRequest $jalur ([System.Net.WebRequestMethods+Ftp]::ListDirectory)
    $resp = $r.GetResponse(); $resp.Close()
    return $true
  } catch { return $false }
}

function Ftp-Ukuran([string]$jalur, [string]$namaBerkas) {
  try {
    $r = Ftp-BuatRequest $jalur ([System.Net.WebRequestMethods+Ftp]::ListDirectoryDetails)
    $resp = $r.GetResponse()
    $sr = New-Object System.IO.StreamReader($resp.GetResponseStream())
    $teks = $sr.ReadToEnd(); $sr.Close(); $resp.Close()
    foreach ($baris in ($teks -split "`r?`n")) {
      if ($baris -match "\s(\d+)\s+\S+\s+\S+\s+(?:\d+\s+)?(\S.*)$") {
        if ($Matches[2].Trim() -eq $namaBerkas) { return [int]$Matches[1] }
      }
    }
    return -1
  } catch { return -1 }
}

function Ftp-Folder([string]$jalur) {
  if ([string]::IsNullOrWhiteSpace($jalur)) { return }
  $tumbuh = ""
  foreach ($b in ($jalur.Trim('/') -split '/')) {
    if ($b -eq "") { continue }
    $tumbuh = if ($tumbuh -eq "") { $b } else { "$tumbuh/$b" }
    if (-not (Ftp-Ada $tumbuh)) {
      try {
        $r = Ftp-BuatRequest $tumbuh ([System.Net.WebRequestMethods+Ftp]::MakeDirectory)
        $resp = $r.GetResponse(); $resp.Close()
        Write-Host ("   + folder  {0}" -f $tumbuh) -ForegroundColor DarkGray
      } catch {
        if (-not (Ftp-Ada $tumbuh)) { throw "Gagal membuat folder $tumbuh : $($_.Exception.Message)" }
      }
    }
  }
}

function Ftp-Unggah([string]$lokal, [string]$remote) {
  $r = Ftp-BuatRequest $remote ([System.Net.WebRequestMethods+Ftp]::UploadFile)
  $isi = [System.IO.File]::ReadAllBytes($lokal)
  $r.ContentLength = $isi.Length
  $s = $r.GetRequestStream()
  $s.Write($isi, 0, $isi.Length)
  $s.Close()
  $resp = $r.GetResponse()
  $kode = $resp.StatusCode
  $resp.Close()
  return $kode
}

# ---------- rencana ----------
Write-Host ""
Write-Host "Unggah ke : $Server`:$Port" -ForegroundColor Cyan
Write-Host "Akar web  : /$Tujuan"
Write-Host "Sumber    : $akar"
Write-Host "Berkas    : $($berkas.Count)"
Write-Host ""

if ($Uji) {
  Write-Host "MODE UJI - tidak ada yang diunggah. Rencananya:" -ForegroundColor Yellow
  $folder = @()
  foreach ($f in $berkas) {
    $rel = $f.FullName.Substring($akar.Length + 1).Replace('\', '/')
    $rtr = "$Tujuan/$rel"
    $d = ($rtr -split '/')[0..(($rtr -split '/').Count - 2)] -join '/'
    if ($d) { $folder += $d }
    Write-Host ("   {0,-52} {1,8} B" -f $rel, $f.Length)
  }
  Write-Host ""
  Write-Host "Folder yang akan dipastikan ada:" -ForegroundColor Yellow
  $folder | Sort-Object -Unique | ForEach-Object { Write-Host "   $_" }
  Write-Host ""
  Write-Host "Untuk benar-benar mengunggah, ulangi tanpa -Uji."
  exit 0
}

# ---------- cek koneksi ----------
Write-Host "Menghubungi server..." -NoNewline
try {
  $null = Ftp-Ada $Tujuan
  Write-Host " tersambung." -ForegroundColor Green
} catch {
  throw "Tidak bisa masuk ke FTP. Periksa Server/Pengguna/Sandi/Port. Pesan: $($_.Exception.Message)"
}

Ftp-Folder $Tujuan

# ---------- unggah ----------
$sukses = 0; $lewat = 0; $gagal = @()
$i = 0
foreach ($f in $berkas) {
  $i++
  $rel = $f.FullName.Substring($akar.Length + 1).Replace('\', '/')
  $rtr = "$Tujuan/$rel"
  $d = ($rtr -split '/')[0..(($rtr -split '/').Count - 2)] -join '/'
  if ($d) { Ftp-Folder $d }

  if (-not $Timpa) {
    $ukuranRemote = Ftp-Ukuran $d $f.Name
    if ($ukuranRemote -eq $f.Length) {
      Write-Host ("   [skip] {0} (sudah ada, ukuran sama)" -f $rel) -ForegroundColor DarkGray
      $lewat++
      continue
    }
  }

  try {
    $kode = Ftp-Unggah $f.FullName $rtr
    Write-Host ("   [ok  ] {0}  ({1})" -f $rel, $kode) -ForegroundColor Green
    $sukses++
  } catch {
    Write-Host ("   [GAGAL] {0} : {1}" -f $rel, $_.Exception.Message) -ForegroundColor Red
    $gagal += $rel
  }
}

Write-Host ""
Write-Host ("Selesai. terunggah: {0}, dilewati: {1}, gagal: {2}" -f $sukses, $lewat, $gagal.Count) -ForegroundColor Cyan
if ($gagal.Count) {
  Write-Host "Berkas yang gagal:" -ForegroundColor Red
  $gagal | ForEach-Object { Write-Host "   $_" }
}

# ---------- periksa hasil ----------
if ($Domain) {
  $Domain = $Domain.TrimEnd('/')
  Write-Host ""
  Write-Host "Memeriksa $Domain ..." -ForegroundColor Cyan
  foreach ($jalur in @('landing.php', 'login-admin.php', 'cek-lingkungan.php')) {
    try {
      $r = Invoke-WebRequest -Uri "$Domain/$jalur" -TimeoutSec 30 -UseBasicParsing -MaximumRedirection 0 -ErrorAction Stop
      Write-Host ("   {0,-22} {1}" -f $jalur, $r.StatusCode) -ForegroundColor Green
    } catch {
      $kode = "?"
      try { $kode = $_.Exception.Response.StatusCode.value__ } catch { }
      if ($kode -in 301, 302, 303, 307) {
        Write-Host ("   {0,-22} {1} (alihkan - normal, PHP jalan)" -f $jalur, $kode) -ForegroundColor Green
      } else {
        Write-Host ("   {0,-22} {1}  {2}" -f $jalur, $kode, $_.Exception.Message) -ForegroundColor Red
      }
    }
  }
  Write-Host ""
  Write-Host "Langkah terakhir: login admin di $Domain/login-admin.php," -ForegroundColor Yellow
  Write-Host "lalu buka $Domain/cek-lingkungan.php - semua harus OK." -ForegroundColor Yellow
  Write-Host "Setelah itu HAPUS cek-lingkungan.php dari hosting." -ForegroundColor Yellow
}
