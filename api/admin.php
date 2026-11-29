<?php
// api kelola akun — dipanggil dari dasbor admin (admin.php).
// admin bisa membuat / mereset / menghapus akun GURU dan SISWA.
// Akses: hanya sesi dengan peran 'admin'.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid']) || ($_SESSION['peran'] ?? '') !== 'admin') {
  echo json_encode(['ok' => false, 'pesan' => 'hanya admin yang sudah masuk']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';

// hanya boleh mengurus akun guru & siswa dari sini (bukan sesama admin).
function peran_valid($p) {
  return in_array($p, ['guru', 'siswa'], true) ? $p : null;
}
function pass_bawaan($peran) {
  return $peran === 'guru' ? 'guru123' : 'siswa123';
}

// ---------------------------------------------
// daftar akun guru / siswa.  query: ?aksi=daftar&peran=guru|siswa
// ---------------------------------------------
if ($aksi === 'daftar') {
  $peran = peran_valid($_REQUEST['peran'] ?? 'guru');
  if (!$peran) {
    echo json_encode(['ok' => false, 'pesan' => 'peran tidak sah']);
    exit;
  }
  $urutan = $peran === 'siswa' ? 'kelas.asc,nama.asc' : 'nama.asc';
  $r = sb_ambil('users', 'peran=eq.' . $peran . '&select=userid,nama,kelas,peran&order=' . $urutan);
  if (!is_array($r)) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal mengambil daftar akun']);
    exit;
  }
  echo json_encode(['ok' => true, 'data' => $r]);
  exit;
}

// ---------------------------------------------
// buat akun. isi bisa:
//   { peran, nama, kelas, password }                 -> satu akun
//   { peran, daftar: [ {nama, kelas, password}, ... ] } -> banyak akun
// kelas hanya wajib untuk siswa. password kosong = guru123 / siswa123.
// ---------------------------------------------
if ($aksi === 'buat') {
  $masuk = json_decode(file_get_contents('php://input'), true);
  if (!is_array($masuk)) {
    echo json_encode(['ok' => false, 'pesan' => 'data tidak sah']);
    exit;
  }

  $peran = peran_valid($masuk['peran'] ?? '');
  if (!$peran) {
    echo json_encode(['ok' => false, 'pesan' => 'peran tidak sah']);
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
    if ($pass === '') $pass = pass_bawaan($peran);
    $no = isset($masuk['nama']) ? 0 : $i + 1;

    if ($nama === '' || ($peran === 'siswa' && $kelas === '')) {
      $hasil[] = ['baris' => $no, 'ok' => false,
        'pesan' => $peran === 'siswa' ? 'nama dan kelas wajib diisi' : 'nama wajib diisi'];
      continue;
    }
    if (mb_strlen($nama) > 60 || mb_strlen($kelas) > 40 || mb_strlen($pass) > 60) {
      $hasil[] = ['baris' => $no, 'ok' => false, 'pesan' => 'nama/kelas/password terlalu panjang'];
      continue;
    }

    // cegah akun ganda: nama sama untuk guru, nama + kelas sama untuk siswa.
    $queryDupe = 'peran=eq.' . $peran . '&nama=ilike.' . rawurlencode($nama) . '&select=userid&limit=1';
    if ($peran === 'siswa') $queryDupe = 'peran=eq.siswa&nama=ilike.' . rawurlencode($nama) . '&kelas=ilike.' . rawurlencode($kelas) . '&select=userid&limit=1';
    $ada = sb_ambil('users', $queryDupe);
    if (is_array($ada) && $ada) {
      $label = $peran === 'siswa' ? "$nama ($kelas)" : $nama;
      $hasil[] = ['baris' => $no, 'ok' => false, 'pesan' => "akun \"$label\" sudah ada"];
      continue;
    }

    // password di-hash di sisi database lewat RPC (bcrypt).
    $baru = $peran === 'guru'
      ? sb_rpc_semua('buat_guru', ['p_nama' => $nama, 'p_password' => $pass])
      : sb_rpc_semua('buat_siswa', ['p_nama' => $nama, 'p_kelas' => $kelas, 'p_password' => $pass]);

    if (!is_array($baru) || !$baru) {
      $hasil[] = ['baris' => $no, 'ok' => false, 'pesan' => "gagal menyimpan \"$nama\""];
      continue;
    }

    $sukses++;
    $label = $peran === 'siswa' ? "$nama ($kelas)" : $nama;
    $hasil[] = ['baris' => $no, 'ok' => true, 'pesan' => $label, 'password' => $pass];
  }

  echo json_encode(['ok' => $sukses > 0, 'sukses' => $sukses, 'hasil' => $hasil]);
  exit;
}

// ---------------------------------------------
// reset password satu akun. isi: { userid, password }
// password kosong = guru123 / siswa123. di-hash di database (RPC ubah_password).
// ---------------------------------------------
if ($aksi === 'reset') {
  $masuk = json_decode(file_get_contents('php://input'), true);
  if (!is_array($masuk)) {
    echo json_encode(['ok' => false, 'pesan' => 'data tidak sah']);
    exit;
  }

  $userid = (int) ($masuk['userid'] ?? 0);
  $pass   = trim((string) ($masuk['password'] ?? ''));

  if ($userid <= 0) {
    echo json_encode(['ok' => false, 'pesan' => 'akun tidak sah']);
    exit;
  }

  // pastikan targetnya guru atau siswa.
  $target = sb_ambil('users', 'userid=eq.' . $userid . '&peran=in.(guru,siswa)&select=userid,nama,peran&limit=1');
  if (!is_array($target) || !$target) {
    echo json_encode(['ok' => false, 'pesan' => 'akun tidak ditemukan']);
    exit;
  }
  if ($pass === '') $pass = pass_bawaan($target[0]['peran']);
  if (mb_strlen($pass) < 4 || mb_strlen($pass) > 60) {
    echo json_encode(['ok' => false, 'pesan' => 'password harus 4-60 karakter']);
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

// ---------------------------------------------
// hapus akun guru / siswa. isi: { userid }
// ---------------------------------------------
if ($aksi === 'hapus') {
  $masuk = json_decode(file_get_contents('php://input'), true);
  if (!is_array($masuk)) {
    echo json_encode(['ok' => false, 'pesan' => 'data tidak sah']);
    exit;
  }
  $userid = (int) ($masuk['userid'] ?? 0);
  if ($userid <= 0) {
    echo json_encode(['ok' => false, 'pesan' => 'akun tidak sah']);
    exit;
  }

  $target = sb_ambil('users', 'userid=eq.' . $userid . '&peran=in.(guru,siswa)&select=userid,nama&limit=1');
  if (!is_array($target) || !$target) {
    echo json_encode(['ok' => false, 'pesan' => 'akun tidak ditemukan']);
    exit;
  }

  if (!sb_hapus('users', 'userid=eq.' . $userid . '&peran=in.(guru,siswa)')) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal menghapus akun']);
    exit;
  }

  echo json_encode(['ok' => true, 'pesan' => 'akun "' . $target[0]['nama'] . '" dihapus']);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
