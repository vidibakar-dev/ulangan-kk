<?php
require_once __DIR__ . '/sesi.php';
sesi_keluar();
header('Location: landing.php');
exit;
