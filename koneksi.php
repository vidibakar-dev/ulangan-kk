<?php
// sambungan php ke supabase lewat rest api. tanpa composer.
// cara pakai: require 'koneksi.php'; lalu panggil sb_rpc / sb_ambil.

$lokasi_config = __DIR__ . '/config.php';

// ------------------------------------------------------------
// Sumber kredensial Supabase, urutan prioritas:
//   1. variabel lingkungan (SUPABASE_URL + SUPABASE_KEY/SUPABASE_SERVICE_KEY)
//      -> untuk hosting seperti Render/VPS, key tidak perlu ditulis di file.
//   2. config.php -> cara lokal yang sudah dipakai (berisi service_role).
//   3. .env -> hanya SUPABASE_SERVICE_KEY, karena .env lama menyimpan anon key
//      yang ditolak RLS. Anon key TIDAK boleh dipakai server.
// ------------------------------------------------------------
$env_url = getenv('SUPABASE_URL');
$env_key = getenv('SUPABASE_KEY');
if (!$env_key) $env_key = getenv('SUPABASE_SERVICE_KEY');

if (file_exists($lokasi_config)) {
  $config = require $lokasi_config;
  if (!$env_url) $env_url = $config['url'] ?? '';
  if (!$env_key) $env_key = $config['key'] ?? '';
}

if ((!$env_url || !$env_key) && is_readable(__DIR__ . '/.env')) {
  foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
    $baris = trim($baris);
    if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) continue;
    [$k, $v] = explode('=', $baris, 2);
    $k = trim($k);
    $v = trim($v, " \t\"'");
    if ($k === 'SUPABASE_URL' && !$env_url) $env_url = $v;
    // sengaja hanya SERVICE key: .env berisi anon key, dan anon ditolak RLS.
    if ($k === 'SUPABASE_SERVICE_KEY' && !$env_key) $env_key = $v;
  }
}

if (!$env_url || !$env_key) {
  http_response_code(500);
  die('Supabase belum dikonfigurasi. Set variabel lingkungan SUPABASE_URL & SUPABASE_KEY, '
    . 'atau copy config.contoh.php menjadi config.php.');
}

$config = ['url' => $env_url, 'key' => $env_key];

define('SUPABASE_URL', $config['url']);
define('SUPABASE_KEY', $config['key']);

// Halaman + API selalu dinamis: larang browser/CDN menyimpan cache
// supaya perubahan kode langsung terlihat tanpa hard-refresh.
if (!headers_sent()) {
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
}

// Koneksi TCP/TLS ke Supabase dipakai ulang antar panggilan dalam satu proses.
// Tanpa ini, tiap sb_ambil/sb_rpc buka handshake TLS baru (~3-4x RTT, bisa
// 0.3-1 detik per panggilan di jaringan lambat). Dengan share handle, panggilan
// ke-2 dst langsung kirim tanpa handshake ulang. aman: kalau fungsi share
// tidak ada di versi php, web tetap jalan normal tanpa reuse.
function sb_share() {
  static $share = false;
  if ($share === false) {
    $share = function_exists('curl_share_init') ? curl_share_init() : null;
    if ($share) {
      curl_share_setopt($share, CURLSHOPT_SHARE, CURL_LOCK_DATA_CONNECT);
    }
  }
  return $share;
}

// pasang reuse-keoneksi ke satu handle curl yang baru dibuat.
function sb_pasang_reuse($ch) {
  $share = sb_share();
  if ($share) {
    curl_setopt($ch, CURLOPT_SHARE, $share);
    curl_setopt($ch, CURLOPT_COOKIEFILE, ''); // cookie engine aktif agar koneksi reuse stabil
  }
  return $ch;
}

// kirim request pembaca dengan sampai 3 percobaan. ulang kalau jaringan
// putus, server error (5xx), atau kena rate limit (429/408); jeda 250ms
// dikali nomor percobaan sebelum mengulang. $buat_ch dipanggil tiap
// percobaan karena handle curl tidak boleh dipakai ulang. balikin [jawab, kode].
function sb_kirim_baca($buat_ch) {
  $jawab = false;
  $kode = 0;
  for ($coba = 1; $coba <= 3; $coba++) {
    if ($coba > 1) usleep(250000 * ($coba - 1));
    $ch = $buat_ch();
    $jawab = curl_exec($ch);
    $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $ulang = $jawab === false || $kode >= 500 || $kode === 429 || $kode === 408;
    if (!$ulang) return [$jawab, $kode];
  }
  return [$jawab, $kode];
}

