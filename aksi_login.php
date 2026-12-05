<?php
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
$next = trim((string) ($_POST['next'] ?? ''));
if (!preg_match('#^ruang_siswa\.php\?ulanganid=\d{1,10}&kode=\d{4,8}$#', $next)) $next = '';
$ekorNext = $next !== '' ? '&next=' . rawurlencode($next) : '';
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
$dirData = __DIR__ . '/data';
if (!is_dir($dirData)) @mkdir($dirData, 0775, true);
$berkasCoba = $dirData . '/coba_login.json';
$catatan = json_decode(@file_get_contents($berkasCoba) ?: '[]', true);
if (!is_array($catatan)) $catatan = [];
$kunciCoba = $peran . '|' . $nama . '|' . $kelas;
$sekarang = time();
$rentang = 900;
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
unset($catatan[$kunciCoba]);
@file_put_contents($berkasCoba, json_encode($catatan), LOCK_EX);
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
