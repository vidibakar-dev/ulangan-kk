<?php
// router untuk `php -S`. file statis (css/js/gambar) dikirim langsung dari sini
// supaya bisa memakai header cache + gzip — pindah-pindah halaman jadi cepat
// karena css/js tidak diunduh ulang setiap kali.
// halaman .php diserahkan ke server bawaan (tetap dinamis, no-store).
//
// KEAMANAN (penting saat dibuka ke internet / lewat cloudflared):
// hanya ekstensi di daftar $mime yang boleh disajikan. Sebelumnya berkas yang
// tidak dikenal di-`return false` yang artinya "serahkan ke server bawaan php",
// dan server bawaan php menyajikan berkas apa pun di folder ini apa adanya —
// termasuk .env (berisi key supabase), .git/ (seluruh riwayat repo), .htaccess,
// dan *.sql (skema + RPC). Sekarang semuanya ditolak 404.

$mime = [
  'css' => 'text/css; charset=UTF-8',
  'js' => 'application/javascript; charset=UTF-8',
  'mjs' => 'application/javascript; charset=UTF-8',
  'png' => 'image/png',
  'jpg' => 'image/jpeg',
  'jpeg' => 'image/jpeg',
  'gif' => 'image/gif',
  'svg' => 'image/svg+xml',
  'webp' => 'image/webp',
  'ico' => 'image/x-icon',
  'woff' => 'font/woff',
  'woff2' => 'font/woff2',
  'ttf' => 'font/ttf',
  'json' => 'application/json; charset=UTF-8',
  'webmanifest' => 'application/manifest+json; charset=UTF-8',
  // template unduhan di halaman kelola soal
  'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// halaman php tetap diserahkan ke server bawaan php supaya dieksekusi.
if (substr($path, -4) === '.php') return false;

$berkas = realpath(__DIR__ . $path);
$ext = $berkas === false ? '' : strtolower(pathinfo($berkas, PATHINFO_EXTENSION));

// tolak berkas tersembunyi (.env, .htaccess, .gitignore) dan folder tersembunyi
// (.git, .wrangler, .vscode) di posisi mana pun pada url.
$segmen = array_values(array_filter(explode('/', trim($path, '/')), fn($s) => $s !== ''));
$nama = basename($path);
$tersembunyi = $nama !== '' && $nama[0] === '.';
foreach ($segmen as $s) {
  if ($s[0] === '.') { $tersembunyi = true; break; }
}

// folder internal: isinya tidak ada yang perlu dibuka browser.
// data/ = catatan rate limit login (nama akun), node_modules/, migrations/.
$folder_internal = in_array(strtolower($segmen[0] ?? ''), ['data', 'node_modules', 'migrations', 'vendor'], true);

// tolak juga: path keluar folder proyek dan ekstensi yang tidak diizinkan.
if ($berkas === false || strpos($berkas, __DIR__) !== 0 || $tersembunyi || $folder_internal || !isset($mime[$ext])) {
  // folder biasa (mis. "/") diserahkan ke server bawaan supaya index.php tetap jalan.
  if ($berkas !== false && is_dir($berkas) && !$tersembunyi && !$folder_internal && strpos($berkas, __DIR__) === 0) return false;
  http_response_code(404);
  header('Content-Type: text/plain; charset=UTF-8');
  echo 'Berkas tidak ditemukan.';
  return true;
}

// ?v=... di url artinya versi file: boleh cache sangat lama. tanpa versi: 1 hari.
if (isset($_GET['v'])) {
  header('Cache-Control: public, max-age=31536000, immutable');
} else {
  header('Cache-Control: public, max-age=86400');
}

$isi = file_get_contents($berkas);
$gzip = isset($_SERVER['HTTP_ACCEPT_ENCODING']) && strpos($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false;
if ($gzip && in_array($ext, ['css', 'js', 'mjs', 'json', 'svg'], true)) {
  $isi = gzencode($isi, 6);
  header('Content-Encoding: gzip');
}
header('Content-Type: ' . $mime[$ext]);
header('Content-Length: ' . strlen($isi));
echo $isi;
return true;
