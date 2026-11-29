<?php
// akhiri sesi lalu kembali ke halaman awal.
require_once __DIR__ . '/sesi.php';
// hapus seluruh data session DAN cookie-nya di browser (sesi_keluar menangani
// keduanya; kalau cuma session_destroy(), cookie lama tetap dikirim lagi).
sesi_keluar();
header('Location: landing.php');
exit;
