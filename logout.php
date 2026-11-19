<?php
// akhiri sesi lalu kembali ke halaman awal.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION = [];
session_destroy();
header('Location: landing.php');
exit;
