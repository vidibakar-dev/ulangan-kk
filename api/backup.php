<?php
// export backup data ulangan (guru) sebagai berkas JSON.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid']) || !in_array($_SESSION['peran'] ?? '', ['guru', 'admin'], true)) {
  http_response_code(403);
  exit('hanya guru atau admin');
}

$waktu = date('Ymd-His');

// catatan: password sengaja TIDAK ikut di-export.
$tabel = [
  'users' => 'userid,nama,kelas,peran',
  'mapel' => '*',
  'ulangan' => '*',
  'soal' => '*',
  'jawaban' => '*',
  'pengerjaan' => '*',
  'jawaban_peserta' => '*',
  'poin_sementara' => '*',
  'pelanggaran' => '*',
  'koin_siswa' => '*',
  'koin_log' => '*',
  'avatar_siswa' => '*',
  'item_siswa' => '*',
];

$backup = [
  'aplikasi' => 'Ujianku',
  'dieksport' => date('c'),
  'oleh' => $_SESSION['nama'] ?? 'guru',
  'tabel' => [],
];

foreach ($tabel as $nama => $select) {
  $baris = sb_ambil($nama, 'select=' . $select);
  $backup['tabel'][$nama] = is_array($baris) ? $baris : [];
}

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="backup-ujianku-' . $waktu . '.json"');
header('Cache-Control: no-store');
echo json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
