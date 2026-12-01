<?php
// api/ruang.php: ruang kelas ala Quizizz.
// guru: buka/status/mulai/ganti_pin/tutup. siswa: status_siswa (polling lobby).
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';
require __DIR__ . '/_koreksi.php';
require_once __DIR__ . '/../waktu.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$masuk = json_decode(file_get_contents('php://input'), true) ?: [];
if (!is_array($masuk)) $masuk = [];
$aksi = $masuk['aksi'] ?? ($_REQUEST['aksi'] ?? '');
$guru = (($_SESSION['peran'] ?? '') === 'guru');
$ulanganid = (int) ($masuk['ulanganid'] ?? $_REQUEST['ulanganid'] ?? 0);

function sesi_aktif($ulanganid) {
  $r = sb_ambil('ruang_sesi', 'ulanganid=eq.' . (int) $ulanganid . '&status=in.(terbuka,berjalan)&order=sesiid.desc&limit=1');
  return (is_array($r) && $r) ? $r[0] : null;
}

// sesi terakhir apa pun statusnya — dipakai lobby guru agar tetap menampilkan
// keadaan akhir (selesai/ditutup) setelah sesi berhenti.
function sesi_terakhir($ulanganid) {
  $r = sb_ambil('ruang_sesi', 'ulanganid=eq.' . (int) $ulanganid . '&order=sesiid.desc&limit=1');
  return (is_array($r) && $r) ? $r[0] : null;
}

function kode_baru() {
  for ($i = 0; $i < 25; $i++) {
    $k = (string) random_int(100000, 999999);
    $ada = sb_ambil('ruang_sesi', 'kode=eq.' . $k . '&status=in.(terbuka,berjalan)&select=sesiid');
    if (!is_array($ada) || !$ada) return $k;
  }
  return null;
}

// ruang terbuka ditinggal >30 menit tanpa Mulai -> tutup otomatis.
function auto_tutup($sesi) {
  if (!$sesi || ($sesi['status'] ?? '') !== 'terbuka') return $sesi;
  $buka = waktu_epoch($sesi['dibuka_pada'] ?? '');
  if ($buka && (time() - $buka) > 1800) {
    sb_ubah('ruang_sesi', 'sesiid=eq.' . (int) $sesi['sesiid'], ['status' => 'ditutup', 'diakhiri_pada' => gmdate('c')]);
    $sesi['status'] = 'ditutup';
  }
  return $sesi;
}

// semua pengerjaan pada ulangan ini sudah selesai (dan ada minimal satu) ->
// ruang berakhir sendiri. tidak bergantung daftar lobby supaya tetap jalan
// walau ada siswa yang masuk lewat link langsung.
function auto_end_semua_selesai($sesi) {
  if (!$sesi || ($sesi['status'] ?? '') !== 'berjalan') return $sesi;
  $berjalan = sb_ambil('pengerjaan', 'ulanganid=eq.' . (int) $sesi['ulanganid'] . '&status=eq.berlangsung&select=pengerjaanid');
  if (is_array($berjalan) && $berjalan) return $sesi;
  $selesai = sb_ambil('pengerjaan', 'ulanganid=eq.' . (int) $sesi['ulanganid'] . '&status=eq.selesai&select=pengerjaanid');
  if (!is_array($selesai) || !$selesai) return $sesi;
  sb_ubah('ruang_sesi', 'sesiid=eq.' . (int) $sesi['sesiid'], ['status' => 'selesai', 'diakhiri_pada' => gmdate('c')]);
  $sesi['status'] = 'selesai';
  return $sesi;
}

// ruang berjalan yang durasinya habis -> tutup otomatis. Dulu tidak ada
// pembersih untuk kasus ini: kalau guru langsung menutup tab setelah Mulai
// dan tidak ada peserta yang submit, ruang berstatus "berjalan" selamanya
// dan tombol Buka Ruang tidak pernah muncul lagi.
function auto_akhir_waktu($sesi) {
  if (!$sesi || ($sesi['status'] ?? '') !== 'berjalan') return $sesi;
  $mulai = waktu_epoch($sesi['dimulai_pada'] ?? '');
  if (!$mulai) return $sesi;
  $u = sb_ambil('ulangan', 'ulanganid=eq.' . (int) $sesi['ulanganid'] . '&select=durasi');
  $durasi = (is_array($u) && $u) ? max(1, (int) ($u[0]['durasi'] ?? 0)) : 0;
  if (!$durasi || (time() - $mulai) < $durasi * 60) return $sesi;
  // siswa yang masih 'berlangsung' dinilai dari jawaban yang sudah tersimpan,
  // sama seperti tombol Akhiri — supaya tidak ada baris menggantung.
  selesaikan_peserta_berjalan($sesi);
  sb_ubah('ruang_sesi', 'sesiid=eq.' . (int) $sesi['sesiid'], ['status' => 'selesai', 'diakhiri_pada' => gmdate('c')]);
  $sesi['status'] = 'selesai';
  return $sesi;
}

