<?php
// api untuk halaman buat ulangan. dipanggil js pakai fetch.
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'mapel') {
  $mapel = sb_ambil('mapel', 'select=mapelid,nama_mapel&order=mapelid') ?? [];
  echo json_encode(['ok' => true, 'mapel' => $mapel]);
  exit;
}

if ($aksi === 'tambah') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $mapelid = (int) ($masuk['mapelid'] ?? 0);
  $nama = trim($masuk['nama_ujian'] ?? '');
  $mulai = trim($masuk['tanggal_dimulai'] ?? '');
  $selesai = trim($masuk['tanggal_selesai'] ?? '');
  $durasi = (int) ($masuk['durasi'] ?? 0);
  $deskripsi = trim($masuk['deskripsi'] ?? '');
  if ($nama === '' || !$mapelid || $mulai === '' || $selesai === '' || !$durasi) {
    echo json_encode(['ok' => false, 'pesan' => 'data belum lengkap']);
    exit;
  }
  $baru = sb_tambah('ulangan', [
    'mapelid' => $mapelid,
    'nama_ujian' => $nama,
    'tanggal_dimulai' => $mulai,
    'tanggal_selesai' => $selesai,
    'durasi' => $durasi,
    'deskripsi' => $deskripsi,
  ]);
  if (!$baru) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal membuat ulangan']);
    exit;
  }
  echo json_encode(['ok' => true, 'ulanganid' => (int) $baru[0]['ulanganid']]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
