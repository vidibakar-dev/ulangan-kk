<?php
// Peringkat poin live untuk mode game (Quizizz). Dipanggil game-mode.js (polling).
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = (string) ($_REQUEST['aksi'] ?? '');

// ==========================================
// LEADERBOARD ALL-TIME (total nilai sepanjang waktu)
// kumulatif dari pengerjaan berstatus selesai — bukan koin (bisa dibelanjakan).
// ==========================================
if ($aksi === 'total') {

  $pen = sb_ambil('pengerjaan', 'status=eq.selesai&select=userid,nilai');
  if (!is_array($pen)) $pen = [];

  $kumpul = [];
  foreach ($pen as $p) {
    $uidBaris = (int) ($p['userid'] ?? 0);
    if (!$uidBaris) continue;
    if (!isset($kumpul[$uidBaris])) {
      $kumpul[$uidBaris] = ['userid' => $uidBaris, 'total' => 0, 'jumlah' => 0];
    }
    $kumpul[$uidBaris]['total'] += max(0, min(100, (int) ($p['nilai'] ?? 0)));
    $kumpul[$uidBaris]['jumlah']++;
  }

  $siswaRows = sb_ambil('users', 'peran=eq.siswa&select=userid,nama,kelas');
  if (!is_array($siswaRows)) $siswaRows = [];
  $petaSiswa = [];
  foreach ($siswaRows as $u) {
    $petaSiswa[(int) $u['userid']] = [
      'nama' => (string) ($u['nama'] ?? 'Siswa'),
      'kelas' => (string) ($u['kelas'] ?? ''),
    ];
  }

  $daftar = [];
  foreach ($kumpul as $uidBaris => $k) {
    if (!isset($petaSiswa[$uidBaris])) continue; // hanya siswa terdaftar
    $daftar[] = [
      'userid' => $uidBaris,
      'nama' => $petaSiswa[$uidBaris]['nama'],
      'kelas' => $petaSiswa[$uidBaris]['kelas'],
      'total' => (int) $k['total'],
      'jumlah_ujian' => (int) $k['jumlah'],
      'rata' => $k['jumlah'] > 0 ? (int) round($k['total'] / $k['jumlah']) : 0,
    ];
  }

  usort($daftar, function ($a, $b) {
    if ($b['total'] !== $a['total']) return $b['total'] <=> $a['total'];
    return $b['jumlah_ujian'] <=> $a['jumlah_ujian'];
  });

  $userid = (int) $_SESSION['userid'];
  $atas = [];
  $saya = null;
  $nomor = 0;
  foreach ($daftar as $d) {
    $nomor++;
    $d['peringkat'] = $nomor;
    if ($d['userid'] === $userid) $saya = $d;
    if ($nomor <= 50) $atas[] = $d;
  }

  echo json_encode([
    'ok' => true,
    'jumlah' => count($daftar),
    'atas' => $atas,
    'saya' => $saya,
  ]);
  exit;
}

$ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
if (!$ulanganid) {
  echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
  exit;
}

// tabel poin_sementara belum dibuat kalau migrasi belum jalan -> daftar kosong.
$baris = sb_ambil('poin_sementara', 'ulanganid=eq.' . $ulanganid . '&select=userid,poin');
if (!is_array($baris)) {
  $baris = [];
}

usort($baris, function ($a, $b) {
  return ((int) $b['poin']) <=> ((int) $a['poin']);
});

// Nama diambil terpisah (tidak mengandalkan foreign key ke users).
$ids = [];
foreach ($baris as $b) { $ids[(int) $b['userid']] = true; }
$petaNama = [];
$petaAvatar = [];
if ($ids) {
  $pengguna = sb_ambil('users', 'userid=in.(' . implode(',', array_keys($ids)) . ')&select=userid,nama') ?? [];
  foreach ($pengguna as $u) { $petaNama[(int) $u['userid']] = (string) $u['nama']; }
  $av = sb_ambil('avatar_siswa', 'userid=in.(' . implode(',', array_keys($ids)) . ')&select=userid,warna,topi');
  if (is_array($av)) {
    $warnaOk = ['kuning' => 1, 'hijau' => 1, 'biru' => 1, 'pink' => 1, 'ungu' => 1];
    $topiOk = ['tanpa' => 1, 'pesta' => 1, 'tidur' => 1, 'bintang' => 1, 'kacamata' => 1, 'mahkota' => 1, 'headphone' => 1, 'sihir' => 1];
    foreach ($av as $a) {
      $w = (string) ($a['warna'] ?? '');
      $t = (string) ($a['topi'] ?? '');
      $petaAvatar[(int) $a['userid']] = [
        'warna' => isset($warnaOk[$w]) ? $w : 'kuning',
        'topi' => isset($topiOk[$t]) ? $t : 'pesta',
      ];
    }
  }
}

$userid = (int) $_SESSION['userid'];
$atas = [];
$nomor = 0;
$saya = null;
foreach ($baris as $b) {
  $nomor++;
  $uidBaris = (int) $b['userid'];
  $entry = [
    'userid' => $uidBaris,
    'nama' => $petaNama[$uidBaris] ?? 'Siswa',
    'poin' => (int) $b['poin'],
    'peringkat' => $nomor,
    'avatar' => $petaAvatar[$uidBaris] ?? ['warna' => 'kuning', 'topi' => 'pesta'],
  ];
  if ((int) $b['userid'] === $userid) {
    $saya = $entry;
  }
  if ($nomor <= 10) {
    $atas[] = $entry;
  }
}

echo json_encode([
  'ok' => true,
  'jumlah' => count($baris),
  'atas' => $atas,
  'saya' => $saya,
]);