// daftar peserta + status pengerjaan masing-masing (untuk lobby guru).
function daftar_peserta($sesi) {
  $rows = sb_ambil('ruang_peserta', 'sesiid=eq.' . (int) $sesi['sesiid'] . '&order=joined_at.asc&select=userid,joined_at') ?? [];
  if (!$rows) return [];
  $ids = [];
  foreach ($rows as $r) $ids[] = (int) $r['userid'];
  $users = [];
  foreach (array_chunk($ids, 100) as $bagian) {
    $u = sb_ambil('users', 'userid=in.(' . implode(',', $bagian) . ')&select=userid,nama,kelas') ?? [];
    foreach ($u as $x) $users[(int) $x['userid']] = $x;
  }
  $statusPengerjaan = [];
  if (in_array($sesi['status'] ?? '', ['berjalan', 'selesai', 'ditutup'], true)) {
    $pg = sb_ambil('pengerjaan', 'ulanganid=eq.' . (int) $sesi['ulanganid'] . '&userid=in.(' . implode(',', $ids) . ')&select=userid,status') ?? [];
    foreach ($pg as $x) $statusPengerjaan[(int) $x['userid']] = $x['status'] ?? '';
  }
  $keluar = [];
  foreach ($rows as $r) {
    $uid = (int) $r['userid'];
    $keluar[] = [
      'userid' => $uid,
      'nama' => $users[$uid]['nama'] ?? ('Siswa #' . $uid),
      'kelas' => $users[$uid]['kelas'] ?? null,
      'joined_at' => $r['joined_at'] ?? null,
      'pengerjaan' => $statusPengerjaan[$uid] ?? null,
    ];
  }
  return $keluar;
}

// auto-submit semua pengerjaan 'berlangsung' pada ulangan sesi ini: nilai dari
// jawaban tersimpan (autosave), masuk rekap + koin, lalu ditutup server.
// berbasis pengerjaan ulangan ini (bukan cuma daftar lobby) supaya siswa yang
// masuk lewat link langsung juga ikut dinilai saat ruang diakhiri.
function selesaikan_peserta_berjalan($sesi) {
  $pg = sb_ambil('pengerjaan', 'ulanganid=eq.' . (int) $sesi['ulanganid'] . '&status=eq.berlangsung&select=pengerjaanid,userid') ?? [];
  if (!$pg) return 0;
  $game = sb_ambil('ulangan', 'ulanganid=eq.' . (int) $sesi['ulanganid'] . '&select=game_aktif');
  $gameAktif = is_array($game) && $game && !empty($game[0]['game_aktif']);
  $n = 0;
  foreach ($pg as $p) {
    $uid = (int) $p['userid'];
    $nilai = 0;
    if (!$gameAktif) {
      $hitung = hitung_dari_kunci((int) $sesi['ulanganid'], $uid);
      $nilai = $hitung['nilai'];
    }
    $ok = sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $p['pengerjaanid'], ['nilai' => $nilai, 'status' => 'selesai', 'waktu_selesai' => gmdate('c')]);
    if (!$ok) {
      $ok = sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $p['pengerjaanid'], ['nilai' => $nilai, 'status' => 'selesai']);
    }
    if ($ok) {
      $n++;
      beri_koin($uid, (int) $sesi['ulanganid'], $nilai);
    }
  }
  return $n;
}

