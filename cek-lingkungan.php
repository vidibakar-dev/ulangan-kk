<?php
/* ============================================================
   cek-lingkungan.php — uji mandiri setelah aplikasi di-upload ke hosting.

   Buka di browser:  https://domainmu/cek-lingkungan.php
   Tambahkan ?teks=1 untuk keluaran teks biasa (mudah disalin ke chat).

   Halaman ini HANYA bisa dibuka oleh admin (cek-lingkungan.php?teks=1).
   Jadi login dulu lewat login-admin.php, baru buka halaman ini.

   Halaman ini memeriksa hal-hal yang paling sering bikin gagal di hosting
   bersama: versi PHP, sambungan keluar ke Supabase, hak tulis folder data/,
   dan apakah pengerasan session dari sesi.php benar-benar aktif.

   PENTING: hapus berkas ini setelah selesai dipakai.

   Nilai rahasia (service_role key, isi .env, config.php) TIDAK pernah
   ditampilkan — hanya status ada/tidak ada.
   ============================================================ */

$teks = isset($_GET['teks']) || isset($_GET['text']);

/* ---------- 0. siapa yang boleh membuka halaman ini ----------
   Isinya menyebut versi PHP, ekstensi, dan status sambungan — jangan
   dibiarkan bisa dibaca siswa di link publik. Default: hanya admin.
   Kalau login admin sendiri sedang rusak dan kamu butuh halaman ini untuk
   mencari tahu sebabnya, ubah baris di bawah jadi true SEMENTARA,
   buka halamannya, lalu kembalikan ke false dan hapus berkasnya. */
$BUKA_TANPA_LOGIN = false;

require_once __DIR__ . '/sesi.php';
if (!$BUKA_TANPA_LOGIN) {
  if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'admin') {
    header('Location: login-admin.php');
    exit;
  }
}

/* ---------- deteksi kredensial ala koneksi.php (tanpa require dulu) ---------- */
$ada_env   = (bool) (getenv('SUPABASE_URL') && (getenv('SUPABASE_KEY') || getenv('SUPABASE_SERVICE_KEY')));
$ada_config = is_file(__DIR__ . '/config.php');
$ada_dotenv = is_file(__DIR__ . '/.env');

/* ---------- kumpulan uji ---------- */
$hasil = [];
$tambah = function (string $nama, bool $lulus, string $catatan) use (&$hasil) {
  $hasil[] = ['nama' => $nama, 'lulus' => $lulus, 'catatan' => $catatan];
};

/* 1. versi PHP */
$v = PHP_VERSION;
$tambah('Versi PHP', version_compare($v, '8.0.0', '>='), "$v (butuh 8.0+; disarankan 8.1+)");

/* 2. ekstensi yang wajib ada */
foreach (['curl' => 'panggilan ke Supabase', 'json' => 'baca/tulis JSON', 'openssl' => 'HTTPS ke Supabase'] as $ext => $guna) {
  $tambah("ekstensi $ext", extension_loaded($ext), extension_loaded($ext) ? "aktif ($guna)" : "TIDAK aktif — $guna akan gagal");
}
foreach (['mbstring' => 'teks jawaban isian', 'imagick|gd' => 'olah foto soal (opsional)'] as $ext => $guna) {
  $ok = false;
  foreach (explode('|', $ext) as $e) if (extension_loaded($e)) $ok = true;
  $tambah("ekstensi $ext", $ok, $ok ? "aktif ($guna)" : "tidak ada — $guna terbatas");
}

/* 3. sumber kredensial */
$sumber = $ada_env ? 'variabel lingkungan' : ($ada_config ? 'config.php' : ($ada_dotenv ? '.env' : '(tidak ada)'));
$tambah('Kredensial Supabase', $ada_env || $ada_config || $ada_dotenv, "sumber: $sumber" . ($ada_dotenv && !$ada_config && !$ada_env ? ' (tidak disarankan untuk hosting)' : ''));

