<?php
if (session_status() === PHP_SESSION_ACTIVE) {
  return;
}
if (PHP_SAPI !== 'cli'
    && !empty($_SERVER['SCRIPT_FILENAME'])
    && @realpath($_SERVER['SCRIPT_FILENAME']) === @realpath(__FILE__)) {
  http_response_code(404);
  exit;
}
$sesi_https = false;
if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
  $sesi_https = true;
} elseif (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
  $sesi_https = true;
} elseif ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
  $sesi_https = true;
}
if (!defined('SESI_UMUR')) define('SESI_UMUR', 8 * 60 * 60);
if (!defined('SESI_PUTAR')) define('SESI_PUTAR', 30 * 60);
@ini_set('session.use_strict_mode', '1');
@ini_set('session.use_only_cookies', '1');
@ini_set('session.cookie_httponly', '1');
@ini_set('session.cookie_lifetime', '0');
@ini_set('session.gc_maxlifetime', (string) SESI_UMUR);
@ini_set('session.gc_probability', '1');
@ini_set('session.gc_divisor', '100');
session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',
  'domain'   => '',
  'secure'   => $sesi_https,
  'httponly' => true,
  'samesite' => 'Lax',
]);
session_start();
$sesi_sekarang = time();
if (!empty($_SESSION['userid'])
    && !empty($_SESSION['_terakhir'])
    && ($sesi_sekarang - (int) $_SESSION['_terakhir']) > SESI_UMUR) {
  $_SESSION = [];
}
if (!empty($_SESSION['userid'])) {
  $_SESSION['_terakhir'] = $sesi_sekarang;
  if (empty($_SESSION['_putar']) || ($sesi_sekarang - (int) $_SESSION['_putar']) > SESI_PUTAR) {
    if (!headers_sent()) {
      session_regenerate_id(true);
    }
    $_SESSION['_putar'] = $sesi_sekarang;
  }
}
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
function csrf_token(): string {
  if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['_csrf'];
}
function csrf_cocok($dikirim): bool {
  return !empty($_SESSION['_csrf'])
      && is_string($dikirim)
      && hash_equals($_SESSION['_csrf'], $dikirim);
}
