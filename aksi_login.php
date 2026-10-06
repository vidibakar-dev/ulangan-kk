<?php
// contoh login php. buka file ini di browser, isi form, submit.
// kalau bukan post, tampilkan form dulu biar gampang dites.
session_start();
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

if ($nama === '' || $pass === '' || ($peran === 'siswa' && $kelas === '')) {
  header('Location: login-' . ($peran === 'guru' ? 'guru' : 'siswa') . '.php?salah=1');
  exit;
}

$akun = sb_rpc('login_user', [
  'p_peran' => $peran,
  'p_nama' => $nama,
  'p_kelas' => $peran === 'siswa' ? $kelas : null,
  'p_password' => $pass,
]);

if (!$akun) {
  header('Location: login-' . ($peran === 'guru' ? 'guru' : 'siswa') . '.php?salah=1');
  exit;
}

$_SESSION['userid'] = $akun['userid'];
$_SESSION['nama'] = $akun['nama'];
$_SESSION['kelas'] = $akun['kelas'];
$_SESSION['peran'] = $akun['peran'];

echo 'halo, ' . htmlspecialchars($akun['nama']) . ' (' . htmlspecialchars($akun['peran']) . '). login php berhasil.';
