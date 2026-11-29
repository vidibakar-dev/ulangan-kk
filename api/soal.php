<?php
// api untuk halaman soal (tambah/edit). dipanggil js pakai fetch.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';

function gagal($pesan) {
  echo json_encode(['ok' => false, 'pesan' => $pesan]);
  exit;
}

if (empty($_SESSION['userid'])) {
  gagal('belum login');
}

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'template-csv') {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="template-soal-ujianku.csv"');
  echo "pertanyaan,tipe,jawaban_a,jawaban_b,jawaban_c,jawaban_d,kunci\n";
  echo "\"Ibu kota Indonesia?\",pilihan ganda,Jakarta,Bandung,Surabaya,Medan,A\n";
  echo "\"2+2 lebih dari 3?\",bs,,,,,Benar\n";
  echo "\"Sebutkan ibukota provinsi\",isian,,,,,\"Jakarta;Bandung;Surabaya\"\n";
  echo "\"Jelaskan fotosintesis\",essay,,,,,\n";
  echo "\"Pilih yang termasuk bilangan prima\",kompleks,2,3,4,5,\"A,B\"\n";
  exit;
}

if ($aksi === 'impor') {
  if (($_SESSION['peran'] ?? '') !== 'guru') gagal('hanya guru');
  $ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
  if (!$ulanganid) gagal('ulanganid kosong');
  if (empty($_FILES['berkas']) || $_FILES['berkas']['error'] !== UPLOAD_ERR_OK) gagal('berkas belum dipilih');
  if ($_FILES['berkas']['size'] > 1024 * 1024) gagal('berkas terlalu besar (maks 1 MB)');

  $isi = file($_FILES['berkas']['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if (!$isi || count($isi) < 2) gagal('berkas kosong atau belum ada baris soal');

  // deteksi pemisah dari baris judul
  $judul = trim((string) $isi[0]);
  $pakaiTitikKoma = (strpos($judul, ';') !== false && strpos($judul, ',') === false);
  $pemisah = $pakaiTitikKoma ? ';' : ',';

  $kolom = array_map(fn($k) => strtolower(trim($k, " \t\n\r\0\x0B\"")), str_getcsv($judul, $pemisah));
  $wajib = ['pertanyaan', 'tipe'];
  foreach ($wajib as $w) {
    if (!in_array($w, $kolom, true)) gagal('baris judul harus memuat kolom: pertanyaan,tipe,...');
  }
  $idx = array_flip($kolom);
  $ambil = function ($baris, $nama) use ($idx, $pemisah) {
    $i = $idx[$nama] ?? -1;
    if ($i < 0 || !isset($baris[$i])) return '';
    return trim((string) $baris[$i]);
  };

  $tipeValid = ['pilihan ganda', 'kompleks', 'isian', 'bs', 'essay'];
  $max = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=nomor_soal&order=nomor_soal.desc&limit=1');
  $nomor = ($max ? (int) $max[0]['nomor_soal'] : 0);

  $masuk = 0;
  $gagal = [];
  $totalBaris = count($isi);
  if ($totalBaris > 101) gagal('maksimal 100 soal per impor');

  for ($b = 1; $b < $totalBaris; $b++) {
    $baris = str_getcsv($isi[$b], $pemisah);
    $nomorBaris = $b + 1;
    $tanya = $ambil($baris, 'pertanyaan');
    if ($tanya === '') { $gagal[] = "baris $nomorBaris: pertanyaan kosong, dilewati"; continue; }
    $tipe = strtolower($ambil($baris, 'tipe'));
    if (!in_array($tipe, $tipeValid, true)) { $gagal[] = "baris $nomorBaris: tipe '$tipe' tidak dikenal, dilewati"; continue; }

    $opsi = [
      'A' => $ambil($baris, 'jawaban_a'),
      'B' => $ambil($baris, 'jawaban_b'),
      'C' => $ambil($baris, 'jawaban_c'),
      'D' => $ambil($baris, 'jawaban_d'),
    ];
    $kunci = $ambil($baris, 'kunci');
    $jawabanRows = [];

    if ($tipe === 'pilihan ganda' || $tipe === 'kompleks') {
      $terisi = array_filter($opsi);
      if (!$terisi) { $gagal[] = "baris $nomorBaris: pilihan jawaban kosong, dilewati"; continue; }
      $hurufKunci = array_map('strtoupper', array_filter(array_map('trim', explode(',', str_replace([';', ' '], ',', $kunci)))));
      if (!$hurufKunci) { $gagal[] = "baris $nomorBaris: kunci jawaban kosong, dilewati"; continue; }
      foreach ($hurufKunci as $hk) {
        if (!isset($opsi[$hk]) || $opsi[$hk] === '') { $gagal[] = "baris $nomorBaris: kunci '$hk' tidak menunjuk pilihan terisi, dilewati"; continue 2; }
      }
      if ($tipe === 'pilihan ganda' && count($hurufKunci) !== 1) { $gagal[] = "baris $nomorBaris: pilihan ganda harus 1 kunci, dilewati"; continue; }
      if ($tipe === 'kompleks' && count($hurufKunci) < 2) { $gagal[] = "baris $nomorBaris: kompleks butuh minimal 2 kunci, dilewati"; continue; }
      foreach ($terisi as $hk => $isiOpsi) {
        $jawabanRows[] = ['pilihan' => $hk, 'isi_jawaban' => $isiOpsi, 'benar' => in_array($hk, $hurufKunci, true)];
      }
    } elseif ($tipe === 'isian') {
      $kunciIsian = $kunci !== '' ? explode(';', $kunci) : [];
      if (!$kunciIsian) { $gagal[] = "baris $nomorBaris: kunci isian kosong, dilewati"; continue; }
      foreach ($kunciIsian as $ki) {
        $ki = trim($ki);
        if ($ki === '') continue;
        if (strlen($ki) > 200) { $gagal[] = "baris $nomorBaris: kunci isian terlalu panjang, dilewati"; continue 2; }
        $jawabanRows[] = ['pilihan' => '', 'isi_jawaban' => $ki, 'benar' => true];
      }
    } elseif ($tipe === 'bs') {
      $kunciBs = ucfirst(strtolower($kunci));
      if (!in_array($kunciBs, ['Benar', 'Salah'], true)) { $gagal[] = "baris $nomorBaris: kunci bs harus Benar/Salah, dilewati"; continue; }
      $jawabanRows = [
        ['pilihan' => 'B', 'isi_jawaban' => 'Benar', 'benar' => $kunciBs === 'Benar'],
        ['pilihan' => 'S', 'isi_jawaban' => 'Salah', 'benar' => $kunciBs === 'Salah'],
      ];
    }
    // essay: tanpa baris jawaban

    $nomor++;
    $baru = sb_tambah('soal', [
      'ulanganid' => $ulanganid,
      'pertanyaan' => $tanya,
      'tipe_soal' => $tipe,
      'nomor_soal' => $nomor,
    ]);
    if (!$baru) { $gagal[] = "baris $nomorBaris: gagal simpan ke database"; $nomor--; continue; }
    if ($jawabanRows) {
      $sid = (int) $baru[0]['soalid'];
      foreach ($jawabanRows as &$jr) { $jr['soalid'] = $sid; }
      unset($jr);
      if (sb_tambah('jawaban', $jawabanRows) === null) $gagal[] = "baris $nomorBaris: soal masuk tapi jawaban gagal";
    }
    $masuk++;
  }

  echo json_encode(['ok' => true, 'masuk' => $masuk, 'gagal' => $gagal]);
  exit;
}


if ($aksi === 'ambil') {
  $soalid = (int) ($_REQUEST['soalid'] ?? 0);
  if (!$soalid) gagal('soalid kosong');
  $r = sb_ambil('soal', 'soalid=eq.' . $soalid . '&select=soalid,ulanganid,pertanyaan,tipe_soal,nomor_soal,gambar,bobot');
  if (!is_array($r)) {
    // migrasi kolom bobot belum jalan: ulangi tanpa kolom itu.
    $r = sb_ambil('soal', 'soalid=eq.' . $soalid . '&select=soalid,ulanganid,pertanyaan,tipe_soal,nomor_soal,gambar');
  }
  if (!$r) gagal('soal tidak ketemu');
  $jawaban = sb_ambil('jawaban', 'soalid=eq.' . $soalid . '&select=jawabanid,soalid,pilihan,isi_jawaban,benar&order=pilihan') ?? [];
  echo json_encode(['ok' => true, 'soal' => $r[0], 'jawaban' => $jawaban]);
  exit;
}

if ($aksi === 'simpan') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $soalid = (int) ($masuk['soalid'] ?? 0);
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $tipe = $masuk['tipe_soal'] ?? '';
  $tanya = trim($masuk['pertanyaan'] ?? '');
  if (!$soalid && !$ulanganid) gagal('ulanganid kosong');
  if ($tanya === '') gagal('pertanyaan kosong');
  $tipeValid = ['pilihan ganda', 'kompleks', 'isian', 'bs', 'essay', 'matching', 'urutkan'];
  if (!in_array($tipe, $tipeValid, true)) gagal('tipe salah');

  // foto soal: kosong/null berarti tidak pakai foto.
  $ada_gambar = array_key_exists('gambar', $masuk);
  $gambar = null;
  if ($ada_gambar) {
    $g = trim((string) $masuk['gambar']);
    $boleh = $g === ''
      || preg_match('#^api/gambar\.php\?f=soal-foto/soal/[A-Za-z0-9._-]+\.(?:jpg|png|webp|gif)$#', $g)
      || filter_var($g, FILTER_VALIDATE_URL) !== false;
    $gambar = ($boleh && $g !== '') ? $g : null;
    $ada_gambar = true;
  }

  $masuk_jawaban = [];
  // bobot soal (default 1): porsi nilai terhadap nilai akhir.
  $bobot = max(1, min(100, (int) ($masuk['bobot'] ?? 1)));
  // kolom bobot butuh migrasi tambah-bobot-kkm.sql — probe sekali.
  $adaKolomBobot = is_array(sb_ambil('soal', 'select=bobot&limit=1'));
  if (!$adaKolomBobot && $bobot > 1) {
    gagal('jalankan migrasi tambah-bobot-kkm.sql dulu (kolom bobot belum ada)');
  }
  if ($tipe === 'pilihan ganda' || $tipe === 'kompleks') {
    foreach ($masuk['jawaban'] ?? [] as $j) {
      if (trim($j['isi_jawaban'] ?? '') === '') gagal('ada pilihan kosong');
      $pil = trim((string) ($j['pilihan'] ?? ''));
      if ($pil === '' || strlen($pil) > 5) gagal('label pilihan salah');
      $masuk_jawaban[] = [
        'pilihan' => $pil,
        'isi_jawaban' => $j['isi_jawaban'],
        'benar' => !empty($j['benar']),
      ];
    }
    if (!$masuk_jawaban) gagal('jawaban kosong');
    $nBenar = 0;
    foreach ($masuk_jawaban as $mj) { if ($mj['benar']) $nBenar++; }
    if ($tipe === 'pilihan ganda' && $nBenar !== 1) gagal('pilihan ganda harus punya tepat 1 kunci');
    if ($tipe === 'kompleks' && $nBenar < 2) gagal('kompleks butuh minimal 2 kunci jawaban');
  }

  if ($tipe === 'matching') {
    // klien kirim: jawaban = [{kiri, kanan}]; disimpan per pasangan:
    // pilihan = label kiri ("1".."6"), isi_jawaban = JSON {"k","b"}, benar = true.
    $no = 0;
    foreach ($masuk['jawaban'] ?? [] as $j) {
      $kiri = trim((string) ($j['kiri'] ?? ''));
      $kanan = trim((string) ($j['kanan'] ?? ''));
      if ($kiri === '' && $kanan === '') continue;
      if ($kiri === '' || $kanan === '') gagal('setiap pasangan harus terisi kiri dan kanan');
      if (strlen($kiri) > 300 || strlen($kanan) > 300) gagal('teks pasangan terlalu panjang (maks 300)');
      $no++;
      if ($no > 6) gagal('matching maksimal 6 pasangan');
      $masuk_jawaban[] = [
        'pilihan' => (string) $no,
        'isi_jawaban' => json_encode(['k' => $kiri, 'b' => $kanan], JSON_UNESCAPED_UNICODE),
        'benar' => true,
      ];
    }
    if (count($masuk_jawaban) < 2) gagal('matching butuh minimal 2 pasangan');
  }

  if ($tipe === 'urutkan') {
    // klien kirim: jawaban = [teks item...] (urutan = posisi benar).
    // disimpan: pilihan = posisi ("1".."n"), isi_jawaban = teks item, benar = true.
    $no = 0;
    foreach (($masuk['jawaban'] ?? []) as $j) {
      $isi = is_string($j) ? trim($j) : trim((string) ($j['isi_jawaban'] ?? ''));
      if ($isi === '') continue;
      if (strlen($isi) > 300) gagal('item urutkan terlalu panjang (maks 300)');
      $no++;
      if ($no > 8) gagal('urutkan maksimal 8 item');
      $masuk_jawaban[] = [
        'pilihan' => (string) $no,
        'isi_jawaban' => $isi,
        'benar' => true,
      ];
    }
    if (count($masuk_jawaban) < 2) gagal('urutkan butuh minimal 2 item');
  }

  if ($tipe === 'isian') {
    foreach ($masuk['jawaban'] ?? [] as $j) {
      $isi = trim((string) ($j['isi_jawaban'] ?? ''));
      if ($isi === '') continue;
      if (strlen($isi) > 200) gagal('jawaban isian terlalu panjang');
      $masuk_jawaban[] = ['pilihan' => '', 'isi_jawaban' => $isi, 'benar' => true];
      if (count($masuk_jawaban) >= 10) break;
    }
    if (!$masuk_jawaban) gagal('jawaban isian kosong');
  }

  if ($tipe === 'bs') {
    $kunci = trim((string) ($masuk['kunci'] ?? ''));
    if ($kunci !== 'Benar' && $kunci !== 'Salah') gagal('kunci benar-salah salah');
    // pilihan satu huruf (kolom pilihan char(1)): B = Benar, S = Salah.
    $masuk_jawaban = [
      ['pilihan' => 'B', 'isi_jawaban' => 'Benar', 'benar' => $kunci === 'Benar'],
      ['pilihan' => 'S', 'isi_jawaban' => 'Salah', 'benar' => $kunci === 'Salah'],
    ];
  }

  if ($soalid) {
    $ubah = ['pertanyaan' => $tanya, 'tipe_soal' => $tipe];
    if ($adaKolomBobot) $ubah['bobot'] = $bobot;
    if ($ada_gambar) $ubah['gambar'] = $gambar;
    if (!sb_ubah('soal', 'soalid=eq.' . $soalid, $ubah)) gagal('gagal ubah soal');
    if ($tipe !== 'essay') {
      sb_hapus('jawaban', 'soalid=eq.' . $soalid);
      foreach ($masuk_jawaban as &$mj) { $mj['soalid'] = $soalid; }
      unset($mj);
      if ($masuk_jawaban && sb_tambah('jawaban', $masuk_jawaban) === null) gagal('gagal simpan jawaban');
    } else {
      sb_hapus('jawaban', 'soalid=eq.' . $soalid);
    }
    echo json_encode(['ok' => true, 'soalid' => $soalid]);
    exit;
  }

  $max = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=nomor_soal&order=nomor_soal.desc&limit=1');
  $nomor = ($max ? (int) $max[0]['nomor_soal'] : 0) + 1;
  $barisBaru = [
    'ulanganid' => $ulanganid,
    'pertanyaan' => $tanya,
    'tipe_soal' => $tipe,
    'nomor_soal' => $nomor,
    'gambar' => $gambar,
  ];
  if ($adaKolomBobot) $barisBaru['bobot'] = $bobot;
  $baru = sb_tambah('soal', $barisBaru);
  if (!$baru) gagal('gagal simpan soal');
  $sid = (int) $baru[0]['soalid'];
  if ($tipe !== 'essay' && $masuk_jawaban) {
    foreach ($masuk_jawaban as &$mj) { $mj['soalid'] = $sid; }
    unset($mj);
    if (sb_tambah('jawaban', $masuk_jawaban) === null) gagal('gagal simpan jawaban');
  }
  echo json_encode(['ok' => true, 'soalid' => $sid]);
  exit;
}

if ($aksi === 'daftar') {
  if (($_SESSION['peran'] ?? '') !== 'guru') gagal('hanya guru');
  $ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
  if (!$ulanganid) gagal('ulanganid kosong');
  $daftar = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=soalid,pertanyaan,tipe_soal,nomor_soal,bobot&order=nomor_soal');
  if (!is_array($daftar)) {
    // migrasi kolom bobot belum jalan: ulangi tanpa kolom itu.
    $daftar = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=soalid,pertanyaan,tipe_soal,nomor_soal&order=nomor_soal');
  }
  $daftar = $daftar ?? [];
  echo json_encode(['ok' => true, 'daftar' => $daftar]);
  exit;
}

if ($aksi === 'salin') {
  if (($_SESSION['peran'] ?? '') !== 'guru') gagal('hanya guru');
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $dari = (int) ($masuk['dari'] ?? 0);
  $ke = (int) ($masuk['ke'] ?? 0);
  $pilih = array_values(array_filter(array_map('intval', (array) ($masuk['soalids'] ?? []))));
  if (!$dari || !$ke) gagal('ulangan asal/tujuan kosong');
  if ($dari === $ke) gagal('ulangan asal dan tujuan sama');
  if (!$pilih) gagal('belum ada soal yang dipilih');
  if (count($pilih) > 200) gagal('maksimal 200 soal per salin');

  $soalAsal = sb_ambil('soal', 'soalid=in.(' . implode(',', $pilih) . ')&ulanganid=eq.' . $dari . '&select=soalid,pertanyaan,tipe_soal,nomor_soal,gambar,bobot');
  if (!is_array($soalAsal)) {
    // migrasi bobot belum jalan: ulangi tanpa kolom itu.
    $soalAsal = sb_ambil('soal', 'soalid=in.(' . implode(',', $pilih) . ')&ulanganid=eq.' . $dari . '&select=soalid,pertanyaan,tipe_soal,nomor_soal,gambar');
  }
  $soalAsal = $soalAsal ?? [];
  if (!$soalAsal) gagal('soal asal tidak ditemukan');

  $max = sb_ambil('soal', 'ulanganid=eq.' . $ke . '&select=nomor_soal&order=nomor_soal.desc&limit=1');
  $nomor = ($max ? (int) $max[0]['nomor_soal'] : 0);

  $sisip = [];
  $petaId = [];
  foreach ($soalAsal as $s) {
    $nomor++;
    $barisSisip = [
      'ulanganid' => $ke,
      'pertanyaan' => $s['pertanyaan'],
      'tipe_soal' => $s['tipe_soal'],
      'nomor_soal' => $nomor,
      'gambar' => $s['gambar'] ?? null,
    ];
    if (array_key_exists('bobot', $s)) {
      $barisSisip['bobot'] = max(1, (int) $s['bobot']);
    }
    $sisip[] = $barisSisip;
    $petaId[] = (int) $s['soalid'];
  }
  $hasil = sb_tambah('soal', $sisip);
  if (!$hasil) gagal('gagal menyalin soal');

  $idBaru = [];
  foreach ($hasil as $i => $r) { $idBaru[$petaId[$i]] = (int) $r['soalid']; }

  $opsi = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $petaId) . ')&select=soalid,pilihan,isi_jawaban,benar') ?? [];
  $sisipOpsi = [];
  foreach ($opsi as $o) {
    $sid = (int) $o['soalid'];
    if (!isset($idBaru[$sid])) continue;
    $sisipOpsi[] = [
      'soalid' => $idBaru[$sid],
      'pilihan' => $o['pilihan'],
      'isi_jawaban' => $o['isi_jawaban'],
      'benar' => $o['benar'],
    ];
  }
  if ($sisipOpsi) {
    if (sb_tambah('jawaban', $sisipOpsi) === null) gagal('gagal menyalin kunci jawaban');
  }
  echo json_encode(['ok' => true, 'jumlah' => count($sisip)]);
  exit;
}

gagal('aksi tidak dikenal');
