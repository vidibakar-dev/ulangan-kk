<?php
// api untuk halaman hasil. dipanggil js pakai fetch.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';
$ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
if (!$ulanganid) {
  echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
  exit;
}

if ($aksi === 'info') {
  $r = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=nama_ujian,mapel(nama_mapel),kkm');
  if (!is_array($r) || !$r) {
    // migrasi kolom kkm belum jalan: ulangi tanpa kolom itu.
    $r = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=nama_ujian,mapel(nama_mapel)');
  }
  if (!$r) {
    echo json_encode(['ok' => false, 'pesan' => 'ulangan tidak ketemu']);
    exit;
  }
  echo json_encode(['ok' => true, 'data' => [
    'nama_ujian' => $r[0]['nama_ujian'],
    'nama_mapel' => $r[0]['mapel']['nama_mapel'] ?? '-',
    'kkm' => isset($r[0]['kkm']) ? (int) $r[0]['kkm'] : 75,
  ]]);
  exit;
}

if ($aksi === 'daftar') {
  if (($_SESSION['peran'] ?? '') !== 'guru') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']);
    exit;
  }
  $uInfo = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=kkm');
  $kkm = 75;
  if (is_array($uInfo) && $uInfo && isset($uInfo[0]['kkm'])) {
    $kkm = max(0, min(100, (int) $uInfo[0]['kkm']));
  }
  // hanya yang selesai — baris 'berlangsung' (sedang ujian) belum jadi hasil.
  $r = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&status=eq.selesai&select=*,users(nama,kelas)') ?? [];
  $stat = statistik_ujian($ulanganid);
  $keluar = [];
  foreach ($r as $p) {
    $uid = (int) $p['userid'];
    $hitung = $stat['siswa'][$uid] ?? ['benar' => null, 'salah' => null, 'kosong' => null];
    $keluar[] = [
      'pengerjaanid' => $p['pengerjaanid'],
      'userid' => $p['userid'],
      'waktuselesai' => $p['waktu_selesai'] ?? $p['waktuselesai'] ?? null,
      'nilai' => $p['nilai'],
      'status' => $p['status'],
      'lulus' => (int) $p['nilai'] >= $kkm,
      'nama' => $p['users']['nama'] ?? null,
      'kelas' => $p['users']['kelas'] ?? null,
      'benar' => $hitung['benar'],
      'salah' => $hitung['salah'],
      'kosong' => $hitung['kosong'],
    ];
  }
  echo json_encode(['ok' => true, 'data' => $keluar, 'kkm' => $kkm]);
  exit;
}

if ($aksi === 'analitik') {
  if (($_SESSION['peran'] ?? '') !== 'guru') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']);
    exit;
  }
  $stat = statistik_ujian($ulanganid);
  if ($stat === null) {
    echo json_encode(['ok' => true, 'ada_data' => false]);
    exit;
  }
  echo json_encode(['ok' => true, 'ada_data' => true, 'data' => $stat]);
  exit;
}

// pantau live: siapa sedang mengerjakan (baris 'berlangsung') + ringkasan jumlah.
if ($aksi === 'pantau') {
  if (($_SESSION['peran'] ?? '') !== 'guru') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']);
    exit;
  }
  $jumlahSoalBaris = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=soalid');
  $jumlahSoal = is_array($jumlahSoalBaris) ? count($jumlahSoalBaris) : 0;

  $kerja = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&select=pengerjaanid,userid,status,waktu_mulai,nilai') ?? [];
  $jawab = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . $ulanganid . '&select=userid,soalid') ?? [];

  $terjawabPerUser = [];
  foreach ($jawab as $j) {
    $terjawabPerUser[(int) $j['userid']][(int) $j['soalid']] = true;
  }

  $berlangsung = [];
  $selesai = 0;
  foreach ($kerja as $k) {
    $uid = (int) $k['userid'];
    if (($k['status'] ?? '') === 'selesai') {
      $selesai++;
      continue;
    }
    $berlangsung[] = [
      'userid' => $uid,
      'waktu_mulai' => $k['waktu_mulai'] ?? null,
      'terjawab' => isset($terjawabPerUser[$uid]) ? count($terjawabPerUser[$uid]) : 0,
    ];
  }

  // patokan "belum": semua siswa (peran siswa) di sistem.
  $totalBaris = sb_ambil('users', 'peran=eq.siswa&select=userid');
  $totalSiswa = is_array($totalBaris) ? count($totalBaris) : 0;

  if ($berlangsung) {
    $idsB = [];
    foreach ($berlangsung as $b) { $idsB[] = $b['userid']; }
    $pengguna = sb_ambil('users', 'userid=in.(' . implode(',', $idsB) . ')&select=userid,nama,kelas') ?? [];
    $petaNama = [];
    foreach ($pengguna as $u) { $petaNama[(int) $u['userid']] = $u; }
    foreach ($berlangsung as &$b) {
      $u = $petaNama[$b['userid']] ?? null;
      $b['nama'] = $u['nama'] ?? null;
      $b['kelas'] = $u['kelas'] ?? null;
    }
    unset($b);
  }

  echo json_encode([
    'ok' => true,
    'jumlah_soal' => $jumlahSoal,
    'berlangsung' => $berlangsung,
    'selesai' => $selesai,
    'belum' => max(0, $totalSiswa - $selesai - count($berlangsung)),
    'total_siswa' => $totalSiswa,
  ]);
  exit;
}

