<?php
// contoh login php. buka file ini di browser, isi form, submit.
// kalau bukan post, tampilkan form dulu biar gampang dites.
require_once __DIR__ . '/sesi.php';
require __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo '<h2>coba login php</h2>
  <form method="post">
    peran: <select name="peran"><option value="siswa">siswa</option><option value="guru">guru</option></select><br><br>
    nama: <input name="nama"><br><br>
    kelas: <input name="kelas"> (kosongkan kalau guru)<br><br>
    password: <input type="password" name="password"><br><br>
    <button>masuk</button>
  </form>';
  exit;
}

$peran = $_POST['peran'] ?? '';
$nama = trim($_POST['nama'] ?? '');
$kelas = trim($_POST['kelas'] ?? '');
$pass = $_POST['password'] ?? '';

// Tujuan setelah login berhasil. Hanya pola link ruang yang diterima, bukan
// URL bebas (mencegah open redirect). Dipakai siswa yang membuka link ruang
// dalam keadaan belum masuk.
$next = trim((string) ($_POST['next'] ?? ''));
if (!preg_match('#^ruang_siswa\.php\?ulanganid=\d{1,10}&kode=\d{4,8}$#', $next)) $next = '';
$ekorNext = $next !== '' ? '&next=' . rawurlencode($next) : '';

// peran yang dikenal + halaman login pasangannya + halaman tujuan setelah masuk.
$petaPeran = [
  'siswa' => ['login' => 'login-siswa.php', 'masuk' => 'siswa.php'],
  'guru'  => ['login' => 'login-guru.php',  'masuk' => 'guru.php'],
  'admin' => ['login' => 'login-admin.php', 'masuk' => 'admin.php'],
];
if (!isset($petaPeran[$peran])) $peran = 'siswa';
$halLogin = $petaPeran[$peran]['login'];

if ($nama === '' || $pass === '' || ($peran === 'siswa' && $kelas === '')) {
  header('Location: ' . $halLogin . '?salah=1' . $ekorNext);
  exit;
}

// ---------------------------------------------
// rate limit: maksimal 5 percobaan gagal per akun dalam 15 menit.
// ---------------------------------------------
$dirData = __DIR__ . '/data';
if (!is_dir($dirData)) @mkdir($dirData, 0775, true);
$berkasCoba = $dirData . '/coba_login.json';
$catatan = json_decode(@file_get_contents($berkasCoba) ?: '[]', true);
if (!is_array($catatan)) $catatan = [];

$kunciCoba = $peran . '|' . $nama . '|' . $kelas;
$sekarang = time();
$rentang = 900; // 15 menit
$maksCoba = 5;

$catatan[$kunciCoba] = array_values(array_filter($catatan[$kunciCoba] ?? [], function ($t) use ($sekarang, $rentang) {
  return ((int) $t) > $sekarang - $rentang;
}));

if (count($catatan[$kunciCoba]) >= $maksCoba) {
  header('Location: ' . $halLogin . '?terkunci=1' . $ekorNext);
  exit;
}

$akun = sb_rpc('login_user', [
  'p_peran' => $peran,
  'p_nama' => $nama,
  'p_kelas' => $peran === 'siswa' ? $kelas : null,
  'p_password' => $pass,
]);

if (!$akun) {
  $catatan[$kunciCoba][] = $sekarang;
  @file_put_contents($berkasCoba, json_encode($catatan), LOCK_EX);
  header('Location: ' . $halLogin . '?salah=1' . $ekorNext);
  exit;
}

// login berhasil: hapus catatan gagal untuk akun ini.
unset($catatan[$kunciCoba]);
@file_put_contents($berkasCoba, json_encode($catatan), LOCK_EX);

// login berhasil: putar session id (tutup celah session fixation) lalu simpan
// identitas lewat sesi_masuk. Kalau ini diganti dengan penulisan $_SESSION
// langsung, session id yang dipegang sebelum login tetap sah = celah.
sesi_masuk([
  'userid' => $akun['userid'],
  'nama'   => $akun['nama'],
  'kelas'  => $akun['kelas'],
  'peran'  => $akun['peran'],
]);

$tujuan = $petaPeran[$akun['peran']]['masuk'] ?? 'siswa.php';
if ($akun['peran'] === 'siswa' && $next !== '') $tujuan = $next;
header('Location: ' . $tujuan);
exit;
