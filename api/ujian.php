<?php
// API ujian: ambil soal, simpan jawaban, selesai, autosave, resume.
require_once __DIR__ . '/../sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
header('Content-Type: application/json');
require __DIR__ . '/../koneksi.php';
require __DIR__ . '/_koreksi.php';
require_once __DIR__ . '/../waktu.php';

// timestamp DB (tanpa zona) selalu ditulis dalam UTC (gmdate) — beri offset
// eksplisit agar browser tidak mengira waktu lokal (bug: timer langsung habis).
function zona_utc($teks) {
  $t = trim((string) $teks);
  if ($t === '') return null;
  if (preg_match('/(?:Z|[+-]\d{2}:?\d{2})$/', $t)) return $t;
  return $t . '+00:00';
}

if (empty($_SESSION['userid'])) {
  echo json_encode(['ok' => false, 'pesan' => 'belum login']);
  exit;
}

$aksi = $_REQUEST['aksi'] ?? '';

if ($aksi === 'soal') {
  $ulanganid = (int) ($_REQUEST['ulanganid'] ?? 0);
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  $userid = (int) $_SESSION['userid'];
  $latihan = (($_REQUEST['latihan'] ?? '') === '1');
  $ada = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&select=pengerjaanid,status,waktu_mulai');
  if ($latihan) {
    // latihan (siswa): hanya boleh untuk yang sudah selesai; kunci ikut agar bisa menilai lokal.
    // preview (guru): boleh langsung — melihat ujian seperti siswa tanpa pengerjaan.
    $bolehGuru = (($_SESSION['peran'] ?? '') === 'guru');
    $sudahSelesai = is_array($ada) && $ada && ($ada[0]['status'] ?? '') === 'selesai';
    if (!$sudahSelesai && !$bolehGuru) {
      echo json_encode(['ok' => false, 'pesan' => 'Latihan hanya tersedia setelah kamu menyelesaikan ulangan ini.']);
      exit;
    }
  } elseif ($ada && ($ada[0]['status'] ?? '') === 'selesai') {
    echo json_encode(['ok' => false, 'pesan' => 'Kamu sudah mengerjakan ulangan ini. Nilai kamu sudah tersimpan, ulangan tidak bisa dikerjakan lagi.']);
    exit;
  }
  // status 'berlangsung' = ujian sedang jalan -> lanjutkan (resume autosave).
  $waktuMulaiServer = ($ada && !empty($ada[0]['waktu_mulai'])) ? $ada[0]['waktu_mulai'] : null;

  // anti-curang: pelanggaran sudah mentok -> kunci ujian (catat nilai 0) dan tolak.
  $barisUlangan = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=*');
  $maksPelanggaran = 5;
  $durasiMenit = 60;
  $gameAktif = false;
  $kkm = 75;
  if (is_array($barisUlangan) && $barisUlangan) {
    if (isset($barisUlangan[0]['maks_pelanggaran'])) {
      $maksPelanggaran = max(1, (int) $barisUlangan[0]['maks_pelanggaran']);
    }
    if (isset($barisUlangan[0]['durasi'])) {
      $durasiMenit = max(1, (int) $barisUlangan[0]['durasi']);
    }
    $gameAktif = !empty($barisUlangan[0]['game_aktif']);
  $bukaPembahasan = !empty($barisUlangan[0]['buka_pembahasan']);
  $acakSoal = !empty($barisUlangan[0]['acak_soal']);
  $acakOpsi = !empty($barisUlangan[0]['acak_opsi']);
  if (isset($barisUlangan[0]['kkm'])) {
    $kkm = max(0, min(100, (int) $barisUlangan[0]['kkm']));
  }
  }

  // kode ruang: ujian berkode hanya jalan lewat ruang kelas — PIN harus cocok
  // dengan sesi yang sedang berjalan (guru sudah klik Mulai). latihan dikecualikan.
  $sesiRuang = null;
  if (!$latihan && is_array($barisUlangan) && $barisUlangan && !empty($barisUlangan[0]['kode_ruang'])) {
    $kodeKlien = (string) ($_REQUEST['kode'] ?? '');
    if ($kodeKlien !== '') {
      $cekSesi = sb_ambil('ruang_sesi', 'kode=eq.' . urlencode($kodeKlien) . '&ulanganid=eq.' . $ulanganid . '&status=eq.berjalan&select=sesiid,dimulai_pada');
      if (is_array($cekSesi) && $cekSesi) $sesiRuang = $cekSesi[0];
    }
    if (!$sesiRuang) {
      http_response_code(403);
      echo json_encode(['ok' => false, 'pesan' => 'Ujian ini dimulai lewat ruang kelas. Masukkan PIN dari guru, lalu tunggu sampai guru menekan Mulai.']);
      exit;
    }
    // Sesi yang durasinya sudah habis tidak boleh dimasuki lagi: halaman ujian
    // akan langsung menganggap waktu habis dan menyimpan nilai 0. Siswa yang
    // memang sedang mengerjakan (baris 'berlangsung') tetap boleh lanjut,
    // supaya jawaban autosave-nya masih bisa dikirim.
    $sedangMengerjakan = is_array($ada) && $ada && ($ada[0]['status'] ?? '') === 'berlangsung';
    $tMulaiRuang = waktu_epoch($sesiRuang['dimulai_pada'] ?? '');
    if (!$sedangMengerjakan && $tMulaiRuang && (time() - $tMulaiRuang) >= ($durasiMenit * 60)) {
      echo json_encode(['ok' => false, 'pesan' => 'Sesi ujian sudah berakhir. Minta gurumu membuka ruang baru.']);
      exit;
    }
    // catat kehadiran ke lobby (best-effort) — siswa yang masuk lewat link
    // langsung tetap muncul di daftar peserta guru.
    $adaHadir = sb_ambil('ruang_peserta', 'sesiid=eq.' . (int) $sesiRuang['sesiid'] . '&userid=eq.' . $userid . '&select=pesertaid');
    if (!is_array($adaHadir) || !$adaHadir) {
      sb_tambah('ruang_peserta', ['sesiid' => (int) $sesiRuang['sesiid'], 'userid' => $userid]);
    }
  }
  $daftarPelanggaran = sb_ambil('pelanggaran', 'userid=eq.' . $userid . '&ulanganid=eq.' . $ulanganid . '&select=id');
  if (is_array($daftarPelanggaran) && count($daftarPelanggaran) >= $maksPelanggaran) {
    // paksa selesai: baris resume ('berlangsung') di-update, jangan bikin duplikat.
    if ($ada) {
      $paksa = ['nilai' => 0, 'status' => 'selesai', 'waktu_selesai' => gmdate('c')];
      if (!sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $ada[0]['pengerjaanid'], $paksa)) {
        unset($paksa['waktu_selesai']);
        sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $ada[0]['pengerjaanid'], $paksa);
      }
    } else {
      $paksa = ['userid' => $userid, 'ulanganid' => $ulanganid, 'nilai' => 0, 'status' => 'selesai', 'waktu_selesai' => gmdate('c')];
      if (sb_tambah('pengerjaan', $paksa) === null) {
        unset($paksa['waktu_selesai']);
        sb_tambah('pengerjaan', $paksa);
      }
    }
    echo json_encode(['ok' => false, 'pesan' => 'Ujian dihentikan otomatis karena pelanggaran mencapai batas.']);
    exit;
  }

  // tandai ujian sedang berjalan (buat catatan resume): baris 'berlangsung' saat pertama dibuka.
  // best-effort: kalau migrasi enum 'berlangsung' belum jalan, ujian tetap jalan tanpa catatan server.
  if (!$latihan && !$ada) {
    // ujian ruang: waktu_mulai = detik guru klik Mulai (serentak) — bukan saat halaman dibuka.
    $waktuMulaiBaru = ($sesiRuang && !empty($sesiRuang['dimulai_pada'])) ? zona_utc($sesiRuang['dimulai_pada']) : gmdate('c');
    $baru = sb_tambah('pengerjaan', ['userid' => $userid, 'ulanganid' => $ulanganid, 'nilai' => 0, 'status' => 'berlangsung', 'waktu_mulai' => $waktuMulaiBaru]);
    if (is_array($baru) && $baru) {
      $ada = [['pengerjaanid' => (int) ($baru[0]['pengerjaanid'] ?? 0), 'status' => 'berlangsung', 'waktu_mulai' => $baru[0]['waktu_mulai'] ?? $waktuMulaiBaru]];
      $waktuMulaiServer = $baru[0]['waktu_mulai'] ?? $waktuMulaiBaru;
    }
  }
  $semua = sb_ambil('soal', 'ulanganid=eq.' . $ulanganid . '&select=soalid,ulanganid,pertanyaan,tipe_soal,nomor_soal,gambar&order=nomor_soal') ?? [];
  $soal = [];
  $boleh = ['pilihan ganda', 'kompleks', 'isian', 'bs'];
  // essay + matching + urutkan hanya untuk ujian biasa (bukan mode game).
  if (!$gameAktif) {
    $boleh[] = 'essay';
    $boleh[] = 'matching';
    $boleh[] = 'urutkan';
  }
  foreach ($semua as $s) {
    if (in_array(($s['tipe_soal'] ?? ''), $boleh, true)) $soal[] = $s;
  }
  if (!$soal) {
    echo json_encode(['ok' => false, 'pesan' => 'belum ada soal untuk ulangan ini']);
    exit;
  }
  $ids = [];
  foreach ($soal as $s) { $ids[] = (int) $s['soalid']; }
  $jawaban = sb_ambil('jawaban', 'soalid=in.(' . implode(',', $ids) . ')&select=jawabanid,soalid,pilihan,isi_jawaban,benar&order=pilihan') ?? [];

  // matching: siapkan daftar teks kanan teracak (opsi_kanan) per soal — tampilan
  // dipisah dari kunci agar mapping benar tidak bocor ke browser.
  // urutkan: kirim items_acak (urutan tampil teracak) per soal.
  foreach ($soal as &$s) {
    $sidS = (int) $s['soalid'];
    $tipeS = $s['tipe_soal'] ?? '';
    if ($tipeS === 'matching') {
      $kananS = [];
      foreach ($jawaban as $jS) {
        if ((int) $jS['soalid'] !== $sidS) continue;
        $dS = json_decode((string) ($jS['isi_jawaban'] ?? ''), true);
        if (is_array($dS) && isset($dS['b'])) $kananS[] = (string) $dS['b'];
      }
      shuffle($kananS);
      $s['opsi_kanan'] = $kananS;
    } elseif ($tipeS === 'urutkan') {
      $itemsS = [];
      foreach ($jawaban as $jS) {
        if ((int) $jS['soalid'] !== $sidS) continue;
        $itemsS[] = (string) ($jS['isi_jawaban'] ?? '');
      }
      shuffle($itemsS);
      $s['items_acak'] = $itemsS;
    }
  }
  unset($s);

  if (!$gameAktif && !$latihan) {
    // ujian biasa: kunci tidak boleh ikut ke browser. penilaian dihitung server saat simpan.
    // isian: daftar jawaban yang diterima ikut disembunyikan (opsi dikosongkan).
    // matching: isi_jawaban (memuat kunci kanan) & benar di-strip; kiri saja dikirim.
    // urutkan: posisi (pilihan) & benar di-strip; teks item saja dikirim (tampil via items_acak).
    $soalIsian = [];
    $soalMatching = [];
    $soalUrutkan = [];
    foreach ($soal as $s) {
      $tS = $s['tipe_soal'] ?? '';
      if ($tS === 'isian') $soalIsian[(int) $s['soalid']] = true;
      if ($tS === 'matching') $soalMatching[(int) $s['soalid']] = true;
      if ($tS === 'urutkan') $soalUrutkan[(int) $s['soalid']] = true;
    }
    $saring = [];
    foreach ($jawaban as $j) {
      $sidJ = (int) $j['soalid'];
      if (isset($soalIsian[$sidJ])) continue;
      if (isset($soalMatching[$sidJ])) {
        $dJ = json_decode((string) ($j['isi_jawaban'] ?? ''), true);
        $j['isi_jawaban'] = json_encode(['k' => is_array($dJ) ? ($dJ['k'] ?? '') : ''], JSON_UNESCAPED_UNICODE);
        unset($j['benar']);
        $saring[] = $j;
        continue;
      }
      if (isset($soalUrutkan[$sidJ])) {
        unset($j['benar'], $j['pilihan']);
        $saring[] = $j;
        continue;
      }
      unset($j['benar']);
      $saring[] = $j;
    }
    $jawaban = $saring;
  }

  // resume: jawaban tersimpan (autosave) + waktu mulai server agar timer bisa dilanjutkan.
  $jawabanSiswaOut = [];
  $waktuJawabOut = [];
  if (!$latihan) {
    $barisJawab = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&select=soalid,pilihan,isi_teks,detik') ?? [];
    foreach ($barisJawab as $bj) {
      $sid = (int) ($bj['soalid'] ?? 0);
      if (!$sid) continue;
      $isiTeks = isset($bj['isi_teks']) ? trim((string) $bj['isi_teks']) : '';
      if ($isiTeks !== '') {
        $jawabanSiswaOut[$sid] = $isiTeks;
      } else {
        $p = (string) ($bj['pilihan'] ?? '');
        if ($p === '') continue;
        if (strlen($p) > 1 && ($p[0] === '[' || $p[0] === '{')) {
          $pecah = json_decode($p, true);
          if (is_array($pecah)) {
            // array (kompleks/urutkan) -> list string; object (matching) -> biarkan assoc.
            $list = $pecah === [] || array_keys($pecah) === range(0, count($pecah) - 1);
            $p = $list
              ? array_values(array_map('strval', $pecah))
              : $pecah;
          }
        }
        $jawabanSiswaOut[$sid] = $p;
      }
      if (isset($bj['detik']) && $bj['detik'] !== null && $bj['detik'] !== '') {
        $waktuJawabOut[$sid] = max(0, (int) $bj['detik']);
      }
    }
  }
  $payloadResume = (!$latihan && ($jawabanSiswaOut || $waktuMulaiServer !== null))
    ? ['jawaban' => $jawabanSiswaOut, 'waktu' => $waktuJawabOut]
    : null;

  echo json_encode(['ok' => true, 'soal' => $soal, 'jawaban' => $jawaban, 'durasi' => $durasiMenit, 'maks_pelanggaran' => $maksPelanggaran, 'game_aktif' => $gameAktif, 'buka_pembahasan' => $bukaPembahasan, 'acak_soal' => $acakSoal, 'acak_opsi' => $acakOpsi, 'kkm' => $kkm, 'latihan' => $latihan, 'nama_ujian' => $barisUlangan[0]['nama_ujian'] ?? '', 'waktu_mulai' => $latihan ? null : zona_utc($waktuMulaiServer), 'jawaban_siswa' => $payloadResume]);
  exit;
}

