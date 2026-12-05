<?php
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
  'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (substr($path, -4) === '.php') return false;
$berkas = realpath(__DIR__ . $path);
$ext = $berkas === false ? '' : strtolower(pathinfo($berkas, PATHINFO_EXTENSION));
$segmen = array_values(array_filter(explode('/', trim($path, '/')), fn($s) => $s !== ''));
$nama = basename($path);
$tersembunyi = $nama !== '' && $nama[0] === '.';
foreach ($segmen as $s) {
  if ($s[0] === '.') { $tersembunyi = true; break; }
}
$folder_internal = in_array(strtolower($segmen[0] ?? ''), ['data', 'node_modules', 'migrations', 'vendor'], true);
if ($berkas === false || strpos($berkas, __DIR__) !== 0 || $tersembunyi || $folder_internal || !isset($mime[$ext])) {
  if ($berkas !== false && is_dir($berkas) && !$tersembunyi && !$folder_internal && strpos($berkas, __DIR__) === 0) return false;
  http_response_code(404);
  header('Content-Type: text/plain; charset=UTF-8');
  echo 'Berkas tidak ditemukan.';
  return true;
}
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
