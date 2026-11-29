<?php
// api untuk halaman kelola soal. dipanggil js pakai fetch.
// butuh login dulu (session dari aksi_login.php).
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';
$ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
$soalid = (int) ($_REQUEST['soalid'] ?? 0);

if ($aksi === 'info') {
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  $r = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=ulanganid,nama_ujian,durasi,deskripsi,mapel(nama_mapel)');
  if (!$r) {
    echo json_encode(['ok' => false, 'pesan' => 'ulangan tidak ketemu']);
    exit;
  }
  $u = $r[0];
  echo json_encode(['ok' => true, 'data' => [
    'ulanganid' => $u['ulanganid'],
    'nama_ujian' => $u['nama_ujian'],
    'durasi' => $u['durasi'],
    'deskripsi' => $u['deskripsi'],
    'nama_mapel' => $u['mapel']['nama_mapel'] ?? '-',
  ]]);
  exit;
}

if ($aksi === 'daftar') {
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  $soal = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=soalid,ulanganid,pertanyaan,tipe_soal,nomor_soal,gambar&order=nomor_soal') ?? [];
  $jawaban = [];
  $ids = [];
  foreach ($soal as $s) { $ids[] = (int) $s['soalid']; }
  if ($ids) {
    $jawaban = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $ids) . ')&select=jawabanid,soalid,pilihan,isi_jawaban,benar&order=pilihan') ?? [];
  }
  echo json_encode(['ok' => true, 'soal' => $soal, 'jawaban' => $jawaban]);
  exit;
}

if ($aksi === 'hapus') {
  if (!$soalid) {
    echo json_encode(['ok' => false, 'pesan' => 'soalid kosong']);
    exit;
  }
  $ada = sb_ambil('soal', 'soalid=eq.' . $soalid . '&select=gambar');
  sb_hapus('jawaban', 'soalid=eq.' . $soalid);
  if (!sb_hapus('soal', 'soalid=eq.' . $soalid)) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal hapus soal']);
    exit;
  }
  // bersihkan foto soal dari penyimpanan (best effort).
  $g = $ada[0]['gambar'] ?? '';
  if ($g && preg_match('#^api/gambar\.php\?f=(soal-foto/soal/[A-Za-z0-9._-]+\.(?:jpg|png|webp|gif))$#', $g, $m)) {
    sb_storage('DELETE', '/object/' . $m[1]);
  }
  echo json_encode(['ok' => true]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
