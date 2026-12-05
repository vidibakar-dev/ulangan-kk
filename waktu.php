<?php
if (!defined('ZONA_UJIAN')) {
    $zona = getenv('ZONA_UJIAN');
    if (!is_string($zona) || !in_array($zona, timezone_identifiers_list(), true)) {
        $zona = 'Asia/Jakarta';
    }
    define('ZONA_UJIAN', $zona);
}
function zona_ujian() {
    static $tz = null;
    if ($tz === null) {
        $tz = new DateTimeZone(ZONA_UJIAN);
    }
    return $tz;
}
function waktu_parse($teks, $zonaBawaan = 'UTC') {
    $t = trim((string) $teks);
    if ($t === '') return null;
    try {
        $zona = new DateTimeZone($zonaBawaan);
        return new DateTimeImmutable($t, $zona);
    } catch (Exception $e) {
        return null;
    }
}
function waktu_lokal_ke_utc($teks) {
    $dt = waktu_parse($teks, ZONA_UJIAN);
    if (!$dt) return null;
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sP');
}
function waktu_utc_ke_lokal($teks, $format = 'Y-m-d\TH:i') {
    $dt = waktu_parse($teks, 'UTC');
    if (!$dt) return null;
    return $dt->setTimezone(zona_ujian())->format($format);
}
function waktu_epoch($teks) {
    $dt = waktu_parse($teks, 'UTC');
    return $dt ? $dt->getTimestamp() : 0;
}
