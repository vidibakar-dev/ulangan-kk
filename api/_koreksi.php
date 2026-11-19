<?php
// koreksi bersama: hitung nilai dari kunci (dipakai api/ujian.php & api/ruang.php).

function hitung_dari_kunci($ulanganid, $userid) {
  $semua = sb_ambil('soal', 'ulanganid=eq.' . (int) $ulanganid . '&select=soalid,tipe_soal,bobot');
  if (!is_array($semua)) {
    // migrasi bobot belum jalan: ulangi tanpa kolom itu (bobot = 1).
    $semua = sb_ambil('soal', 'ulanganid=eq.' . (int) $ulanganid . '&select=soalid,tipe_soal');
  }
  $semua = $semua ?? [];
  $tipeSoal = [];
  $ids = [];
  $bobotSoal = [];
  $totalBobot = 0;
  foreach ($semua as $s) {
    $sid = (int) $s['soalid'];
    $ids[] = $sid;
    $tipeSoal[$sid] = $s['tipe_soal'] ?? 'pilihan ganda';
    $b = max(1, (int) ($s['bobot'] ?? 1));
    $bobotSoal[$sid] = $b;
    $totalBobot += $b;
  }
  if (!$ids) return ['nilai' => 0, 'benar' => 0, 'salah' => 0, 'kosong' => 0, 'menunggu_koreksi' => 0];
  $daftar = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $ids) . ')&select=soalid,pilihan,isi_jawaban,benar') ?? [];
  $opsiSoal = [];
  foreach ($daftar as $d) { $opsiSoal[(int) $d['soalid']][] = $d; }
  $jawab = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . (int) $ulanganid . '&userid=eq.' . (int) $userid . '&select=soalid,pilihan,nilai_koreksi') ?? [];
  $benar = 0;
  $dijawab = 0;
  $dijawabNonEsai = 0;
  $nilaiBobot = 0.0;
  $menunggu = 0;
  foreach ($jawab as $j) {
    $sid = (int) $j['soalid'];
    if (!isset($tipeSoal[$sid])) continue;
    $dijawab++;
    if (($tipeSoal[$sid] ?? '') === 'essay') {
      // essay: porsi dari koreksi guru (0-100 -> 0-1); belum dikoreksi = 0.
      if ($j['nilai_koreksi'] !== null && $j['nilai_koreksi'] !== '') {
        $nilaiBobot += $bobotSoal[$sid] * (max(0.0, min(100.0, (float) $j['nilai_koreksi'])) / 100.0);
      } else {
        $menunggu++;
      }
      continue;
    }
    $dijawabNonEsai++;
    if (cocok_jawaban($tipeSoal[$sid], $j['pilihan'], $opsiSoal[$sid] ?? [])) {
      $benar++;
      $nilaiBobot += $bobotSoal[$sid];
    }
  }
  $total = count($ids);
  return [
    'nilai' => $totalBobot > 0 ? (int) round(($nilaiBobot / $totalBobot) * 100) : 0,
    'benar' => $benar,
    'salah' => max(0, $dijawabNonEsai - $benar),
    'kosong' => max(0, $total - $dijawab),
    'menunggu_koreksi' => $menunggu,
  ];
}