/* 4. sambungan keluar ke Supabase — inti aplikasi */
if ($ada_env || $ada_config || $ada_dotenv) {
  $t0 = microtime(true);
  require_once __DIR__ . '/koneksi.php';   // keluar kalau kredensial kosong
  $baris = sb_ambil('mapel', 'select=nama_mapel&limit=1');
  $ms = (int) round((microtime(true) - $t0) * 1000);
  $tambah('Sambungan ke Supabase', is_array($baris), is_array($baris)
    ? "berhasil, {$ms} ms (tabel mapel terbaca)"
    : "GAGAL setelah {$ms} ms — cek kredensial / koneksi keluar diblokir hosting");
  $tambah('Izin baca tabel (service_role)', is_array($baris) && $baris !== [], is_array($baris) && $baris !== []
    ? 'RLS terlewati (service_role benar)'
    : 'tabel mapel kosong / key masih anon (RLS menolak)');
} else {
  $tambah('Sambungan ke Supabase', false, 'dilewati: kredensial belum diisi');
}

/* 5. pengerasan session dari sesi.php (sudah dimuat di bagian 0) */
$sess = [
  'httponly'  => ini_get('session.cookie_httponly') === '1',
  'samesite'  => strtolower((string) ini_get('session.cookie_samesite')) === 'lax',
  'strict'    => ini_get('session.use_strict_mode') === '1',
  'onlycookie' => ini_get('session.use_only_cookies') === '1',
];
$tambah('Session HttpOnly', $sess['httponly'], $sess['httponly'] ? 'aktif' : 'TIDAK aktif (cookie bisa dibaca JavaScript)');
$tambah('Session SameSite=Lax', $sess['samesite'], $sess['samesite'] ? 'aktif' : 'TIDAK aktif');
$tambah('Session strict mode', $sess['strict'], $sess['strict'] ? 'aktif (tahan session fixation)' : 'TIDAK aktif');
$tambah('Session hanya cookie', $sess['onlycookie'], $sess['onlycookie'] ? 'aktif (id tidak lewat URL)' : 'TIDAK aktif');
$tambah('Umur session (gc)', (int) ini_get('session.gc_maxlifetime') >= 3600, ini_get('session.gc_maxlifetime') . ' detik');
$tambah('Folder session bisa ditulis', session_status() === PHP_SESSION_ACTIVE, session_status() === PHP_SESSION_ACTIVE ? 'session berjalan' : 'session GAGAL start');

/* 6. folder data/ (catatan rate-limit login) */
$dirData = __DIR__ . '/data';
if (!is_dir($dirData)) @mkdir($dirData, 0775, true);
$bisaTulis = is_dir($dirData) && @file_put_contents($dirData . '/.cek-tulis', 'ok') !== false;
if ($bisaTulis) @unlink($dirData . '/.cek-tulis');
$tambah('Folder data/ bisa ditulis', $bisaTulis, $bisaTulis ? 'ok (rate-limit login tersimpan)' : 'TIDAK bisa ditulis — rate-limit login tidak jalan (fungsional, tapi lemah)');

/* 7. https aktif? */
$https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
  || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
$tambah('Koneksi HTTPS', $https, $https ? 'aktif (cookie session otomatis ditandai Secure)' : 'belum https — aktifkan SSL di hosting sebelum dipakai ujian');

/* 8. berkas penting ada? */
foreach ([
  'landing.php' => 'halaman depan',
  'aksi_login.php' => 'proses login',
  'sesi.php' => 'pengerasan session',
  'koneksi.php' => 'sambungan Supabase',
  'waktu.php' => 'konversi zona waktu jadwal',
  'api/ujian.php' => 'API ujian',
  'assets/css/tema.css?v=9' => 'berkas gaya',
  'assets/js/tema.js?v=5' => 'skrip tema',
] as $berkas => $guna) {
  $tambah("berkas $berkas", is_file(__DIR__ . '/' . $berkas), is_file(__DIR__ . '/' . $berkas) ? "ada ($guna)" : "HILANG — $guna akan rusak");
}

/* ---------- ringkasan ---------- */
$jumlah = count($hasil);
$lulus  = count(array_filter($hasil, fn($h) => $h['lulus']));
$semua  = $lulus === $jumlah;

