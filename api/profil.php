<?php
// api profil siswa: avatar maskot + statistik belajar.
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

$WARNA_OK = ['kuning' => 1, 'hijau' => 1, 'biru' => 1, 'pink' => 1, 'ungu' => 1];
$TOPI_OK = ['tanpa' => 1, 'pesta' => 1, 'tidur' => 1, 'bintang' => 1, 'kacamata' => 1, 'mahkota' => 1, 'headphone' => 1, 'sihir' => 1];
$TOPI_GRATIS = ['tanpa' => 1, 'pesta' => 1, 'tidur' => 1, 'bintang' => 1];
$HARGA = ['kacamata' => 50, 'mahkota' => 100, 'headphone' => 150, 'sihir' => 200];

function avatar_bawaan() {
  return ['warna' => 'kuning', 'topi' => 'pesta'];
}

function avatar_saya($userid) {
  global $WARNA_OK, $TOPI_OK;
  $r = sb_ambil('avatar_siswa', 'userid=eq.' . (int) $userid . '&select=warna,topi');
  if (!is_array($r) || !$r) return avatar_bawaan();
  $w = (string) ($r[0]['warna'] ?? '');
  $t = (string) ($r[0]['topi'] ?? '');
  return [
    'warna' => isset($WARNA_OK[$w]) ? $w : 'kuning',
    'topi' => isset($TOPI_OK[$t]) ? $t : 'pesta',
  ];
}

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'avatar') {
  echo json_encode(['ok' => true, 'avatar' => avatar_saya((int) $_SESSION['userid'])]);
  exit;
}

if ($aksi === 'simpan') {
  if (($_SESSION['peran'] ?? '') !== 'siswa') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk siswa']);
    exit;
  }
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $warna = (string) ($masuk['warna'] ?? '');
  $topi = (string) ($masuk['topi'] ?? '');
  if (!isset($WARNA_OK[$warna]) || !isset($TOPI_OK[$topi])) {
    echo json_encode(['ok' => false, 'pesan' => 'pilihan tidak dikenal']);
    exit;
  }
  $userid = (int) $_SESSION['userid'];
  $ada = sb_ambil('avatar_siswa', 'userid=eq.' . $userid . '&select=userid');
  if (!isset($TOPI_GRATIS[$topi])) {
    // aksesori premium harus sudah dibeli.
    $punya = sb_ambil('item_siswa', 'userid=eq.' . $userid . '&item=eq.' . urlencode($topi) . '&select=item');
    if (!is_array($punya) || !$punya) {
      echo json_encode(['ok' => false, 'pesan' => 'aksesori belum dibeli di toko']);
      exit;
    }
  }
  if (is_array($ada) && $ada) {
    $ok = sb_ubah('avatar_siswa', 'userid=eq.' . $userid, ['warna' => $warna, 'topi' => $topi]);
  } else {
    $ok = sb_tambah('avatar_siswa', ['userid' => $userid, 'warna' => $warna, 'topi' => $topi]);
    $ok = $ok !== null;
  }
  // tabel mungkin belum dimigrasi -> anggap tersimpan lokal saja.
  echo json_encode(['ok' => true, 'tersimpan' => (bool) $ok, 'avatar' => ['warna' => $warna, 'topi' => $topi]]);
  exit;
}

if ($aksi === 'info') {
  $userid = (int) $_SESSION['userid'];
  $kerja = sb_ambil('pengerjaan', 'userid=eq.' . $userid . '&select=nilai,status') ?? [];
  $nilai = [];
  $selesai = 0;
  foreach ($kerja as $k) {
    if (($k['status'] ?? '') === 'selesai') {
      $selesai++;
      if ($k['nilai'] !== null) $nilai[] = (int) $k['nilai'];
    }
  }
  $dompet = sb_ambil('koin_siswa', 'userid=eq.' . $userid . '&select=saldo');
  echo json_encode(['ok' => true, 'data' => [
    'userid' => $userid,
    'nama' => $_SESSION['nama'] ?? 'Siswa',
    'kelas' => $_SESSION['kelas'] ?? '-',
    'avatar' => avatar_saya($userid),
    'ikut' => $selesai,
    'rata2' => $nilai ? (int) round(array_sum($nilai) / count($nilai)) : null,
    'terbaik' => $nilai ? max($nilai) : null,
    'koin' => (is_array($dompet) && $dompet) ? (int) $dompet[0]['saldo'] : 0,
  ]]);
  exit;
}

