<?php
// api pengumuman — guru membuat/menghapus, siswa & guru membaca.
// butuh tabel `pengumuman` (lihat migrations/tambah-pengumuman.sql).
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$peran  = $_SESSION['peran'] ?? '';
$userid = (int) $_SESSION['userid'];
$aksi   = $_REQUEST['aksi'] ?? '';

// ---------------------------------------------
// daftar pengumuman.
// guru: semua. siswa: hanya untuk kelasnya + yang untuk semua kelas.
// ---------------------------------------------
if ($aksi === 'daftar') {
  $r = sb_ambil('pengumuman', 'select=pengumumanid,guruid,judul,isi,kelas_target,dibuat&order=dibuat.desc&limit=30');
  if (!is_array($r)) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal mengambil pengumuman']);
    exit;
  }
  if ($peran !== 'guru') {
    $kelas = trim((string) ($_SESSION['kelas'] ?? ''));
    $r = array_values(array_filter($r, function ($p) use ($kelas) {
      $target = trim((string) ($p['kelas_target'] ?? ''));
      return $target === '' || strcasecmp($target, $kelas) === 0;
    }));
  }
  echo json_encode(['ok' => true, 'data' => $r]);
  exit;
}

// selain baca: hanya guru
if ($peran !== 'guru') {
  echo json_encode(['ok' => false, 'pesan' => 'hanya guru yang bisa melakukan ini']);
  exit;
}

// ---------------------------------------------
// buat pengumuman. isi: { judul, isi, kelas }  (kelas kosong = semua)
// ---------------------------------------------
if ($aksi === 'buat') {
  $masuk = json_decode(file_get_contents('php://input'), true);
  if (!is_array($masuk)) {
    echo json_encode(['ok' => false, 'pesan' => 'data tidak sah']);
    exit;
  }
  $judul = trim((string) ($masuk['judul'] ?? ''));
  $isi   = trim((string) ($masuk['isi'] ?? ''));
  $kelas = trim((string) ($masuk['kelas'] ?? ''));

  if ($judul === '' || $isi === '') {
    echo json_encode(['ok' => false, 'pesan' => 'judul dan isi wajib diisi']);
    exit;
  }
  if (mb_strlen($judul) > 120) {
    echo json_encode(['ok' => false, 'pesan' => 'judul maksimal 120 karakter']);
    exit;
  }
  if (mb_strlen($isi) > 2000) {
    echo json_encode(['ok' => false, 'pesan' => 'isi maksimal 2000 karakter']);
    exit;
  }
  if (mb_strlen($kelas) > 40) {
    echo json_encode(['ok' => false, 'pesan' => 'nama kelas terlalu panjang']);
    exit;
  }

  $baru = sb_tambah('pengumuman', [
    'guruid'      => $userid,
    'judul'       => $judul,
    'isi'         => $isi,
    'kelas_target' => $kelas !== '' ? $kelas : null,
  ]);
  if (!is_array($baru)) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal menyimpan. pastikan migrasi tambah-pengumuman.sql sudah dijalankan.']);
    exit;
  }
  echo json_encode(['ok' => true, 'pesan' => 'pengumuman terpasang', 'data' => $baru[0] ?? null]);
  exit;
}

// ---------------------------------------------
// hapus pengumuman. isi: { id }
// guru hanya boleh hapus miliknya sendiri.
// ---------------------------------------------
if ($aksi === 'hapus') {
  $masuk = json_decode(file_get_contents('php://input'), true);
  $id = (int) ($masuk['id'] ?? 0);
  if ($id <= 0) {
    echo json_encode(['ok' => false, 'pesan' => 'pengumuman tidak sah']);
    exit;
  }
  $ok = sb_hapus('pengumuman', 'pengumumanid=eq.' . $id . '&guruid=eq.' . $userid);
  echo json_encode(['ok' => (bool) $ok, 'pesan' => $ok ? 'pengumuman dihapus' : 'gagal menghapus']);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
