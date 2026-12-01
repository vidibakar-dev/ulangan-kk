<?php
// api untuk halaman jadwal. dipanggil js pakai fetch.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../waktu.php';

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
  $r = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=*,mapel(nama_mapel)');
  if (!$r) {
    echo json_encode(['ok' => false, 'pesan' => 'ulangan tidak ketemu']);
    exit;
  }
  $u = $r[0];
  echo json_encode(['ok' => true, 'data' => [
    'ulanganid' => $u['ulanganid'],
    'nama_ujian' => $u['nama_ujian'],
    'tanggal_dimulai' => waktu_utc_ke_lokal($u['tanggal_dimulai'], 'Y-m-d\TH:i:s'),
    'tanggal_selesai' => waktu_utc_ke_lokal($u['tanggal_selesai'], 'Y-m-d\TH:i:s'),
    'durasi' => $u['durasi'],
    'status' => $u['status'],
    'maks_pelanggaran' => isset($u['maks_pelanggaran']) ? (int) $u['maks_pelanggaran'] : 5,
    'game_aktif' => !empty($u['game_aktif']),
    'buka_pembahasan' => !empty($u['buka_pembahasan']),
    'acak_soal' => !empty($u['acak_soal']),
    'acak_opsi' => !empty($u['acak_opsi']),
    'kode_ruang' => $u['kode_ruang'] ?? null,
    'kkm' => isset($u['kkm']) ? (int) $u['kkm'] : 75,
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
  // Jam dari form = waktu lokal (WIB). Simpan sebagai UTC, kalau tidak
  // jadwal bergeser 7 jam dan penjaga waktu di api/kode.php salah menolak.
  $mulaiUtc = waktu_lokal_ke_utc($mulai);
  $selesaiUtc = waktu_lokal_ke_utc($selesai);
  if ($mulaiUtc === null || $selesaiUtc === null) {
    echo json_encode(['ok' => false, 'pesan' => 'tanggal/jam tidak valid']);
    exit;
  }
  if (waktu_epoch($selesaiUtc) <= waktu_epoch($mulaiUtc)) {
    echo json_encode(['ok' => false, 'pesan' => 'waktu selesai harus setelah mulai']);
    exit;
  }
  $data = [
    'tanggal_dimulai' => $mulaiUtc,
    'tanggal_selesai' => $selesaiUtc,
    'durasi' => $durasi,
    'status' => $status,
  ];
  $opsional = [];
  if (isset($masuk['maks_pelanggaran']) && $masuk['maks_pelanggaran'] !== '') {
    $maks = (int) $masuk['maks_pelanggaran'];
    if ($maks < 1 || $maks > 100) {
      echo json_encode(['ok' => false, 'pesan' => 'batas pelanggaran harus 1-100']);
      exit;
    }
    $opsional['maks_pelanggaran'] = $maks;
  }
  if (array_key_exists('game_aktif', $masuk)) {
    $opsional['game_aktif'] = !empty($masuk['game_aktif']);
  }
  if (array_key_exists('buka_pembahasan', $masuk)) {
    $opsional['buka_pembahasan'] = !empty($masuk['buka_pembahasan']);
  }
  if (array_key_exists('acak_soal', $masuk)) {
    $opsional['acak_soal'] = !empty($masuk['acak_soal']);
  }
  if (array_key_exists('acak_opsi', $masuk)) {
    $opsional['acak_opsi'] = !empty($masuk['acak_opsi']);
  }
  // null = jangan sentuh (mis. klien tidak mengirim field ini); "" = kosongkan.
  if (array_key_exists('kode_ruang', $masuk) && $masuk['kode_ruang'] !== null) {
    $nilaiKode = trim((string) ($masuk['kode_ruang'] ?? ''));
    if ($nilaiKode !== '' && !preg_match('/^\d{4,8}$/', $nilaiKode)) {
      echo json_encode(['ok' => false, 'pesan' => 'Kode ruang harus 4-8 digit angka atau kosong.']);
      exit;
    }
    $opsional['kode_ruang'] = $nilaiKode === '' ? null : $nilaiKode;
  }
  if (array_key_exists('kkm', $masuk)) {
    $kkm = (int) $masuk['kkm'];
    if ($kkm < 0 || $kkm > 100) {
      echo json_encode(['ok' => false, 'pesan' => 'KKM harus 0-100.']);
      exit;
    }
    $opsional['kkm'] = $kkm;
  }
  if (!sb_ubah('ulangan', 'ulanganid=eq.' . $ulanganid, $data + $opsional)) {
    // kolom opsional mungkin belum dibuat (migrasi belum jalan) — coba simpan inti saja.
    if (!sb_ubah('ulangan', 'ulanganid=eq.' . $ulanganid, $data)) {
      echo json_encode(['ok' => false, 'pesan' => 'gagal simpan jadwal']);
      exit;
    }
  }
  echo json_encode(['ok' => true]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