if ($aksi === 'autosave') {
  // simpan jawaban selama ujian berjalan (tanpa penilaian) — autosave & resume.
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $userid = (int) $_SESSION['userid'];
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  $lama = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&select=pengerjaanid,status');
  if ($lama && ($lama[0]['status'] ?? '') === 'selesai') {
    echo json_encode(['ok' => false, 'pesan' => 'Ulangan ini sudah selesai, jawaban tidak bisa diubah lagi.']);
    exit;
  }
  simpan_jawaban_per_soal($ulanganid, $userid, $masuk['jawaban'] ?? [], $masuk['waktu'] ?? []);
  if (!$lama && !empty($masuk['mulai_baris'])) {
    // baris pengerjaan belum ada (pertama kali / migrasi enum belum jalan) — coba buat.
    $baru = sb_tambah('pengerjaan', ['userid' => $userid, 'ulanganid' => $ulanganid, 'nilai' => 0, 'status' => 'berlangsung', 'waktu_mulai' => gmdate('c')]);
    echo json_encode(['ok' => true, 'waktu_mulai' => (is_array($baru) && $baru) ? zona_utc($baru[0]['waktu_mulai'] ?? null) : null]);
    exit;
  }
  echo json_encode(['ok' => true]);
  exit;
}

if ($aksi === 'simpan') {
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $userid = (int) $_SESSION['userid'];
  $nilai = (int) ($masuk['nilai'] ?? 0);
  $poin = (int) ($masuk['poin'] ?? 0);
  if (!$ulanganid) {
    echo json_encode(['ok' => false, 'pesan' => 'ulanganid kosong']);
    exit;
  }
  if ($nilai < 0 || $nilai > 100) {
    echo json_encode(['ok' => false, 'pesan' => 'nilai salah']);
    exit;
  }
  if ($poin < 0 || $poin > 1000000) {
    $poin = 0;
  }

  // Kunci ulangan ini: ujian biasa dinilai server dari kunci (browser tidak pegang kunci).
  $barisUlangan = sb_ambil('ulangan', 'ulanganid=eq.' . $ulanganid . '&select=game_aktif');
  $gameAktif = is_array($barisUlangan) && $barisUlangan && !empty($barisUlangan[0]['game_aktif']);

  // Simpan jawaban per soal (untuk pembahasan). Format: {soalid: "A"}.
  $jawabanMasuk = $masuk['jawaban'] ?? [];
  $waktuMasuk = (isset($masuk['waktu']) && is_array($masuk['waktu'])) ? $masuk['waktu'] : [];
  simpan_jawaban_per_soal($ulanganid, $userid, $jawabanMasuk, $waktuMasuk);

  if (!$gameAktif) {
    // Nilai dihitung server dari kunci jawaban (abaikan angka kiriman browser).
    $hitung = hitung_dari_kunci($ulanganid, $userid);
    $nilai = $hitung['nilai'];
    $responTambah = ['benar' => $hitung['benar'], 'salah' => $hitung['salah'], 'kosong' => $hitung['kosong']];
  }
  $lama = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid . '&select=pengerjaanid,status');
  if ($lama && ($lama[0]['status'] ?? '') === 'selesai') {
    echo json_encode(['ok' => false, 'pesan' => 'Ulangan ini sudah selesai, nilai tidak bisa diubah lagi.']);
    exit;
  }
  if ($lama) {
    $ok = sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $lama[0]['pengerjaanid'], ['nilai' => $nilai, 'poin' => $poin, 'status' => 'selesai', 'waktu_selesai' => gmdate('c')]);
    if (!$ok) {
      // kolom poin mungkin belum dibuat (migrasi belum jalan) — coba tanpa poin.
      $ok = sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $lama[0]['pengerjaanid'], ['nilai' => $nilai, 'status' => 'selesai', 'waktu_selesai' => gmdate('c')]);
      if (!$ok) {
        echo json_encode(['ok' => false, 'pesan' => 'gagal ubah nilai']);
        exit;
      }
    }
  } else {
    $baru = sb_tambah('pengerjaan', ['userid' => $userid, 'ulanganid' => $ulanganid, 'nilai' => $nilai, 'poin' => $poin, 'status' => 'selesai', 'waktu_mulai' => gmdate('c'), 'waktu_selesai' => gmdate('c')]);
    if ($baru === null) {
      $baru = sb_tambah('pengerjaan', ['userid' => $userid, 'ulanganid' => $ulanganid, 'nilai' => $nilai, 'status' => 'selesai', 'waktu_mulai' => gmdate('c'), 'waktu_selesai' => gmdate('c')]);
      if ($baru === null) {
        echo json_encode(['ok' => false, 'pesan' => 'gagal simpan nilai']);
        exit;
      }
    }
  }
  // Koin hadiah: sebesar nilai (0-100), sekali per ulangan.
  $koin = beri_koin($userid, $ulanganid, $nilai);
  echo json_encode(['ok' => true, 'nilai' => $nilai, 'koin' => $koin] + (isset($responTambah) ? $responTambah : []));
  exit;
}

