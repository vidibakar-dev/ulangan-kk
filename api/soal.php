<?php
// api untuk halaman soal (tambah/edit). dipanggil js pakai fetch.
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

function gagal($pesan) {
  echo json_encode(['ok' => false, 'pesan' => $pesan]);
  exit;
}

if (empty($_SESSION['userid'])) {
  gagal('belum login');
}

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'ambil') {
  $soalid = (int) ($_REQUEST['soalid'] ?? 0);
  if (!$soalid) gagal('soalid kosong');
  $r = sb_ambil('soal', 'soalid=eq.' . $soalid . '&select=soalid,ulanganid,pertanyaan,tipe_soal,nomor_soal');
  if (!$r) gagal('soal tidak ketemu');
  $jawaban = sb_ambil('jawaban', 'soalid=eq.' . $soalid . '&select=jawabanid,soalid,pilihan,isi_jawaban,benar&order=pilihan') ?? [];
  echo json_encode(['ok' => true, 'soal' => $r[0], 'jawaban' => $jawaban]);
  exit;
}

if ($aksi === 'simpan') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $soalid = (int) ($masuk['soalid'] ?? 0);
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $tipe = $masuk['tipe_soal'] ?? '';
  $tanya = trim($masuk['pertanyaan'] ?? '');
  if (!$soalid && !$ulanganid) gagal('ulanganid kosong');
  if ($tanya === '') gagal('pertanyaan kosong');
  if ($tipe !== 'pilihan ganda' && $tipe !== 'essay') gagal('tipe salah');

  $masuk_jawaban = [];
  if ($tipe === 'pilihan ganda') {
    foreach ($masuk['jawaban'] ?? [] as $j) {
      if (trim($j['isi_jawaban'] ?? '') === '') gagal('ada pilihan kosong');
      $masuk_jawaban[] = [
        'pilihan' => $j['pilihan'],
        'isi_jawaban' => $j['isi_jawaban'],
        'benar' => !empty($j['benar']),
      ];
    }
    if (!$masuk_jawaban) gagal('jawaban kosong');
  }

  if ($soalid) {
    if (!sb_ubah('soal', 'soalid=eq.' . $soalid, ['pertanyaan' => $tanya])) gagal('gagal ubah soal');
    if ($tipe === 'pilihan ganda') {
      sb_hapus('jawaban', 'soalid=eq.' . $soalid);
      foreach ($masuk_jawaban as &$mj) { $mj['soalid'] = $soalid; }
      unset($mj);
      if (sb_tambah('jawaban', $masuk_jawaban) === null) gagal('gagal simpan jawaban');
    }
    echo json_encode(['ok' => true, 'soalid' => $soalid]);
    exit;
  }

  $max = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=nomor_soal&order=nomor_soal.desc&limit=1');
  $nomor = ($max ? (int) $max[0]['nomor_soal'] : 0) + 1;
  $baru = sb_tambah('soal', [
    'ulanganid' => $ulanganid,
    'pertanyaan' => $tanya,
    'tipe_soal' => $tipe,
    'nomor_soal' => $nomor,
  ]);
  if (!$baru) gagal('gagal simpan soal');
  $sid = (int) $baru[0]['soalid'];
  if ($tipe === 'pilihan ganda') {
    foreach ($masuk_jawaban as &$mj) { $mj['soalid'] = $sid; }
    unset($mj);
    if (sb_tambah('jawaban', $masuk_jawaban) === null) gagal('gagal simpan jawaban');
  }
  echo json_encode(['ok' => true, 'soalid' => $sid]);
  exit;
}

gagal('aksi tidak dikenal');