function statistik_ujian($ulanganid) {
  $semua = sb_ambil('soal', 'ulanganid=eq.' . (int) $ulanganid . '&select=soalid,nomor_soal,pertanyaan,tipe_soal&order=nomor_soal');
  if (!is_array($semua) || !$semua) return null;
  $ids = [];
  $tipeSoal = [];
  foreach ($semua as $s) {
    $sid = (int) $s['soalid'];
    $ids[] = $sid;
    $tipeSoal[$sid] = $s['tipe_soal'] ?? 'pilihan ganda';
  }

  $daftarOpsi = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $ids) . ')&select=soalid,pilihan,isi_jawaban,benar&order=pilihan') ?? [];
  $opsiSoal = [];
  $petaKunci = [];
  foreach ($daftarOpsi as $d) {
    $sid = (int) $d['soalid'];
    $opsiSoal[$sid][] = $d;
    if (!empty($d['benar'])) $petaKunci[$sid] = (string) $d['pilihan'];
  }

  $jawab = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . (int) $ulanganid . '&select=userid,soalid,pilihan,detik') ?? [];
  $kerja = sb_ambil('pengerjaan', 'ulanganid=eq.' . (int) $ulanganid . '&status=eq.selesai&select=userid,nilai,status') ?? [];
  // jawaban autosave milik siswa yang belum selesai tidak ikut analitik.
  $selesaiSet = [];
  foreach ($kerja as $k) { $selesaiSet[(int) $k['userid']] = true; }
  $jawab = array_values(array_filter($jawab, fn($j) => isset($selesaiSet[(int) $j['userid']])));
  $namaPengguna = [];
  if ($kerja || $jawab) {
    $idUnik = [];
    foreach ($kerja as $k) { $idUnik[(int) $k['userid']] = true; }
    foreach ($jawab as $j) { $idUnik[(int) $j['userid']] = true; }
    if ($idUnik) {
      $pengguna = sb_ambil('users', 'userid=in.(' . implode(',', array_keys($idUnik)) . ')&select=userid,nama,kelas') ?? [];
      foreach ($pengguna as $u) { $namaPengguna[(int) $u['userid']] = $u; }
    }
  }

  // petakan jawaban per siswa per soal
  $perSiswaJawab = [];
  foreach ($jawab as $j) {
    $perSiswaJawab[(int) $j['userid']][(int) $j['soalid']] = $j;
  }

  $siswa = [];
  $nilaiSemua = [];
  foreach ($kerja as $k) {
    $uid = (int) $k['userid'];
    $benar = 0;
    $dijawab = 0;
    foreach ($ids as $sid) {
      if (!isset($perSiswaJawab[$uid][$sid])) continue;
      $dijawab++;
      if (cocok_jawaban($tipeSoal[$sid], $perSiswaJawab[$uid][$sid]['pilihan'], $opsiSoal[$sid] ?? [])) $benar++;
    }
    $salah = max(0, $dijawab - $benar);
    $kosong = max(0, count($ids) - $dijawab);
    $siswa[$uid] = [
      'userid' => $uid,
      'nama' => $namaPengguna[$uid]['nama'] ?? 'Siswa',
      'kelas' => $namaPengguna[$uid]['kelas'] ?? '-',
      'nilai' => $k['nilai'],
      'status' => $k['status'] ?? null,
      'benar' => $benar,
      'salah' => $salah,
      'kosong' => $kosong,
    ];
    if ($k['nilai'] !== null) $nilaiSemua[] = (int) $k['nilai'];
  }

  $perSoal = [];
  foreach ($semua as $s) {
    $sid = (int) $s['soalid'];
    $tipe = $tipeSoal[$sid];
    $distribusi = [];
    foreach (($opsiSoal[$sid] ?? []) as $o) {
      $distribusi[(string) $o['pilihan']] = [
        'pilihan' => (string) $o['pilihan'],
        'isi' => $o['isi_jawaban'] ?? '',
        'dipilih' => 0,
        'kunci' => !empty($o['benar']),
      ];
    }
    // isian: distribusi dari jawaban siswa yang dinormalkan.
    $distribusiIsian = [];
    $b = 0;
    $detikTotal = 0;
    $detikN = 0;
    foreach ($perSiswaJawab as $uid => $peta) {
      if (!isset($peta[$sid])) continue;
      $mentah = $peta[$sid]['pilihan'];
      if ($tipe === 'isian') {
        $norm = normal_teks($mentah);
        if ($norm !== '') {
          if (!isset($distribusiIsian[$norm])) {
            $distribusiIsian[$norm] = ['pilihan' => (string) $mentah, 'isi' => (string) $mentah, 'dipilih' => 0, 'kunci' => false];
          }
          $distribusiIsian[$norm]['dipilih']++;
        }
      } else {
        $pil = (string) (is_array($mentah) ? '' : $mentah);
        if ($tipe === 'kompleks') {
          $pecah = json_decode((string) $mentah, true);
          if (is_array($pecah)) {
            foreach ($pecah as $satu) {
              $satu = (string) $satu;
              if (isset($distribusi[$satu])) $distribusi[$satu]['dipilih']++;
            }
          }
        } elseif (isset($distribusi[$pil])) {
          $distribusi[$pil]['dipilih']++;
        }
      }
      if (cocok_jawaban($tipe, $mentah, $opsiSoal[$sid] ?? [])) $b++;
      if (isset($peta[$sid]['detik']) && $peta[$sid]['detik'] !== null) {
        $detikTotal += max(0, (int) $peta[$sid]['detik']);
        $detikN++;
      }
    }
    if ($tipe === 'isian') {
      // tandai varian yang diterima sebagai kunci, urut terbanyak dulu (maks 8).
      foreach ($distribusiIsian as $norm => &$d) {
        foreach (($opsiSoal[$sid] ?? []) as $o) {
          if (!empty($o['benar']) && normal_teks($o['isi_jawaban'] ?? '') === $norm) { $d['kunci'] = true; break; }
        }
      }
      unset($d);
      uasort($distribusiIsian, function ($a, $b) { return $b['dipilih'] <=> $a['dipilih']; });
      $distribusi = array_slice($distribusiIsian, 0, 8);
    }
    $pesertaSoal = 0;
    foreach ($perSiswaJawab as $peta) { if (isset($peta[$sid])) $pesertaSoal++; }
    // pengecoh terbanyak = opsi salah paling banyak dipilih
    $pengecoh = null;
    foreach ($distribusi as $pil => $d) {
      if ($d['kunci']) continue;
      if ($pengecoh === null || $d['dipilih'] > $pengecoh['dipilih']) $pengecoh = $d;
    }
    if ($pengecoh !== null && $pengecoh['dipilih'] <= 0) $pengecoh = null;
    $perSoal[] = [
      'soalid' => $sid,
      'nomor' => $s['nomor_soal'] ?? null,
      'tipe' => $tipe,
      'pertanyaan' => $s['pertanyaan'] ?? '',
      'benar' => $b,
      'peserta' => $pesertaSoal,
      'pct_benar' => $pesertaSoal > 0 ? (int) round(($b / $pesertaSoal) * 100) : null,
      'avg_detik' => $detikN > 0 ? (int) round($detikTotal / $detikN) : null,
      'opsi' => array_values($distribusi),
      'pengecoh_top' => $pengecoh,
    ];
  }

  // urut tersulit dulu (pct terkecil)
  usort($perSoal, function ($a, $b) {
    $pa = $a['pct_benar'] === null ? 101 : $a['pct_benar'];
    $pb = $b['pct_benar'] === null ? 101 : $b['pct_benar'];
    return $pa <=> $pb;
  });

  $n = count($nilaiSemua);
  return [
    'n_peserta' => count($siswa),
    'rata2' => $n > 0 ? (int) round(array_sum($nilaiSemua) / $n) : null,
    'tertinggi' => $n > 0 ? max($nilaiSemua) : null,
    'terendah' => $n > 0 ? min($nilaiSemua) : null,
    'siswa' => $siswa,
    'soal' => $perSoal,
  ];
}

