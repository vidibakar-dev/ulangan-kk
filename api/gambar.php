<?php
// tampilkan foto soal dari penyimpanan private. butuh login (guru/siswa).
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  http_response_code(401);
  exit;
}

$f = $_GET['f'] ?? '';
if (!preg_match('#^soal-foto/soal/[A-Za-z0-9._-]+\.(?:jpg|png|webp|gif)$#', $f)) {
  http_response_code(400);
  exit;
}

$ch = curl_init(SUPABASE_URL . '/storage/v1/object/' . $f);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER => [
    'apikey: ' . SUPABASE_KEY,
    'Authorization: Bearer ' . SUPABASE_KEY,
  ],
  CURLOPT_TIMEOUT => 30,
]);
$isi = curl_exec($ch);
$kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$tipe = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($isi === false || $kode < 200 || $kode >= 300) {
  http_response_code(404);
  exit;
}

header('Content-Type: ' . ($tipe ?: 'image/jpeg'));
header('Cache-Control: private, max-age=86400');
echo $isi;
