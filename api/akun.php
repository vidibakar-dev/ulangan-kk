<?php
// api kelola akun siswa — dipanggil dari dasbor guru (guru.php).
// guru bisa membuat akun login siswa tanpa lewat database manual.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid']) || ($_SESSION['peran'] ?? '') !== 'guru') {
  echo json_encode(['ok' => false, 'pesan' => 'hanya guru yang sudah masuk']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';

// ---------------------------------------------
// daftar semua akun siswa
// ---------------------------------------------
if ($aksi === 'daftar') {
  $r = sb_ambil('users', 'peran=eq.siswa&select=userid,nama,kelas&order=kelas.asc,nama.asc');
  if (!is_array($r)) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal mengambil daftar akun']);
    exit;
  }
  echo json_encode(['ok' => true, 'data' => $r]);
  exit;
}

// ---------------------------------------------
// buat akun. isi bisa:
//   { nama, kelas, password }            -> satu akun
//   { daftar: [ {nama, kelas, password}, ... ] } -> banyak akun
// password kosong = "siswa123".
// ---------------------------------------------
if ($aksi === 'buat') {
  $masuk = json_decode(file_get_contents('php://input'), true);
  if (!is_array($masuk)) {
    echo json_encode(['ok' => false, 'pesan' => 'data tidak sah']);
    exit;
  }

  $daftar = isset($masuk['nama'])
    ? [0 => ['nama' => $masuk['nama'], 'kelas' => $masuk['kelas'] ?? '', 'password' => $masuk['password'] ?? '']]
    : ($masuk['daftar'] ?? []);

  if (!$daftar) {
    echo json_encode(['ok' => false, 'pesan' => 'tidak ada data akun']);
    exit;
  }
  if (count($daftar) > 50) {
    echo json_encode(['ok' => false, 'pesan' => 'maksimal 50 akun sekali kirim']);
    exit;
  }

  $hasil = [];
  $sukses = 0;

  foreach ($daftar as $i => $a) {
    if (!is_array($a)) continue;
    $nama  = trim((string) ($a['nama'] ?? ''));
    $kelas = trim((string) ($a['kelas'] ?? ''));
    $pass  = trim((string) ($a['password'] ?? ''));
    if ($pass === '') $pass = 'siswa123';
    $no = isset($masuk['nama']) ? 0 : $i + 1;

    if ($nama === '' || $kelas === '') {
      $hasil[] = ['baris' => $no, 'ok' => false, 'pesan' => 'nama dan kelas wajib diisi'];
      continue;
    }
    if (mb_strlen($nama) > 60 || mb_strlen($kelas) > 40 || mb_strlen($pass) > 60) {
      $hasil[] = ['baris' => $no, 'ok' => false, 'pesan' => 'nama/kelas/password terlalu panjang'];
      continue;
    }

    // cegah akun ganda (nama + kelas sama, tidak peduli huruf besar/kecil)
    $ada = sb_ambil(
      'users',
      'peran=eq.siswa&nama=ilike.' . rawurlencode($nama) .
      '&kelas=ilike.' . rawurlencode($kelas) . '&select=userid&limit=1'
    );
    if (is_array($ada) && $ada) {
      $hasil[] = ['baris' => $no, 'ok' => false, 'pesan' => "akun \"$nama ($kelas)\" sudah ada"];
      continue;
    }

    // password di-hash di sisi database lewat RPC buat_siswa (bcrypt)
    $baru = sb_rpc_semua('buat_siswa', [
      'p_nama'     => $nama,
      'p_kelas'    => $kelas,
      'p_password' => $pass,
    ]);

    if (!is_array($baru) || !$baru) {
      $hasil[] = ['baris' => $no, 'ok' => false, 'pesan' => "gagal menyimpan \"$nama\""];
      continue;
    }

    $sukses++;
    $hasil[] = ['baris' => $no, 'ok' => true, 'pesan' => "$nama ($kelas)", 'password' => $pass];
  }

  echo json_encode(['ok' => $sukses > 0, 'sukses' => $sukses, 'hasil' => $hasil]);
  exit;
}

// ---------------------------------------------
// reset password satu siswa. isi: { userid, password }
// password kosong = "siswa123". di-hash di database (RPC ubah_password).
// ---------------------------------------------
if ($aksi === 'reset') {
  $masuk = json_decode(file_get_contents('php://input'), true);
  if (!is_array($masuk)) {
    echo json_encode(['ok' => false, 'pesan' => 'data tidak sah']);
    exit;
  }

  $userid = (int) ($masuk['userid'] ?? 0);
  $pass   = trim((string) ($masuk['password'] ?? ''));
  if ($pass === '') $pass = 'siswa123';

  if ($userid <= 0) {
    echo json_encode(['ok' => false, 'pesan' => 'akun tidak sah']);
    exit;
  }
  if (mb_strlen($pass) < 4 || mb_strlen($pass) > 60) {
    echo json_encode(['ok' => false, 'pesan' => 'password harus 4-60 karakter']);
    exit;
  }

  // pastikan targetnya memang siswa
  $target = sb_ambil('users', 'userid=eq.' . $userid . '&peran=eq.siswa&select=userid,nama&limit=1');
  if (!is_array($target) || !$target) {
    echo json_encode(['ok' => false, 'pesan' => 'akun siswa tidak ditemukan']);
    exit;
  }

  $ok = sb_rpc('ubah_password', ['p_userid' => $userid, 'p_password' => $pass]);
  if (empty($ok['hasil'])) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal mereset password, coba lagi']);
    exit;
  }

  echo json_encode(['ok' => true, 'pesan' => 'password "' . $target[0]['nama'] . '" sudah direset', 'password' => $pass]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