if ($aksi === 'saya') {
  $userid = (int) $_SESSION['userid'];
  $r = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&status=eq.selesai&select=*,users(nama,kelas)') ?? [];
  if (!$r) {
    echo json_encode(['ok' => true, 'data' => null]);
    exit;
  }
  $p = $r[0];
  echo json_encode(['ok' => true, 'data' => [
    'nilai' => $p['nilai'],
    'poin' => $p['poin'] ?? null,
    'status' => $p['status'],
    'waktuselesai' => $p['waktu_selesai'] ?? $p['waktuselesai'] ?? null,
    'nama' => $p['users']['nama'] ?? null,
    'kelas' => $p['users']['kelas'] ?? null,
    'essay' => essay_siswa($ulanganid, $userid),
  ]]);
  exit;
}

if ($aksi === 'review') {
  $userid = (int) $_SESSION['userid'];
  $barisUlangan = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=buka_pembahasan');
  $dibuka = is_array($barisUlangan) && $barisUlangan && !empty($barisUlangan[0]['buka_pembahasan']);
  $mengerjakan = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&status=eq.selesai&select=pengerjaanid');
  if (!$dibuka || !$mengerjakan) {
    echo json_encode(['ok' => true, 'dibuka' => false, 'soal' => []]);
    exit;
  }
  $semua = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=soalid,nomor_soal,pertanyaan,gambar,tipe_soal&order=nomor_soal') ?? [];
  $ids = [];
  foreach ($semua as $s) { $ids[] = (int) $s['soalid']; }
  $opsi = [];
  $jawabSiswa = [];
  if ($ids) {
    $daftar = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $ids) . ')&select=soalid,pilihan,isi_jawaban,benar&order=pilihan') ?? [];
    foreach ($daftar as $d) { $opsi[(int) $d['soalid']][] = $d; }
    $jawab = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&select=soalid,pilihan') ?? [];
    foreach ($jawab as $j) { $jawabSiswa[(int) $j['soalid']] = (string) $j['pilihan']; }
  }
  $keluar = [];
  foreach ($semua as $s) {
    $sid = (int) $s['soalid'];
    $keluar[] = [
      'soalid' => $sid,
      'nomor' => $s['nomor_soal'] ?? null,
      'tipe' => $s['tipe_soal'] ?? 'pilihan ganda',
      'pertanyaan' => $s['pertanyaan'] ?? '',
      'gambar' => $s['gambar'] ?? null,
      'opsi' => $opsi[$sid] ?? [],
      'jawaban_siswa' => $jawabSiswa[$sid] ?? null,
    ];
  }
  echo json_encode(['ok' => true, 'dibuka' => true, 'soal' => $keluar]);
  exit;
}