if ($aksi === 'buka') {
  if (!$guru) { echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']); exit; }
  if (!$ulanganid) { echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']); exit; }
  $u = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=nama_ujian,durasi,status,kode_ruang,tanggal_dimulai,tanggal_selesai');
  if (!is_array($u) || !$u) { echo json_encode(['ok' => false, 'pesan' => 'ulangan tidak ketemu']); exit; }
  $u = $u[0];
  if (empty($u['kode_ruang'])) {
    echo json_encode(['ok' => false, 'pesan' => 'Hanya ujian dengan kode ruang yang bisa punya ruang kelas. Atur kode ruang dulu di menu Atur Jadwal.']);
    exit;
  }
  if (($u['status'] ?? '') !== 'aktif') { echo json_encode(['ok' => false, 'pesan' => 'Ujian ini sedang tidak aktif.']); exit; }
  // Jadwal hanya pembatas kasar. Toleransi 1 hari supaya kelas yang molor
  // masih bisa membuka ruang, tapi ujian lama tidak bisa dibuka sembarangan.
  $sekarang = time();
  $selesaiWindow = waktu_epoch($u['tanggal_selesai'] ?? '');
  if ($selesaiWindow && $sekarang > $selesaiWindow + 86400) {
    $jamSelesai = waktu_utc_ke_lokal($u['tanggal_selesai'], 'd/m/Y H:i');
    echo json_encode(['ok' => false, 'pesan' => 'Jadwal ujian ini sudah lewat (' . $jamSelesai . '). Perbarui dulu di menu Atur Jadwal, lalu buka ruang lagi.']);
    exit;
  }
  $lama = sesi_aktif($ulanganid);
  if ($lama) {
    sb_ubah('ruang_sesi', 'sesiid=eq.' . (int) $lama['sesiid'], ['status' => 'diganti', 'diakhiri_pada' => gmdate('c')]);
  }
  $kode = kode_baru();
  if ($kode === null) { echo json_encode(['ok' => false, 'pesan' => 'Gagal membuat kode ruang. Coba lagi.']); exit; }
  $baru = sb_tambah('ruang_sesi', ['ulanganid' => $ulanganid, 'kode' => $kode, 'status' => 'terbuka']);
  if ($baru === null) { echo json_encode(['ok' => false, 'pesan' => 'Gagal membuka ruang. Coba lagi.']); exit; }
  echo json_encode(['ok' => true, 'sesi' => [
    'sesiid' => (int) ($baru[0]['sesiid'] ?? 0),
    'ulanganid' => $ulanganid,
    'kode' => $kode,
    'status' => 'terbuka',
    'dibuka_pada' => $baru[0]['dibuka_pada'] ?? null,
    'dimulai_pada' => null,
    'diakhiri_pada' => null,
  ]]);
  exit;
}

if ($aksi === 'status') {
  if (!$guru) { echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']); exit; }
  if (!$ulanganid) { echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']); exit; }
  $u = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=nama_ujian,durasi,status,kode_ruang');
  if (!is_array($u) || !$u) { echo json_encode(['ok' => false, 'pesan' => 'ulangan tidak ketemu']); exit; }
  $sesi = sesi_terakhir($ulanganid);
  if ($sesi && ($sesi['status'] ?? '') === 'terbuka') {
    $sesi = auto_tutup($sesi);
  } elseif ($sesi && ($sesi['status'] ?? '') === 'berjalan') {
    $sesi = auto_end_semua_selesai($sesi);
    $sesi = auto_akhir_waktu($sesi);
  }
  $peserta = ($sesi && ($sesi['status'] ?? '') !== 'diganti') ? daftar_peserta($sesi) : [];
  $sisaDetik = null;
  if ($sesi && ($sesi['status'] ?? '') === 'berjalan' && !empty($sesi['dimulai_pada'])) {
    $mulai = waktu_epoch($sesi['dimulai_pada']);
    $sisaDetik = max(0, ((int) $u[0]['durasi'] * 60) - ($mulai ? (time() - $mulai) : 0));
  }
  echo json_encode(['ok' => true, 'ulangan' => [
    'nama_ujian' => $u[0]['nama_ujian'] ?? '',
    'durasi' => (int) ($u[0]['durasi'] ?? 0),
    'kode_ruang' => $u[0]['kode_ruang'] ?? null,
  ], 'sesi' => $sesi ? [
    'sesiid' => (int) $sesi['sesiid'],
    'kode' => $sesi['kode'] ?? '',
    'status' => $sesi['status'] ?? '',
    'dibuka_pada' => $sesi['dibuka_pada'] ?? null,
    'dimulai_pada' => $sesi['dimulai_pada'] ?? null,
    'diakhiri_pada' => $sesi['diakhiri_pada'] ?? null,
    'sisa_detik' => $sisaDetik,
  ] : null, 'peserta' => $peserta]);
  exit;
}

if ($aksi === 'mulai') {
  if (!$guru) { echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']); exit; }
  if (!$ulanganid) { echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']); exit; }
  $sesi = sesi_aktif($ulanganid);
  if (!$sesi || ($sesi['status'] ?? '') !== 'terbuka') {
    echo json_encode(['ok' => false, 'pesan' => 'Buka ruang dulu sebelum memulai.']);
    exit;
  }
  $u = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=tanggal_selesai');
  $selesaiWindow = (is_array($u) && $u) ? waktu_epoch($u[0]['tanggal_selesai'] ?? '') : 0;
  if ($selesaiWindow && time() > $selesaiWindow + 86400) {
    echo json_encode(['ok' => false, 'pesan' => 'Jadwal ujian ini sudah lewat. Perbarui dulu di menu Atur Jadwal, lalu buka ruang lagi.']);
    exit;
  }
  $ok = sb_ubah('ruang_sesi', 'sesiid=eq.' . (int) $sesi['sesiid'], ['status' => 'berjalan', 'dimulai_pada' => gmdate('c')]);
  if (!$ok) { echo json_encode(['ok' => false, 'pesan' => 'Gagal memulai ruang. Coba lagi.']); exit; }
  echo json_encode(['ok' => true]);
  exit;
}

if ($aksi === 'ganti_pin') {
  if (!$guru) { echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']); exit; }
  if (!$ulanganid) { echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']); exit; }
  $sesi = sesi_aktif($ulanganid);
  if (!$sesi || ($sesi['status'] ?? '') !== 'terbuka') {
    echo json_encode(['ok' => false, 'pesan' => 'Ganti PIN hanya bisa saat ruang masih terbuka.']);
    exit;
  }
  $kode = kode_baru();
  if ($kode === null) { echo json_encode(['ok' => false, 'pesan' => 'Gagal membuat kode baru. Coba lagi.']); exit; }
  $ok = sb_ubah('ruang_sesi', 'sesiid=eq.' . (int) $sesi['sesiid'], ['kode' => $kode]);
  if (!$ok) { echo json_encode(['ok' => false, 'pesan' => 'Gagal mengganti PIN. Coba lagi.']); exit; }
  echo json_encode(['ok' => true, 'kode' => $kode]);
  exit;
}

if ($aksi === 'tutup') {
  if (!$guru) { echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']); exit; }
  if (!$ulanganid) { echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']); exit; }
  $sesi = sesi_aktif($ulanganid);
  if (!$sesi) { echo json_encode(['ok' => false, 'pesan' => 'Tidak ada ruang aktif untuk ulangan ini.']); exit; }
  $pernahMulai = ($sesi['status'] ?? '') === 'berjalan';
  $disubmit = 0;
  if ($pernahMulai) {
    $disubmit = selesaikan_peserta_berjalan($sesi);
  }
  $ok = sb_ubah('ruang_sesi', 'sesiid=eq.' . (int) $sesi['sesiid'], ['status' => 'ditutup', 'diakhiri_pada' => gmdate('c')]);
  if (!$ok) { echo json_encode(['ok' => false, 'pesan' => 'Gagal menutup ruang. Coba lagi.']); exit; }
  echo json_encode(['ok' => true, 'disubmit' => $disubmit, 'pernah_mulai' => $pernahMulai]);
  exit;
}

if ($aksi === 'status_siswa') {
  if ($guru) { echo json_encode(['ok' => false, 'pesan' => 'hanya untuk siswa']); exit; }
  $kode = trim((string) ($masuk['kode'] ?? $_REQUEST['kode'] ?? ''));
  if ($kode === '' || !preg_match('/^\d{4,8}$/', $kode)) {
    echo json_encode(['ok' => false, 'pesan' => 'Kode ruang 4-8 digit angka.']);
    exit;
  }
  $baris = sb_ambil('ruang_sesi', 'kode=eq.' . urlencode($kode) . '&status=in.(terbuka,berjalan)&select=sesiid,ulanganid,status,dimulai_pada,dibuka_pada');
  if (!is_array($baris) || !$baris) {
    echo json_encode(['ok' => false, 'status' => 'tidak_dikenal', 'pesan' => 'PIN salah atau ruang sudah tidak berlaku. Tanya PIN baru ke gurumu.']);
    exit;
  }
  $s = $baris[0];
  $sesi = ['sesiid' => $s['sesiid'], 'status' => $s['status'], 'dibuka_pada' => $s['dibuka_pada'] ?? null, 'dimulai_pada' => $s['dimulai_pada'] ?? null];
  $sesi = auto_tutup($sesi);
  if (($sesi['status'] ?? '') === 'ditutup') {
    echo json_encode(['ok' => false, 'status' => 'ditutup', 'pesan' => 'Ruangan ditutup otomatis karena terlalu lama dibuka.']);
    exit;
  }
  $durasi = 0;
  $uDurasi = sb_ambil('ulangan', 'ulanganid=eq.' . (int) $s['ulanganid'] . '&select=durasi');
  if (is_array($uDurasi) && $uDurasi) $durasi = (int) ($uDurasi[0]['durasi'] ?? 0);
  $sisa = null;
  if (($sesi['status'] ?? '') === 'berjalan' && !empty($sesi['dimulai_pada'])) {
    $mulai = waktu_epoch($sesi['dimulai_pada']);
    $sisa = max(0, ($durasi * 60) - ($mulai ? (time() - $mulai) : 0));
    // jangan biarkan layar tunggu mengirim siswa ke ujian yang waktunya habis.
    if ($sisa <= 0) {
      echo json_encode(['ok' => false, 'status' => 'berakhir', 'pesan' => 'Sesi ujian ini sudah berakhir. Minta gurumu membuka ruang baru.']);
      exit;
    }
  }
  echo json_encode(['ok' => true, 'status' => $sesi['status'], 'dimulai_pada' => $sesi['dimulai_pada'] ?? null, 'sisa_detik' => $sisa]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
