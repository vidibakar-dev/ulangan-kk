<?php
// upload foto soal ke Supabase Storage. hanya guru. dipakai soal.js via fetch.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

function gagal($pesan) {
  echo json_encode(['ok' => false, 'pesan' => $pesan]);
  exit;
}

if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  gagal('hanya guru yang boleh mengunggah foto');
}

$file = $_FILES['file'] ?? null;
if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) gagal('tidak ada file yang dipilih');
if ($file['error'] !== UPLOAD_ERR_OK) gagal('unggahan gagal, coba lagi');
if ($file['size'] > 5 * 1024 * 1024) gagal('ukuran foto maksimal 5 MB');

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
if (!isset($ekstensi[$mime])) gagal('format harus JPG, PNG, WebP, atau GIF');

$nama = 'soal/' . date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ekstensi[$mime];
$tujuan = 'soal-foto/' . $nama;

// pastikan bucket tersedia (idempoten).
if (sb_storage('GET', '/bucket/soal-foto') === null) {
  sb_storage('POST', '/bucket', [
    'id' => 'soal-foto',
    'name' => 'soal-foto',
    'public' => false,
    'file_size_limit' => 5242880,
    'allowed_mime_types' => array_values($ekstensi),
  ]);
}

$ch = curl_init(SUPABASE_URL . '/storage/v1/object/' . $tujuan);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => ['file' => new CURLFile($file['tmp_name'], $mime, basename($file['name']))],
  CURLOPT_HTTPHEADER => [
    'apikey: ' . SUPABASE_KEY,
    'Authorization: Bearer ' . SUPABASE_KEY,
    'x-upsert: true',
  ],
  CURLOPT_TIMEOUT => 30,
]);
$jawab = curl_exec($ch);
$kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($jawab === false || $kode < 200 || $kode >= 300) gagal('gagal menyimpan foto, coba lagi');

echo json_encode(['ok' => true, 'url' => 'api/gambar.php?f=' . $tujuan]);
