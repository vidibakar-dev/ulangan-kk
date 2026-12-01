<?php
/* ============================================================
   waktu.php — satu tempat untuk urusan zona waktu ujian.

   MASALAH YANG DISELESAIKAN
   Form guru (<input type="datetime-local">) mengirim jam tanpa zona:
       "2026-12-01T08:30"
   Kolom database `tanggal_dimulai` bertipe timestamptz, dan server
   PHP berjalan di UTC. Jadi PostgreSQL membaca "08:30" itu sebagai
   08:30 UTC (= 15:30 WIB), bukan 08:30 WIB. Akibatnya:
     - jadwal di halaman guru meleset 7 jam,
     - api/kode.php menganggap ujian "belum dibuka" padahal guru sudah
       membuka ruang, sehingga siswa tidak bisa masuk.

   ATURAN YANG DIPAKAI SEKARANG
     - Apa pun yang diketik guru di form = waktu lokal (WIB).
     - Database selalu menyimpan UTC.
     - Saat dibaca kembali untuk form, UTC diubah lagi ke waktu lokal.
   Semua konversi lewat berkas ini supaya simpan -> muat ulang -> simpan
   tidak pernah bergeser.

   Zona bisa diganti tanpa menyentuh kode: set environment variable
   ZONA_UJIAN (mis. "Asia/Makassar") di hosting.
   ============================================================ */

if (!defined('ZONA_UJIAN')) {
    $zona = getenv('ZONA_UJIAN');
    if (!is_string($zona) || !in_array($zona, timezone_identifiers_list(), true)) {
        $zona = 'Asia/Jakarta';
    }
    define('ZONA_UJIAN', $zona);
}

/** DateTimeZone waktu lokal ujian (dipakai berulang, dibuat sekali). */
function zona_ujian() {
    static $tz = null;
    if ($tz === null) {
        $tz = new DateTimeZone(ZONA_UJIAN);
    }
    return $tz;
}

/**
 * Ubah teks waktu menjadi DateTimeImmutable.
 * Kalau teks tidak membawa zona (offset / Z), dianggap berada di $zonaBawaan.
 * Mengembalikan null kalau teks kosong / tidak bisa dibaca.
 */
function waktu_parse($teks, $zonaBawaan = 'UTC') {
    $t = trim((string) $teks);
    if ($t === '') return null;
    try {
        $zona = new DateTimeZone($zonaBawaan);
        // "2026-12-01T08:30" -> DateTime menolak? tidak; tapi kita pastikan
        // bentuk tanpa detik tetap terbaca.
        return new DateTimeImmutable($t, $zona);
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Waktu lokal dari form guru  ->  string UTC untuk database.
 *   "2026-12-01T08:30"   -> "2026-12-01T01:30:00+00:00"
 * Kalau input sudah membawa zona, zona itu yang dipakai (tidak dipaksa lokal).
 */
function waktu_lokal_ke_utc($teks) {
    $dt = waktu_parse($teks, ZONA_UJIAN);
    if (!$dt) return null;
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sP');
}

/**
 * Timestamp dari database (UTC)  ->  teks waktu lokal.
 *   "2026-12-01T01:30:00+00:00"  -> "2026-12-01T08:30"   (untuk form)
 * Format bisa diganti, mis. 'Y-m-d' untuk tanggal saja.
 */
function waktu_utc_ke_lokal($teks, $format = 'Y-m-d\TH:i') {
    $dt = waktu_parse($teks, 'UTC');
    if (!$dt) return null;
    return $dt->setTimezone(zona_ujian())->format($format);
}

/**
 * Epoch (detik) dari timestamp database. Timestamp tanpa zona dianggap UTC
 * — BUKAN zona server — supaya perbandingan time() tidak meleset.
 */
function waktu_epoch($teks) {
    $dt = waktu_parse($teks, 'UTC');
    return $dt ? $dt->getTimestamp() : 0;
}
