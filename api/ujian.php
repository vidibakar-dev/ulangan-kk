<?php
// api untuk halaman ujian (ambil soal + simpan nilai). dipanggil js pakai fetch.
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'soal') {
  $ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  $semua = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=soalid,ulanganid,pertanyaan,tipe_soal,nomor_soal&order=nomor_soal') ?? [];
  $soal = [];
  foreach ($semua as $s) {
    if (($s['tipe_soal'] ?? '') === 'pilihan ganda') $soal[] = $s;
  }
  if (!$soal) {
    echo json_encode(['ok' => false, 'pesan' => 'belum ada soal untuk ulangan ini']);
    exit;
  }
  $ids = [];
  foreach ($soal as $s) { $ids[] = (int) $s['soalid']; }
  $jawaban = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $ids) . ')&select=jawabanid,soalid,pilihan,isi_jawaban,benar&order=pilihan') ?? [];
  echo json_encode(['ok' => true, 'soal' => $soal, 'jawaban' => $jawaban]);
  exit;
}

if ($aksi === 'simpan') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $userid = (int) $_SESSION['userid'];
  $nilai = (int) ($masuk['nilai'] ?? 0);
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  if ($nilai < 0 || $nilai > 100) {
    echo json_encode(['ok' => false, 'pesan' => 'nilai salah']);
    exit;
  }
  $lama = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&select=pengerjaanid');
  if ($lama) {
    $ok = sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $lama[0]['pengerjaanid'], ['nilai' => $nilai, 'status' => 'selesai']);
    if (!$ok) {
      echo json_encode(['ok' => false, 'pesan' => 'gagal ubah nilai']);
      exit;
    }
  } else {
    $baru = sb_tambah('pengerjaan', ['userid' => $userid, 'ulanganid' => $ulanganid, 'nilai' => $nilai, 'status' => 'selesai']);
    if ($baru === null) {
      echo json_encode(['ok' => false, 'pesan' => 'gagal simpan nilai']);
      exit;
    }
  }
  echo json_encode(['ok' => true]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
