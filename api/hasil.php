<?php
// api untuk halaman hasil. dipanggil js pakai fetch.
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';
$ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
if (!$ulanganid) {
  echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
  exit;
}

if ($aksi === 'info') {
  $r = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=nama_ujian,mapel(nama_mapel)');
  if (!$r) {
    echo json_encode(['ok' => false, 'pesan' => 'ulangan tidak ketemu']);
    exit;
  }
  echo json_encode(['ok' => true, 'data' => [
    'nama_ujian' => $r[0]['nama_ujian'],
    'nama_mapel' => $r[0]['mapel']['nama_mapel'] ?? '-',
  ]]);
  exit;
}

if ($aksi === 'daftar') {
  $r = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&select=*,users(nama,kelas)') ?? [];
  $keluar = [];
  foreach ($r as $p) {
    $keluar[] = [
      'pengerjaanid' => $p['pengerjaanid'],
      'userid' => $p['userid'],
      'waktuselesai' => $p['waktu_selesai'] ?? $p['waktuselesai'] ?? null,
      'nilai' => $p['nilai'],
      'status' => $p['status'],
      'nama' => $p['users']['nama'] ?? null,
      'kelas' => $p['users']['kelas'] ?? null,
    ];
  }
  echo json_encode(['ok' => true, 'data' => $keluar]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
