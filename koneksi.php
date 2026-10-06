<?php
// sambungan php ke supabase lewat rest api. tanpa composer.
// cara pakai: require 'koneksi.php'; lalu panggil sb_rpc / sb_ambil.

$lokasi_config = __DIR__ . '/config.php';
if (!file_exists($lokasi_config)) {
  die('config.php belum ada. copy config.contoh.php jadi config.php dulu.');
}
$config = require $lokasi_config;

define('SUPABASE_URL', $config['url']);
define('SUPABASE_KEY', $config['key']);

// panggil fungsi rpc (mis. login_user). balikin 1 baris / null.
function sb_rpc($nama, $param) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/rpc/' . $nama);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($param),
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
      'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  $jawab = curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  $data = json_decode($jawab, true);
  if (!is_array($data) || !$data) return null;
  return $data[0];
}

// sama kayak sb_rpc tapi balikin semua baris.
function sb_rpc_semua($nama, $param) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/rpc/' . $nama);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($param),
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
      'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  $jawab = curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  $data = json_decode($jawab, true);
  if (!is_array($data)) return null;
  return $data;
}

// ambil baris tabel. contoh: sb_ambil('mapel', 'select=*')
function sb_ambil($tabel, $query = 'select=*') {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel . '?' . $query);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  $jawab = curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  return json_decode($jawab, true);
}

// hapus baris tabel. contoh: sb_hapus('soal', 'soalid=eq.5')
function sb_hapus($tabel, $query) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel . '?' . $query);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'DELETE',
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return $kode >= 200 && $kode < 300;
}

// tambah baris, balikin daftar barisnya. contoh: sb_tambah('soal', [...])
function sb_tambah($tabel, $baris) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($baris),
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
      'Content-Type: application/json',
      'Prefer: return=representation',
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  $jawab = curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  $data = json_decode($jawab, true);
  if (!is_array($data) || !$data) return null;
  return $data;
}

// ubah baris. contoh: sb_ubah('soal', 'soalid=eq.5', ['pertanyaan' => '...'])
function sb_ubah($tabel, $query, $baris) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel . '?' . $query);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'PATCH',
    CURLOPT_POSTFIELDS => json_encode($baris),
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
      'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return $kode >= 200 && $kode < 300;
}