// tulis jawaban peserta per soal (dipakai simpan akhir & autosave). tanpa penilaian.
function simpan_jawaban_per_soal($ulanganid, $userid, $jawabanMasuk, $waktuMasuk) {
  if (!is_array($jawabanMasuk) || !$jawabanMasuk) return;
  $semuaSoal = sb_ambil('soal', 'ulanganid=eq.' . (int) $ulanganid . '&select=soalid,tipe_soal') ?? [];
  $valid = [];
  $tipeSoal = [];
  foreach ($semuaSoal as $s) {
    $valid[(int) $s['soalid']] = true;
    $tipeSoal[(int) $s['soalid']] = $s['tipe_soal'] ?? 'pilihan ganda';
  }
  if (!is_array($waktuMasuk)) $waktuMasuk = [];
  $baris = [];
  foreach ($jawabanMasuk as $sid => $pil) {
    $sid = (int) $sid;
    if (!$sid || !isset($valid[$sid])) continue;
    $detik = isset($waktuMasuk[$sid]) || isset($waktuMasuk[(string) $sid])
      ? (int) ($waktuMasuk[$sid] ?? $waktuMasuk[(string) $sid])
      : 0;
    $detik = max(0, min(7200, $detik));
    if (($tipeSoal[$sid] ?? '') === 'essay') {
      // essay: teks bebas, disimpan di kolom isi_teks (dinilai guru).
      $teks = is_string($pil) ? trim($pil) : '';
      if ($teks === '') continue;
      if (function_exists('mb_substr')) $teks = mb_substr($teks, 0, 2000, 'UTF-8');
      else $teks = substr($teks, 0, 2000);
      $baris[] = ['ulanganid' => $ulanganid, 'userid' => $userid, 'soalid' => $sid, 'pilihan' => '', 'isi_teks' => $teks, 'detik' => $detik];
      if (count($baris) >= 500) break;
      continue;
    }
    if (in_array($tipeSoal[$sid] ?? '', ['matching', 'urutkan'], true)) {
      // matching: objek {label kiri: teks kanan}; urutkan: array teks urutan siswa.
      if (!is_array($pil) || !$pil) continue;
      $pilSimpan = json_encode($pil, JSON_UNESCAPED_UNICODE);
      if ($pilSimpan === false || strlen($pilSimpan) > 4000) continue;
      $baris[] = ['ulanganid' => $ulanganid, 'userid' => $userid, 'soalid' => $sid, 'pilihan' => $pilSimpan, 'isi_teks' => null, 'detik' => $detik];
      if (count($baris) >= 500) break;
      continue;
    }
    if (is_array($pil)) {
      // kompleks: himpunan pilihan, disimpan sebagai JSON.
      $bersih = [];
      foreach ($pil as $satu) {
        $satu = is_string($satu) ? trim($satu) : '';
        if ($satu === '' || strlen($satu) > 5) continue;
        $bersih[] = $satu;
      }
      $bersih = array_values(array_unique($bersih));
      if (!$bersih) continue;
      $pilSimpan = json_encode($bersih);
    } else {
      $pil = is_string($pil) ? trim($pil) : '';
      if ($pil === '') continue;
      if (strlen($pil) > 500) continue;
      $pilSimpan = $pil;
    }
    $baris[] = ['ulanganid' => $ulanganid, 'userid' => $userid, 'soalid' => $sid, 'pilihan' => $pilSimpan, 'isi_teks' => null, 'detik' => $detik];
    if (count($baris) >= 500) break;
  }
  if ($baris) {
    // tulis ulang jawaban ujian ini (abaikan gagal: tabel mungkin belum dimigrasi).
    sb_hapus('jawaban_peserta', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $userid);
    $tersimpan = sb_tambah('jawaban_peserta', $baris);
    if ($tersimpan === null) {
      // kolom detik mungkin belum dibuat — coba tanpa detik.
      $tanpa = [];
      foreach ($baris as $b) { unset($b['detik']); $tanpa[] = $b; }
      sb_tambah('jawaban_peserta', $tanpa);
    }
  }
}