if ($aksi === 'progres') {
  if (($_SESSION['peran'] ?? '') !== 'siswa') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk siswa']);
    exit;
  }
  $userid = (int) $_SESSION['userid'];
  $kerja = sb_ambil('pengerjaan', 'userid=eq.' . $userid . '&select=ulanganid,nilai,status') ?? [];
  $kerja = array_values(array_filter($kerja, fn($k) => ($k['status'] ?? '') === 'selesai' && $k['nilai'] !== null));
  $riwayat = [];
  if ($kerja) {
    $ids = array_values(array_unique(array_map(fn($k) => (int) $k['ulanganid'], $kerja)));
    $u = sb_ambil('ulangan', 'ulanganid=in.(' . implode(',', $ids) . ')&select=ulanganid,nama_ujian,tanggal_dimulai,mapel(nama_mapel)') ?? [];
    $peta = [];
    foreach ($u as $r) { $peta[(int) $r['ulanganid']] = $r; }
    foreach ($kerja as $k) {
      $uid = (int) $k['ulanganid'];
      if (!isset($peta[$uid])) continue;
      $riwayat[] = [
        'ulanganid' => $uid,
        'nama' => (string) $peta[$uid]['nama_ujian'],
        'mapel' => (string) ($peta[$uid]['mapel']['nama_mapel'] ?? ''),
        'nilai' => (int) $k['nilai'],
        'tanggal' => (string) waktu_utc_ke_lokal($peta[$uid]['tanggal_dimulai'], 'Y-m-d'),
      ];
    }
    usort($riwayat, fn($a, $b) => strcmp($a['tanggal'], $b['tanggal']));
  }
  echo json_encode(['ok' => true, 'riwayat' => $riwayat]);
  exit;
}

if ($aksi === 'toko') {
  global $HARGA;
  $userid = (int) $_SESSION['userid'];
  $punya = sb_ambil('item_siswa', 'userid=eq.' . $userid . '&select=item') ?? [];
  $milik = [];
  if (is_array($punya)) {
    foreach ($punya as $p) { $milik[(string) $p['item']] = true; }
  }
  $daftar = [];
  foreach ($HARGA as $item => $harga) {
    $daftar[] = ['item' => $item, 'harga' => $harga, 'milik' => isset($milik[$item])];
  }
  $dompet = sb_ambil('koin_siswa', 'userid=eq.' . $userid . '&select=saldo');
  echo json_encode(['ok' => true, 'koin' => (is_array($dompet) && $dompet) ? (int) $dompet[0]['saldo'] : 0, 'toko' => $daftar]);
  exit;
}

if ($aksi === 'beli') {
  if (($_SESSION['peran'] ?? '') !== 'siswa') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk siswa']);
    exit;
  }
  global $HARGA;
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $item = (string) ($masuk['item'] ?? '');
  if (!isset($HARGA[$item])) {
    echo json_encode(['ok' => false, 'pesan' => 'barang tidak dikenal']);
    exit;
  }
  $userid = (int) $_SESSION['userid'];
  $punya = sb_ambil('item_siswa', 'userid=eq.' . $userid . '&item=eq.' . urlencode($item) . '&select=item');
  if (is_array($punya) && $punya) {
    echo json_encode(['ok' => true, 'sudah' => true]);
    exit;
  }
  $dompet = sb_ambil('koin_siswa', 'userid=eq.' . $userid . '&select=saldo');
  $saldo = (is_array($dompet) && $dompet) ? (int) $dompet[0]['saldo'] : 0;
  if ($saldo < $HARGA[$item]) {
    echo json_encode(['ok' => false, 'pesan' => 'koin tidak cukup']);
    exit;
  }
  $tambah = sb_tambah('item_siswa', ['userid' => $userid, 'item' => $item]);
  if ($tambah === null) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal menyimpan barang']);
    exit;
  }
  sb_ubah('koin_siswa', 'userid=eq.' . $userid, ['saldo' => $saldo - $HARGA[$item]]);
  echo json_encode(['ok' => true, 'koin' => $saldo - $HARGA[$item]]);
  exit;
}

if ($aksi === 'ganti_password') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $lama = (string) ($masuk['lama'] ?? '');
  $baru = (string) ($masuk['baru'] ?? '');
  $userid = (int) ($_SESSION['userid'] ?? 0);
  if (!$userid) {
    echo json_encode(['ok' => false, 'pesan' => 'belum login']);
    exit;
  }
  if ($lama === '' || $baru === '') {
    echo json_encode(['ok' => false, 'pesan' => 'password lama dan baru wajib diisi']);
    exit;
  }
  if (strlen($baru) < 6) {
    echo json_encode(['ok' => false, 'pesan' => 'password baru minimal 6 karakter']);
    exit;
  }
  // verifikasi password lama lewat RPC (bcrypt di sisi database)
  $cocok = sb_rpc('cek_password', ['p_userid' => $userid, 'p_password' => $lama]);
  if (empty($cocok['hasil'])) {
    echo json_encode(['ok' => false, 'pesan' => 'password lama salah']);
    exit;
  }
  // simpan password baru (di-hash di database)
  $ok = sb_rpc('ubah_password', ['p_userid' => $userid, 'p_password' => $baru]);
  echo json_encode(['ok' => !empty($ok['hasil']), 'pesan' => !empty($ok['hasil']) ? 'password berhasil diganti' : 'gagal menyimpan ke server']);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
