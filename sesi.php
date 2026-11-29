<?php
/* ============================================================
   sesi.php — satu pintu masuk session untuk SEMUA halaman & api.

   Kenapa ada berkas ini:
   php.ini server ini masih lemah dan tidak bisa diubah dari dalam kode
   halaman. Dulu setiap berkas memanggil `session_start()` mentah, jadi:
     - session.cookie_httponly = Off  -> cookie session bisa dibaca
       JavaScript; satu celah XSS = session dicuri.
     - session.cookie_secure   = Off  -> cookie ikut terkirim lewat http.
     - session.cookie_samesite = kosong -> cookie terkirim saat request
       lintas situs (celah CSRF & kebocoran).
     - session.use_strict_mode = Off  -> session id yang dibuat penyerang
       (session fixation) diterima apa adanya.
     - session.gc_maxlifetime  = 1440 (24 menit) -> di tengah ujian,
       siswa yang diam ±24 menit bisa kehilangan session.

   Semua di atas diperbaiki DI SINI lewat ini_set + session_set_cookie_params
   SEBELUM session_start(), jadi tidak perlu menyentuh php.ini.

   Cara pakai (mengganti `session_start();`):
       require_once __DIR__ . '/sesi.php';          // dari berkas di root
       require_once __DIR__ . '/../sesi.php';       // dari dalam api/

   Aman dipanggil berkali-kali: kalau session sudah aktif, berkas ini
   langsung berhenti tanpa mengulang apa pun.
   ============================================================ */

if (session_status() === PHP_SESSION_ACTIVE) {
  return;
}

/* ---------- 0. larang dibuka langsung lewat URL ----------
   Berkas ini hanya alat bantu (include), bukan halaman. Kalau disapa
   langsung (mis. /sesi.php), balas 404 saja supaya tidak ada permukaan
   tambahan yang bisa dipakai membuat session. */
if (PHP_SAPI !== 'cli'
    && !empty($_SERVER['SCRIPT_FILENAME'])
    && @realpath($_SERVER['SCRIPT_FILENAME']) === @realpath(__FILE__)) {
  http_response_code(404);
  exit;
}

/* ---------- 1. apakah koneksi https? ----------
   Dipakai untuk menyalakan flag `secure` pada cookie session. Kalau salah
   deteksi dan cookie secure dinyalakan di atas http, browser membuang
   cookie-nya dan semua orang gagal login. Jadi diperiksa dari beberapa
   sumber: https langsung, header proxy (cloudflared/nginx mengirim
   X-Forwarded-Proto), atau port 443. */
$sesi_https = false;
if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
  $sesi_https = true;
} elseif (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
  $sesi_https = true;
} elseif ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
  $sesi_https = true;
}

/* ---------- 2. durasi ---------- */
// Satu hari ujian jauh di bawah 8 jam. Dipakai untuk gc php (umur berkas
// session) DAN untuk batas diam (idle) milik aplikasi.
if (!defined('SESI_UMUR')) define('SESI_UMUR', 8 * 60 * 60);   // 8 jam
// Session id diputar ulang tiap 30 menit supaya id yang pernah bocor cepat
// kedaluwarsa, tanpa mengganggu siswa yang sedang mengerjakan.
if (!defined('SESI_PUTAR')) define('SESI_PUTAR', 30 * 60);

/* ---------- 3. setel php.ini dari kode ---------- */
@ini_set('session.use_strict_mode', '1');   // tolak session id buatan penyerang
@ini_set('session.use_only_cookies', '1');  // jangan terima id dari URL
@ini_set('session.cookie_httponly', '1');   // cookie tak terjangkau JavaScript
@ini_set('session.cookie_lifetime', '0');   // cookie hilang saat browser ditutup
@ini_set('session.gc_maxlifetime', (string) SESI_UMUR);
// Peluang gc: dinaikkan sedikit supaya berkas session lama benar-benar dibersihkan,
// tapi tidak terlalu sering (tiap request tidak perlu menyapu folder).
@ini_set('session.gc_probability', '1');
@ini_set('session.gc_divisor', '100');

/* ---------- 4. parameter cookie ---------- */
session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',
  'domain'   => '',
  'secure'   => $sesi_https,   // hanya lewat https kalau memang https
  'httponly' => true,
  'samesite' => 'Lax',         // cukup longgar untuk navigasi biasa, tapi
                               // memblokir request lintas situs (CSRF)
]);

/* ---------- 5. mulai ---------- */
session_start();

/* ---------- 6. batas diam + putar session id ---------- */
$sesi_sekarang = time();

// Sudah lewat batas diam -> buang identitas, halaman akan mengalihkan ke login.
if (!empty($_SESSION['userid'])
    && !empty($_SESSION['_terakhir'])
    && ($sesi_sekarang - (int) $_SESSION['_terakhir']) > SESI_UMUR) {
  $_SESSION = [];
}

if (!empty($_SESSION['userid'])) {
  $_SESSION['_terakhir'] = $sesi_sekarang;

  if (empty($_SESSION['_putar']) || ($sesi_sekarang - (int) $_SESSION['_putar']) > SESI_PUTAR) {
    // true = hapus berkas session lama, jangan sampai masih bisa dipakai.
    if (!headers_sent()) {
      session_regenerate_id(true);
    }
    $_SESSION['_putar'] = $sesi_sekarang;
  }
}

/* ---------- 7. alat bantu ---------- */

// Dipanggil setelah login berhasil. Putar session id supaya id yang dipegang
// sebelum login (mis. sudah dilihat penyerang) tidak menjadi session yang sah.
function sesi_masuk(array $identitas): void {
  if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
  }
  $simpan = $_SESSION['_csrf'] ?? null;
  $_SESSION = $identitas;
  if ($simpan !== null) $_SESSION['_csrf'] = $simpan;
  $_SESSION['_terakhir'] = time();
  $_SESSION['_putar'] = time();
}

// Akhiri session + hapus cookie-nya dari browser.
function sesi_keluar(): void {
  $_SESSION = [];
  if (ini_get('session.use_cookies') && !headers_sent()) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
      'expires'  => time() - 42000,
      'path'     => $p['path'],
      'domain'   => $p['domain'],
      'secure'   => $p['secure'],
      'httponly' => $p['httponly'],
      'samesite' => $p['samesite'] ?? 'Lax',
    ]);
  }
  session_destroy();
}

// Token CSRF milik session ini (dipakai pada perbaikan berikutnya).
function csrf_token(): string {
  if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['_csrf'];
}

// Bandingkan token dari form dengan milik session secara aman (waktu tetap).
function csrf_cocok($dikirim): bool {
  return !empty($_SESSION['_csrf'])
      && is_string($dikirim)
      && hash_equals($_SESSION['_csrf'], $dikirim);
}
