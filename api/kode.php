<?php
// api/kode.php: cek PIN ruang kelas (dipakai form siswa "Masuk dengan Kode").
// PIN berlaku = sesi ruang_sesi terbuka/berjalan. Kehadiran dicatat ke ruang_peserta
// (lobby). Balas status sesi agar halaman tunggu tahu menunggu atau langsung masuk.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'siswa') {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$masuk = json_decode(file_get_contents('php://input'), true) ?: [];
$aksi = $_REQUEST['aksi'] ?? ($masuk['aksi'] ?? '');
if ($aksi !== 'cek') {
  echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
  exit;
}

$kode = trim((string) ($masuk['kode'] ?? $_REQUEST['kode'] ?? ''));
if ($kode === '' || !preg_match('/^\d{4,8}$/', $kode)) {
  echo json_encode(['ok' => false, 'pesan' => 'Kode ruang 4-8 digit angka.']);
  exit;
}

// cari sesi ruang hidup dengan PIN ini.
$baris = sb_ambil('ruang_sesi', 'kode=eq.' . urlencode($kode) . '&status=in.(terbuka,berjalan)&select=sesiid,ulanganid,status,dimulai_pada,dibuka_pada');
if (!is_array($baris) || !$baris) {
  echo json_encode(['ok' => false, 'status' => 'tidak_dikenal', 'pesan' => 'PIN salah atau sudah tidak berlaku. Tanya PIN baru ke gurumu.']);
  exit;
}
$s = $baris[0];
$sesiid = (int) $s['sesiid'];
$ulanganid = (int) $s['ulanganid'];
$statusRuang = $s['status'] ?? '';

// auto-tutup lazy: ruang terbuka >30 menit tanpa Mulai.
if ($statusRuang === 'terbuka') {
  $buka = strtotime((string) ($s['dibuka_pada'] ?? ''));
  if ($buka && (time() - $buka) > 1800) {
    sb_ubah('ruang_sesi', 'sesiid=eq.' . $sesiid, ['status' => 'ditutup', 'diakhiri_pada' => gmdate('c')]);
    echo json_encode(['ok' => false, 'status' => 'ditutup', 'pesan' => 'Ruangan ditutup otomatis karena terlalu lama dibuka.']);
    exit;
  }
}

$u = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=ulanganid,nama_ujian,durasi,status,tanggal_dimulai,tanggal_selesai');
if (!is_array($u) || !$u) {
  echo json_encode(['ok' => false, 'status' => 'tidak_dikenal', 'pesan' => 'Ujian tidak ditemukan.']);
  exit;
}
$u = $u[0];
if (($u['status'] ?? '') !== 'aktif') {
  echo json_encode(['ok' => false, 'pesan' => 'Ujian ini sedang tidak aktif.']);
  exit;
}

$sekarang = time();
$mulai = strtotime($u['tanggal_dimulai'] ?? '');
$selesai = strtotime($u['tanggal_selesai'] ?? '');
if ($mulai && $sekarang < $mulai) {
  echo json_encode(['ok' => false, 'pesan' => 'Ujian belum dibuka. Tunggu gurumu memulai.']);
  exit;
}
if ($selesai && $sekarang > $selesai) {
  echo json_encode(['ok' => false, 'pesan' => 'Waktu ujian ini sudah lewat.']);
  exit;
}

$userid = (int) $_SESSION['userid'];
$sudah = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&status=eq.selesai&select=pengerjaanid');

// catat kehadiran ke lobby (best-effort; unik per sesi+user).
if ($statusRuang !== 'diganti') {
  $adaPeserta = sb_ambil('ruang_peserta', 'sesiid=eq.' . $sesiid . '&userid=eq.' . $userid . '&select=pesertaid');
  if (!is_array($adaPeserta) || !$adaPeserta) {
    sb_tambah('ruang_peserta', ['sesiid' => $sesiid, 'userid' => $userid]);
  }
}

$durasi = (int) ($u['durasi'] ?? 0);
$sisaDetik = null;
if ($statusRuang === 'berjalan' && !empty($s['dimulai_pada'])) {
  $tMulai = strtotime((string) $s['dimulai_pada']);
  $sisaDetik = max(0, ($durasi * 60) - ($tMulai ? (time() - $tMulai) : 0));
}

echo json_encode([
  'ok' => true,
  'ulanganid' => $ulanganid,
  'nama_ujian' => $u['nama_ujian'] ?? '',
  'durasi' => $durasi,
  'sudah_selesai' => is_array($sudah) && (bool) $sudah,
  'ruang_status' => $statusRuang,
  'dimulai_pada' => $s['dimulai_pada'] ?? null,
  'sisa_detik' => $sisaDetik,
]);