// panggil fungsi rpc (mis. login_user). balikin 1 baris / null.
function sb_rpc($nama, $param) {
  [$jawab, $kode] = sb_kirim_baca(function () use ($nama, $param) {
    $ch = curl_init(SUPABASE_URL . '/rest/v1/rpc/' . $nama);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => json_encode($param),
      CURLOPT_HTTPHEADER => [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY,
        'Content-Type: application/json',
      ],
      CURLOPT_CONNECTTIMEOUT => 5,
      CURLOPT_TIMEOUT => 15,
    ]);
    return sb_pasang_reuse($ch);
  });
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  $data = json_decode($jawab, true);
  if (!is_array($data) || !$data) return null;
  return $data[0];
}

// sama kayak sb_rpc tapi balikin semua baris.
function sb_rpc_semua($nama, $param) {
  [$jawab, $kode] = sb_kirim_baca(function () use ($nama, $param) {
    $ch = curl_init(SUPABASE_URL . '/rest/v1/rpc/' . $nama);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => json_encode($param),
      CURLOPT_HTTPHEADER => [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY,
        'Content-Type: application/json',
      ],
      CURLOPT_CONNECTTIMEOUT => 5,
      CURLOPT_TIMEOUT => 15,
    ]);
    return sb_pasang_reuse($ch);
  });
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  $data = json_decode($jawab, true);
  if (!is_array($data)) return null;
  return $data;
}

// ambil baris tabel. contoh: sb_ambil('mapel', 'select=*')
function sb_ambil($tabel, $query = 'select=*') {
  [$jawab, $kode] = sb_kirim_baca(function () use ($tabel, $query) {
    $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel . '?' . $query);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_HTTPHEADER => [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY,
      ],
      CURLOPT_CONNECTTIMEOUT => 5,
      CURLOPT_TIMEOUT => 15,
    ]);
    return sb_pasang_reuse($ch);
  });
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  return json_decode($jawab, true);
}

// panggil Supabase Storage API. contoh: sb_storage('GET', '/bucket/nama-bucket').
// $isi (opsional) dikirim sebagai JSON. balikin array hasil decode / string / null kalau gagal.
function sb_storage($metode, $jalur, $isi = null) {
  $ch = curl_init(SUPABASE_URL . '/storage/v1' . $jalur);
  $header = [
    'apikey: ' . SUPABASE_KEY,
    'Authorization: Bearer ' . SUPABASE_KEY,
  ];
  $opt = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => $metode,
    CURLOPT_HTTPHEADER => $header,
    CURLOPT_TIMEOUT => 30,
  ];
  if ($isi !== null) {
    $opt[CURLOPT_POSTFIELDS] = json_encode($isi);
    $opt[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
  }
  curl_setopt_array($ch, $opt);
  sb_pasang_reuse($ch);
  $j = curl_exec($ch);
  $k = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($j === false || $k < 200 || $k >= 300) return null;
  $d = json_decode($j, true);
  return is_array($d) ? $d : $j;
}

// hapus baris tabel. contoh: sb_hapus('soal', 'soalid=eq.5')
function sb_hapus($tabel, $query) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel . '?' . $query);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'DELETE',
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  sb_pasang_reuse($ch);
  curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return $kode >= 200 && $kode < 300;
}

// tambah baris, balikin daftar barisnya. contoh: sb_tambah('soal', [...])
function sb_tambah($tabel, $baris) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($baris),
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
      'Content-Type: application/json',
      'Prefer: return=representation',
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  sb_pasang_reuse($ch);
  $jawab = curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($jawab === false || $kode < 200 || $kode >= 300) return null;
  $data = json_decode($jawab, true);
  if (!is_array($data) || !$data) return null;
  return $data;
}

// ubah baris. contoh: sb_ubah('soal', 'soalid=eq.5', ['pertanyaan' => '...'])
function sb_ubah($tabel, $query, $baris) {
  $ch = curl_init(SUPABASE_URL . '/rest/v1/' . $tabel . '?' . $query);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'PATCH',
    CURLOPT_POSTFIELDS => json_encode($baris),
    CURLOPT_HTTPHEADER => [
      'apikey: ' . SUPABASE_KEY,
      'Authorization: Bearer ' . SUPABASE_KEY,
      'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT => 15,
  ]);
  sb_pasang_reuse($ch);
  curl_exec($ch);
  $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return $kode >= 200 && $kode < 300;
}

// ------------------------------------------------------------
// pilihan kelas standar: 10/11/12 x RPL/TITL/TKJ/DKV/MP/BR
// dipakai <select> kelas di buat_ulangan, guru, admin.
// $kosong = teks opsi pertama ('' berarti tanpa opsi kosong)
// ------------------------------------------------------------
function kelas_options(string $kosong = 'Pilih kelas', string $terpilih = ''): string {
  $tingkat = ['10' => 'Kelas 10 (X)', '11' => 'Kelas 11 (XI)', '12' => 'Kelas 12 (XII)'];
  $jurusan = ['RPL', 'TITL', 'TKJ', 'DKV', 'MP', 'BR'];
  $out = '';
  if ($kosong !== '') {
    $out .= '<option value=""' . ($terpilih === '' ? ' selected' : '') . '>'
          . htmlspecialchars($kosong) . '</option>';
  }
  foreach ($tingkat as $angka => $label) {
    foreach ($jurusan as $j) {
      $nilai = $angka . ' ' . $j;
      $out .= '<option value="' . htmlspecialchars($nilai, ENT_QUOTES) . '"'
            . ($terpilih === $nilai ? ' selected' : '') . '>'
            . htmlspecialchars($label . ' - ' . $j, ENT_QUOTES) . '</option>';
    }
  }
  return $out;
}

