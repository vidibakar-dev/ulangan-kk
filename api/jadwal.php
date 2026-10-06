<?php
// api untuk halaman jadwal. dipanggil js pakai fetch.
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'ambil') {
  $ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  $r = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=ulanganid,nama_ujian,tanggal_dimulai,tanggal_selesai,durasi,status,mapel(nama_mapel)');
  if (!$r) {
    echo json_encode(['ok' => false, 'pesan' => 'ulangan tidak ketemu']);
    exit;
  }
  $u = $r[0];
  echo json_encode(['ok' => true, 'data' => [
    'ulanganid' => $u['ulanganid'],
    'nama_ujian' => $u['nama_ujian'],
    'tanggal_dimulai' => $u['tanggal_dimulai'],
    'tanggal_selesai' => $u['tanggal_selesai'],
    'durasi' => $u['durasi'],
    'status' => $u['status'],
    'nama_mapel' => $u['mapel']['nama_mapel'] ?? '-',
  ]]);
  exit;
}

if ($aksi === 'simpan') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $mulai = trim($masuk['tanggal_dimulai'] ?? '');
  $selesai = trim($masuk['tanggal_selesai'] ?? '');
  $durasi = (int) ($masuk['durasi'] ?? 0);
  $status = $masuk['status'] ?? '';
  if (!$ulanganid || $mulai === '' || $selesai === '' || $durasi <= 0) {
    echo json_encode(['ok' => false, 'pesan' => 'data belum lengkap']);
    exit;
  }
  if ($status !== 'aktif' && $status !== 'nonaktif') {
    echo json_encode(['ok' => false, 'pesan' => 'status salah']);
    exit;
  }
  if (strtotime($selesai) <= strtotime($mulai)) {
    echo json_encode(['ok' => false, 'pesan' => 'waktu selesai harus setelah mulai']);
    exit;
  }
  if (!sb_ubah('ulangan', 'ulanganid=eq.' . $ulanganid, [
    'tanggal_dimulai' => $mulai,
    'tanggal_selesai' => $selesai,
    'durasi' => $durasi,
    'status' => $status,
  ])) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal simpan jadwal']);
    exit;
  }
  echo json_encode(['ok' => true]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