if ($aksi === 'koreksi-daftar') {
  if (($_SESSION['peran'] ?? '') !== 'guru') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']);
    exit;
  }
  $soalEssay = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&tipe_soal=eq.essay&select=soalid,nomor_soal,pertanyaan&order=nomor_soal') ?? [];
  if (!$soalEssay) {
    echo json_encode(['ok' => true, 'ada_essay' => false, 'soal' => [], 'siswa' => []]);
    exit;
  }
  $ids = [];
  $petaSoal = [];
  foreach ($soalEssay as $s) {
    $sid = (int) $s['soalid'];
    $ids[] = $sid;
    $petaSoal[$sid] = ['soalid' => $sid, 'nomor' => $s['nomor_soal'] ?? null, 'pertanyaan' => $s['pertanyaan'] ?? ''];
  }
  $jawab = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . $ulanganid . '&soalid=in.(' . implode(',', $ids) . ')&select=userid,soalid,isi_teks,nilai_koreksi,komentar_guru') ?? [];
  $kerja = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&status=eq.selesai&select=userid,nilai') ?? [];
  // hanya siswa selesai yang masuk daftar koreksi (jawaban autosave berjalan tidak ikut).
  $kerjaSet = [];
  foreach ($kerja as $k) { $kerjaSet[(int) $k['userid']] = true; }
  $jawab = array_values(array_filter($jawab, fn($j) => isset($kerjaSet[(int) $j['userid']])));
  $idUnik = [];
  foreach ($jawab as $j) { $idUnik[(int) $j['userid']] = true; }
  foreach ($kerja as $k) { $idUnik[(int) $k['userid']] = true; }
  $namaPengguna = [];
  $nilaiPengerjaan = [];
  foreach ($kerja as $k) { $nilaiPengerjaan[(int) $k['userid']] = $k['nilai'] ?? null; }
  if ($idUnik) {
    $pengguna = sb_ambil('users', 'userid=in.(' . implode(',', array_keys($idUnik)) . ')&select=userid,nama,kelas') ?? [];
    foreach ($pengguna as $u) { $namaPengguna[(int) $u['userid']] = $u; }
  }
  $perSiswa = [];
  foreach ($jawab as $j) {
    $uid = (int) $j['userid'];
    if (!isset($perSiswa[$uid])) {
      $perSiswa[$uid] = [
        'userid' => $uid,
        'nama' => $namaPengguna[$uid]['nama'] ?? 'Siswa',
        'kelas' => $namaPengguna[$uid]['kelas'] ?? '-',
        'nilai_ujian' => $nilaiPengerjaan[$uid] ?? null,
        'jawaban' => [],
      ];
    }
    $sid = (int) $j['soalid'];
    $perSiswa[$uid]['jawaban'][] = [
      'soalid' => $sid,
      'teks' => (string) ($j['isi_teks'] ?? ''),
      'nilai_koreksi' => $j['nilai_koreksi'] !== null && $j['nilai_koreksi'] !== '' ? (float) $j['nilai_koreksi'] : null,
      'komentar_guru' => (string) ($j['komentar_guru'] ?? ''),
    ];
  }
  ksort($perSiswa);
  echo json_encode(['ok' => true, 'ada_essay' => true, 'soal' => array_values($petaSoal), 'siswa' => array_values($perSiswa)]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);

