<?php
require_once __DIR__ . '/../sesi.php';
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';
if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}
function pc_hitung($userid, $ulanganid) {
  $u = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=*');
  $maks = 5;
  if (is_array($u) && $u && isset($u[0]['maks_pelanggaran'])) {
    $maks = (int) $u[0]['maks_pelanggaran'];
    if ($maks < 1) $maks = 5;
  }
  $h = sb_ambil('pelanggaran', 'userid=eq.' . $userid . '&ulanganid=eq.' . $ulanganid . '&select=id');
  return [is_array($h) ? count($h) : 0, $maks];
}
$aksi = $_REQUEST['aksi'] ?? '';
if ($aksi === 'ambil') {
  $ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  list($jumlah, $maks) = pc_hitung((int) $_SESSION['userid'], $ulanganid);
  echo json_encode(['ok' => true, 'jumlah' => $jumlah, 'maksimal' => $maks, 'selesai' => $jumlah >= $maks]);
  exit;
}
if ($aksi === 'lapor') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $jenis = trim($masuk['jenis'] ?? '');
  if (!$ulanganid || $jenis === '') {
    echo json_encode(['ok' => false, 'pesan' => 'data belum lengkap']);
    exit;
  }
  if (($_SESSION['peran'] ?? '') !== 'siswa') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya siswa yang bisa melapor']);
    exit;
  }
  if (mb_strlen($jenis) > 100) {
    $jenis = mb_substr($jenis, 0, 100);
  }
  $userid = (int) $_SESSION['userid'];
  list($jumlah, $maks) = pc_hitung($userid, $ulanganid);
  if ($jumlah < $maks) {
    $tambah = sb_tambah('pelanggaran', [
      'userid' => $userid,
      'ulanganid' => $ulanganid,
      'nama_siswa' => (string) ($_SESSION['nama'] ?? ''),
      'kelas' => (string) ($_SESSION['kelas'] ?? ''),
      'jenis_pelanggaran' => $jenis,
    ]);
    if ($tambah === null) {
      echo json_encode(['ok' => false, 'pesan' => 'gagal mencatat pelanggaran']);
      exit;
    }
    $jumlah++;
  }
  echo json_encode(['ok' => true, 'jumlah' => $jumlah, 'maksimal' => $maks, 'selesai' => $jumlah >= $maks]);
  exit;
}
echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
exit;