/* ---------- keluaran ---------- */
if ($teks) {
  header('Content-Type: text/plain; charset=utf-8');
  echo "UJIANKU — CEK LINGKUNGAN\n";
  echo str_repeat('=', 60) . "\n";
  foreach ($hasil as $h) {
    printf("[%s] %-34s %s\n", $h['lulus'] ? 'OK ' : 'XX ', $h['nama'], $h['catatan']);
  }
  echo str_repeat('=', 60) . "\n";
  echo "$lulus / $jumlah uji lolos. " . ($semua ? "Lingkungan SIAP dipakai.\n" : "Ada yang merah — betulkan dulu.\n");
  exit;
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cek Lingkungan &middot; Ujianku</title>
<link rel="icon" href="assets/img/icon.svg" type="image/svg+xml">
<style>
  :root { --bg:#0E1116; --panel:#171B23; --line:rgba(255,255,255,.12); --ink:#ECEEF4; --muted:#9BA3B2;
          --ok:#4ADE80; --bad:#FB7185; --y:#FFD60A; }
  * { box-sizing:border-box }
  body { margin:0; background:var(--bg); color:var(--ink); padding:28px 16px 60px;
         font:15px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif }
  .wrap { max-width:820px; margin:0 auto }
  h1 { font-size:22px; margin:0 0 4px }
  .sub { color:var(--muted); margin:0 0 20px; font-size:14px }
  .ringkas { display:flex; align-items:center; gap:14px; background:var(--panel); border:1px solid var(--line);
             border-radius:14px; padding:16px 18px; margin-bottom:18px }
  .skor { font-size:28px; font-weight:800; font-variant-numeric:tabular-nums }
  .skor.ok { color:var(--ok) } .skor.bad { color:var(--bad) }
  table { width:100%; border-collapse:collapse; background:var(--panel); border:1px solid var(--line); border-radius:14px; overflow:hidden }
  th, td { text-align:left; padding:11px 14px; border-bottom:1px solid var(--line); vertical-align:top }
  th { font-size:12px; letter-spacing:.04em; text-transform:uppercase; color:var(--muted); font-weight:700 }
  tr:last-child td { border-bottom:0 }
  .tanda { font-weight:800; white-space:nowrap }
  .tanda.ok { color:var(--ok) } .tanda.bad { color:var(--bad) }
  .catatan { color:var(--muted); font-size:13px }
  tr.gagal td { background:rgba(251,113,133,.07) }
  .peringatan { margin-top:18px; padding:14px 16px; border-radius:12px; border:1px solid var(--y);
                background:rgba(255,214,10,.08); font-size:14px }
  code { background:rgba(255,255,255,.08); padding:1px 6px; border-radius:6px; font-size:13px }
  a { color:var(--y) }
</style>
</head>
<body>
<div class="wrap">
  <h1>Cek Lingkungan Ujianku</h1>
  <p class="sub">Dijalankan sekali setelah upload ke hosting. Hapus berkas ini sesudah selesai.</p>

  <div class="ringkas">
    <div class="skor <?= $semua ? 'ok' : 'bad' ?>"><?= $lulus ?>/<?= $jumlah ?></div>
    <div><?= $semua ? 'Lingkungan siap dipakai.' : 'Ada yang merah — perbaiki dulu sebelum ujian.' ?></div>
  </div>

  <table>
    <thead><tr><th>Uji</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($hasil as $h): ?>
      <tr class="<?= $h['lulus'] ? '' : 'gagal' ?>">
        <td><?= htmlspecialchars($h['nama'], ENT_QUOTES) ?></td>
        <td><span class="tanda <?= $h['lulus'] ? 'ok' : 'bad' ?>"><?= $h['lulus'] ? 'OK' : 'GAGAL' ?></span>
            <div class="catatan"><?= htmlspecialchars($h['catatan'], ENT_QUOTES) ?></div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="peringatan">
    <strong>Setelah semua hijau:</strong> buka <code>cek-lingkungan.php?teks=1</code> untuk menyalin hasilnya,
    lalu <strong>hapus berkas ini</strong> dari hosting. Jangan biarkan tertinggal.
  </div>
</div>
</body>
</html>