// daftar essay milik satu siswa (untuk kartu hasil).
function essay_siswa($ulanganid, $userid) {
  $soalEssay = sb_ambil('soal', 'ulanganid=eq.' . (int) $ulanganid . '&tipe_soal=eq.essay&select=soalid,nomor_soal,pertanyaan&order=nomor_soal') ?? [];
  if (!$soalEssay) return [];
  $ids = [];
  foreach ($soalEssay as $s) { $ids[] = (int) $s['soalid']; }
  $jawab = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . (int) $ulanganid . '&userid=eq.' . (int) $userid . '&soalid=in.(' . implode(',', $ids) . ')&select=soalid,isi_teks,nilai_koreksi,komentar_guru') ?? [];
  $peta = [];
  foreach ($jawab as $j) { $peta[(int) $j['soalid']] = $j; }
  $keluar = [];
  foreach ($soalEssay as $s) {
    $sid = (int) $s['soalid'];
    $j = $peta[$sid] ?? null;
    $nk = $j && $j['nilai_koreksi'] !== null && $j['nilai_koreksi'] !== '' ? (float) $j['nilai_koreksi'] : null;
    $keluar[] = [
      'soalid' => $sid,
      'nomor' => $s['nomor_soal'] ?? null,
      'pertanyaan' => $s['pertanyaan'] ?? '',
      'teks' => $j ? (string) ($j['isi_teks'] ?? '') : '',
      'sudah_dikoreksi' => $nk !== null,
      'nilai_koreksi' => $nk,
      'komentar_guru' => $j ? (string) ($j['komentar_guru'] ?? '') : '',
    ];
  }
  return $keluar;
}