// normalkan teks jawaban isian: kecilkan + rapikan spasi.
function normal_teks($s) {
  $s = trim((string) $s);
  $s = preg_replace('/\s+/', ' ', $s);
  return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
}

// nilai benar/salah satu soal.
// $tersimpan: string jawaban siswa (isian: teks; kompleks: JSON array).
// $opsi: baris tabel jawaban (pilihan, isi_jawaban, benar).
function cocok_jawaban($tipe, $tersimpan, $opsi) {
  if ($tipe === 'kompleks') {
    $kunci = [];
    foreach ($opsi as $o) { if (!empty($o['benar'])) $kunci[] = (string) $o['pilihan']; }
    sort($kunci);
    $jawab = json_decode((string) $tersimpan, true);
    if (!is_array($jawab)) $jawab = ($tersimpan !== '' && $tersimpan !== null) ? [(string) $tersimpan] : [];
    $jawab = array_values(array_unique(array_map('strval', $jawab)));
    sort($jawab);
    return (bool) $kunci && $jawab === $kunci;
  }
  if ($tipe === 'matching') {
    // kunci: pilihan = label kiri; isi_jawaban = JSON {"k": teks kiri, "b": teks kanan benar}.
    // jawaban siswa: JSON {label kiri: teks kanan dipilih}. semua pasangan harus benar.
    $kunci = [];
    foreach ($opsi as $o) {
      if (empty($o['benar'])) continue;
      $d = json_decode((string) ($o['isi_jawaban'] ?? ''), true);
      if (is_array($d) && isset($d['b'])) $kunci[(string) $o['pilihan']] = normal_teks((string) $d['b']);
    }
    if (!$kunci) return false;
    $jawab = json_decode((string) $tersimpan, true);
    if (!is_array($jawab)) return false;
    foreach ($kunci as $kiri => $kanan) {
      $pilih = normal_teks((string) ($jawab[$kiri] ?? ''));
      if ($pilih === '' || $pilih !== $kanan) return false;
    }
    return true;
  }
  if ($tipe === 'urutkan') {
    // kunci: pilihan = posisi benar ("1".."n"); isi_jawaban = teks item.
    // jawaban siswa: JSON array teks sesuai urutan yang dipilih.
    $kunci = [];
    foreach ($opsi as $o) {
      if (empty($o['benar'])) continue;
      $kunci[(int) $o['pilihan']] = normal_teks((string) ($o['isi_jawaban'] ?? ''));
    }
    if (!$kunci) return false;
    ksort($kunci);
    $kunci = array_values($kunci);
    $jawab = json_decode((string) $tersimpan, true);
    if (!is_array($jawab)) return false;
    $jawab = array_values(array_map(fn($t) => normal_teks((string) $t), $jawab));
    return $jawab === $kunci;
  }
  if ($tipe === 'isian') {
    $norm = normal_teks($tersimpan);
    if ($norm === '') return false;
    foreach ($opsi as $o) {
      if (!empty($o['benar']) && normal_teks($o['isi_jawaban'] ?? '') === $norm) return true;
    }
    return false;
  }
  foreach ($opsi as $o) {
    if (!empty($o['benar'])) return ((string) $tersimpan === (string) $o['pilihan']);
  }
  return false;
}

// beri koin sekali per (siswa, ulangan). balikin jumlah yang diberi (0 kalau sudah/gratis).
function beri_koin($userid, $ulanganid, $jumlah) {
  $jumlah = max(0, min(200, (int) $jumlah));
  if ($jumlah <= 0) return 0;
  $catat = sb_tambah('koin_log', ['userid' => (int) $userid, 'ulanganid' => (int) $ulanganid, 'jumlah' => $jumlah]);
  if ($catat === null) return 0; // sudah pernah diberi / tabel belum ada
  $dompet = sb_ambil('koin_siswa', 'userid=eq.' . (int) $userid . '&select=saldo');
  if (!is_array($dompet) || !$dompet) {
    sb_tambah('koin_siswa', ['userid' => (int) $userid, 'saldo' => $jumlah]);
    return $jumlah;
  }
  $baru = (int) $dompet[0]['saldo'] + $jumlah;
  sb_ubah('koin_siswa', 'userid=eq.' . (int) $userid, ['saldo' => $baru]);
  return $jumlah;
}
