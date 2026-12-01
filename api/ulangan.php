<?php
// api untuk halaman buat ulangan. dipanggil js pakai fetch.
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

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'mapel') {
  $mapel = sb_ambil('mapel', 'select=mapelid,nama_mapel&order=mapelid') ?? [];
  echo json_encode(['ok' => true, 'mapel' => $mapel]);
  exit;
}

if ($aksi === 'tambah') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $mapelid = (int) ($masuk['mapelid'] ?? 0);
  $nama = trim($masuk['nama_ujian'] ?? '');
  $mulai = trim($masuk['tanggal_dimulai'] ?? '');
  $selesai = trim($masuk['tanggal_selesai'] ?? '');
  $durasi = (int) ($masuk['durasi'] ?? 0);
  $deskripsi = trim($masuk['deskripsi'] ?? '');
  $kelas = trim((string) ($masuk['kelas'] ?? ''));
  if (mb_strlen($kelas) > 40) $kelas = mb_substr($kelas, 0, 40);
  if ($nama === '' || !$mapelid || $mulai === '' || $selesai === '' || !$durasi) {
    echo json_encode(['ok' => false, 'pesan' => 'data belum lengkap']);
    exit;
  }
  // Form mengirim jam lokal (WIB). Database menyimpan UTC — kalau tidak
  // dikonversi, PostgreSQL membacanya sebagai 7 jam lebih lambat dan
  // siswa ditolak "Ujian belum dibuka".
  $mulaiUtc = waktu_lokal_ke_utc($mulai);
  $selesaiUtc = waktu_lokal_ke_utc($selesai);
  if ($mulaiUtc === null || $selesaiUtc === null) {
    echo json_encode(['ok' => false, 'pesan' => 'tanggal/jam tidak valid']);
    exit;
  }
  if (waktu_epoch($selesaiUtc) <= waktu_epoch($mulaiUtc)) {
    echo json_encode(['ok' => false, 'pesan' => 'waktu selesai harus setelah mulai']);
    exit;
  }
  $baris = [
    'mapelid' => $mapelid,
    'nama_ujian' => $nama,
    'tanggal_dimulai' => $mulaiUtc,
    'tanggal_selesai' => $selesaiUtc,
    'durasi' => $durasi,
    'deskripsi' => $deskripsi,
  ];
  if ($kelas !== '') $baris['kelas'] = $kelas;

  $baru = sb_tambah('ulangan', $baris);

  // Kolom `kelas` mungkin belum ada (migrasi migrations/tambah-kelas-ulangan.sql
  // belum dijalankan). Jangan sampai guru tidak bisa membuat ulangan gara-gara
  // satu kolom opsional: coba sekali lagi tanpa `kelas`.
  if (!$baru && isset($baris['kelas'])) {
    unset($baris['kelas']);
    $baru = sb_tambah('ulangan', $baris);
  }
  if (!$baru) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal membuat ulangan']);
    exit;
  }
  echo json_encode(['ok' => true, 'ulanganid' => (int) $baru[0]['ulanganid']]);
  exit;
}

if ($aksi === 'daftar') {
  $daftar = sb_ambil('ulangan', 'select=ulanganid,nama_ujian,status,tanggal_dimulai&order=tanggal_dimulai.desc') ?? [];
  echo json_encode(['ok' => true, 'daftar' => $daftar]);
  exit;
}

if ($aksi === 'duplikat') {
  if (($_SESSION['peran'] ?? '') !== 'guru') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya guru']);
    exit;
  }
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $asalId = (int) ($masuk['ulanganid'] ?? 0);
  if (!$asalId) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  $asal = sb_ambil('ulangan', 'ulanganid=eq.' . $asalId . '&select=*');
  if (!is_array($asal) || !$asal) {
    echo json_encode(['ok' => false, 'pesan' => 'ulangan asal tidak ditemukan']);
    exit;
  }
  $asal = $asal[0];
  $kolomSalin = ['mapelid', 'deskripsi', 'tanggal_dimulai', 'tanggal_selesai', 'durasi', 'status', 'game_aktif', 'acak_soal', 'acak_opsi', 'buka_pembahasan', 'maks_pelanggaran', 'kkm'];
  $barisBaru = ['nama_ujian' => (string) $asal['nama_ujian'] . ' (Salinan)'];
  foreach ($kolomSalin as $k) {
    if (array_key_exists($k, $asal)) $barisBaru[$k] = $asal[$k];
  }
  $baru = sb_tambah('ulangan', $barisBaru);
  if (!$baru) {
    echo json_encode(['ok' => false, 'pesan' => 'gagal menyalin ulangan']);
    exit;
  }
  $idBaru = (int) $baru[0]['ulanganid'];

  // salin soal + kunci jawaban
  $soalAsal = sb_ambil('soal', 'ulanganid=eq.' . $asalId . '&select=soalid,pertanyaan,tipe_soal,nomor_soal,gambar,bobot&order=nomor_soal');
  if (!is_array($soalAsal)) {
    // migrasi bobot belum jalan: ulangi tanpa kolom itu.
    $soalAsal = sb_ambil('soal', 'ulanganid=eq.' . $asalId . '&select=soalid,pertanyaan,tipe_soal,nomor_soal,gambar&order=nomor_soal');
  }
  $soalAsal = $soalAsal ?? [];
  $petaId = [];
  $sisipSoal = [];
  foreach ($soalAsal as $s) {
    $barisSoal = [
      'ulanganid' => $idBaru,
      'pertanyaan' => $s['pertanyaan'],
      'tipe_soal' => $s['tipe_soal'],
      'nomor_soal' => $s['nomor_soal'],
      'gambar' => $s['gambar'] ?? null,
    ];
    if (array_key_exists('bobot', $s)) {
      $barisSoal['bobot'] = max(1, (int) $s['bobot']);
    }
    $sisipSoal[] = $barisSoal;
    $petaId[] = (int) $s['soalid'];
  }
  $idSoalBaru = [];
  if ($sisipSoal) {
    $hasil = sb_tambah('soal', $sisipSoal);
    if (!$hasil) {
      echo json_encode(['ok' => false, 'pesan' => 'gagal menyalin soal', 'ulanganid' => $idBaru]);
      exit;
    }
    foreach ($hasil as $i => $r) { $idSoalBaru[$petaId[$i]] = (int) $r['soalid']; }
  }
  if ($petaId) {
    $opsiAsal = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $petaId) . ')&select=soalid,pilihan,isi_jawaban,benar') ?? [];
    $sisipOpsi = [];
    foreach ($opsiAsal as $o) {
      $asalSid = (int) $o['soalid'];
      if (!isset($idSoalBaru[$asalSid])) continue;
      $sisipOpsi[] = [
        'soalid' => $idSoalBaru[$asalSid],
        'pilihan' => $o['pilihan'],
        'isi_jawaban' => $o['isi_jawaban'],
        'benar' => $o['benar'],
      ];
    }
    if ($sisipOpsi) sb_tambah('jawaban', $sisipOpsi);
  }
  echo json_encode(['ok' => true, 'ulanganid' => $idBaru, 'jumlah_soal' => count($sisipSoal)]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