// hitung_dari_kunci() pindah ke api/_koreksi.php (dipakai bersama api/ruang.php).

if ($aksi === 'koreksi') {
  if (($_SESSION['peran'] ?? '') !== 'guru') {
    echo json_encode(['ok' => false, 'pesan' => 'hanya untuk guru']);
    exit;
  }
  $masuk = json_decode(file_get_contents('php://input'), true) ?? [];
  $ulanganid = (int) ($masuk['ulanganid'] ?? 0);
  $useridSiswa = (int) ($masuk['userid'] ?? 0);
  $soalid = (int) ($masuk['soalid'] ?? 0);
  $nilai = $masuk['nilai'] ?? null;
  $komentar = isset($masuk['komentar']) ? trim((string) $masuk['komentar']) : '';
  if (!$ulanganid || !$useridSiswa || !$soalid || $nilai === null) {
    echo json_encode(['ok' => false, 'pesan' => 'data koreksi tidak lengkap']);
    exit;
  }
  if (!is_numeric($nilai) || (float) $nilai < 0 || (float) $nilai > 100) {
    echo json_encode(['ok' => false, 'pesan' => 'nilai harus 0-100']);
    exit;
  }
  $nilai = (float) $nilai;
  if (function_exists('mb_substr')) $komentar = mb_substr($komentar, 0, 500, 'UTF-8');
  else $komentar = substr($komentar, 0, 500);

  $soal = sb_ambil('soal', 'soalid=eq.' . $soalid . '&ulanganid=eq.' . $ulanganid . '&select=soalid,tipe_soal');
  if (!$soal || ($soal[0]['tipe_soal'] ?? '') !== 'essay') {
    echo json_encode(['ok' => false, 'pesan' => 'bukan soal essay']);
    exit;
  }
  $ada = sb_ambil('jawaban_peserta', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $useridSiswa . '&soalid=eq.' . $soalid . '&select=id');
  $data = ['nilai_koreksi' => $nilai, 'komentar_guru' => $komentar];
  if ($ada) {
    sb_ubah('jawaban_peserta', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $useridSiswa . '&soalid=eq.' . $soalid, $data);
  } else {
    // siswa tidak mengisi essay: buat baris kosong agar tetap bisa dinilai.
    $data += ['ulanganid' => $ulanganid, 'userid' => $useridSiswa, 'soalid' => $soalid, 'pilihan' => '', 'detik' => 0];
    sb_tambah('jawaban_peserta', $data);
  }
  // hitung ulang nilai resmi ujian ini.
  $hitung = hitung_dari_kunci($ulanganid, $useridSiswa);
  $lama = sb_ambil('pengerjaan', 'ulanganid=eq.' . $ulanganid . '&userid=eq.' . $useridSiswa . '&select=pengerjaanid');
  if ($lama) {
    sb_ubah('pengerjaan', 'pengerjaanid=eq.' . (int) $lama[0]['pengerjaanid'], ['nilai' => $hitung['nilai']]);
  }
  echo json_encode(['ok' => true, 'nilai' => $hitung['nilai'], 'menunggu_koreksi' => $hitung['menunggu_koreksi']]);
  exit;
}

echo json_encode(['ok' => false, 'pesan' => 'aksi tidak dikenal']);
