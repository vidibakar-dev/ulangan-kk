<?php
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
if (empty($_SESSION['userid'])) {
  header('Location: landing.php');
  exit;
}
$peran = $_SESSION['peran'] ?? '';
if (empty($_GET['ulanganid'])) {
  if ($peran !== 'guru') {
    header('Location: siswa.php');
    exit;
  }
  $tujuan = 'hasil_ulangan';
  include __DIR__ . '/pilih_ulangan.php';
  exit;
}
$halaman_kembali = ($peran === 'guru') ? 'guru.php' : 'siswa.php';
?>
<?php if ($peran === 'siswa'): ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hasil Ulangan · Ujianku</title>
<link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
<style>
:root{
  --yellow:#FFD60A;
  --yellow-deep:#F2C200;
  --yellow-soft:#FFF1A8;
  --ink:#0E0E0E;
  --ink-soft:#4A463C;
  --paper:#FFFFFF;
  --cream:#FFFDF3;
  --line:#141414;
  --green:#1F9D55;
  --display:'Bricolage Grotesque',system-ui,sans-serif;
  --ui:'Inter',system-ui,sans-serif;
  --bd:2px solid var(--line);
  --radius:20px;
}
html,body{margin:0;padding:0;}
#hasilSiswa{box-sizing:border-box;}
</style>
<link rel="icon" href="assets/img/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/img/icon-180.png">
<link rel="manifest" href="manifest.json">
<script src="assets/js/tema.js?v=5"></script>
<link rel="stylesheet" href="assets/css/tema.css?v=9">
<link rel="stylesheet" href="assets/css/quiziz.css?v=15">
<link rel="stylesheet" href="assets/css/tema-natural.css?v=15">
<link rel="stylesheet" href="assets/css/tema-gelap.css?v=20">
<link rel="stylesheet" href="assets/css/tema-kaca.css?v=1">
<link rel="stylesheet" href="assets/css/layar-besar.css?v=1">
<link rel="stylesheet" href="assets/css/gerak.css?v=1">
<script defer src="assets/js/gerak.js?v=1"></script>
</head>
<body>
<div id="hasilSiswa"></div>
<script>window.SESI_URL_LOGIN = <?php echo json_encode($peran === 'siswa' ? 'login-siswa.php' : 'login-guru.php'); ?>;</script>
<script src="assets/js/sesi.js"></script>
<script src="assets/js/notifikasi.js"></script>
<script src="hasil_ulangan.js"></script>
<script>
/* konfeti perayaan — hanya layar hasil siswa */
(function(){
  var l=document.createElement('div');
  l.className='confetti-layer';
  l.setAttribute('aria-hidden','true');
  for(var i=0;i<16;i++){ l.appendChild(document.createElement('i')); }
  document.body.appendChild(l);
  setTimeout(function(){ l.remove(); }, 4600);
})();
</script>
</body>
</html>
<?php else: ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
:root{
  --yellow:#FFD60A;
  --yellow-deep:#F2C200;
  --yellow-soft:#FFF1A8;
  --ink:#0E0E0E;
  --ink-soft:#4A463C;
  --paper:#FFFFFF;
  --cream:#FFFDF3;
  --line:#141414;
  --green:#1F9D55;
  --display:'Bricolage Grotesque',system-ui,sans-serif;
  --ui:'Inter',system-ui,sans-serif;
  --bd:2px solid var(--line);
  --radius:20px;
  --pad-x:clamp(20px,5vw,64px);
}


.hasil-ulangan {
    width: 100%;
    max-width: 1400px;
    box-sizing: border-box;
    margin: 0 auto;
    padding: 40px var(--pad-x) 70px;
    font-family: var(--ui);
}


/* HEADER */

.hasil-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 30px;
    margin-bottom: 30px;
}

.hasil-header .eyebrow {
    color: var(--ink-soft);
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 8px;
}

.hasil-header h1 {
    font-family: var(--display);
    color: var(--ink);
    font-size: clamp(42px, 6vw, 70px);
    line-height: .95;
    letter-spacing: -3px;
    margin: 0 0 15px;
}

.hasil-header p {
    color: var(--ink-soft);
    font-size: 18px;
    line-height: 1.6;
    max-width:600px;
}


/* =========================
   INFO
========================= */

.hasil-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 35px;
}

.hasil-info-item {
    background: var(--yellow);
    border: var(--bd);
    border-radius: 15px;
    padding: 20px;
}

.hasil-info-item span {
    display: block;
    color: var(--ink-soft);
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 6px;
}

.hasil-info-item strong {
    color: var(--ink);
    font-family: var(--display);
    font-size: 20px;
}


/* =========================
   TOOLBAR
========================= */

.hasil-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 25px;
    margin-bottom: 20px;
}

.hasil-toolbar h2 {
    font-family: var(--display);
    color: var(--ink);
    font-size: 30px;
    margin: 0 0 5px;
}

.hasil-toolbar p {
    color: var(--ink-soft);
    margin: 0;
    font-size: 15px;
}


/* FILTER */

.hasil-filter {
    display: flex;
    align-items: center;
    gap: 10px;
}

.hasil-filter label {
    color: var(--ink);
    font-size: 14px;
    font-weight: 700;
}

.hasil-filter select {
    height: 45px;
    padding: 0 35px 0 14px;

    border: var(--bd);
    border-radius: 10px;

    background: var(--paper);
    color: var(--ink);

    font-family: var(--ui);
    font-size: 14px;
    font-weight: 600;

    cursor: pointer;
}


/* =========================
   TABLE
========================= */

.hasil-table-wrapper {
    width: 100%;
    overflow-x: auto;

    -webkit-overflow-scrolling: touch;

    border: var(--bd);
    border-radius: var(--radius);

    background: var(--paper);

    box-shadow: 7px 8px 0 var(--line);
}

.hasil-table {
    width: 100%;
    min-width: 800px;
    border-collapse: collapse;
}


/* HEADER TABLE */

.hasil-table thead {
    background: var(--ink);
    color: var(--paper);
}

.hasil-table th {
    padding: 18px 16px;

    text-align: left;

    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}


/* BODY */

.hasil-table td {
    padding: 18px 16px;

    border-bottom: 1px solid #ddd;

    color: var(--ink-soft);
    font-size: 14px;
}

.hasil-table tbody tr:last-child td {
    border-bottom: none;
}

.hasil-table tbody tr:hover {
    background: var(--cream);
}


/* NAMA */

.hasil-table .nama-siswa {
    color: var(--ink);
    font-weight: 700;
}


/* BENAR */

.hasil-table .benar {
    color: var(--green);
    font-weight: 800;
}


/* SALAH */

.hasil-table .salah {
    color: #C62828;
    font-weight: 800;
}


/* NILAI */

.hasil-table .nilai {
    color: var(--ink);
    font-family: var(--display);
    font-size: 20px;
    font-weight: 800;
}


/* =========================
   STATUS
========================= */

.status {
    display: inline-flex;
    align-items: center;

    padding: 7px 11px;

    border-radius: 20px;

    font-size: 12px;
    font-weight: 800;
}

.status.selesai {
    background: #DDF5E6;
    color: var(--green);
}

.status.lulus {
    background: #DDF5E6;
    color: var(--green);
}

.status.tidak {
    background: #FDE2E1;
    color: var(--red, #C0392B);
}

.status.belum {
    background: #eee;
    color: var(--ink-soft);
}


/* =========================
   SUMMARY
========================= */

.hasil-summary {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 15px;

    margin-top: 30px;
}

.summary-card {
    background: var(--ink);

    border: var(--bd);
    border-radius: 15px;

    padding: 22px 25px;

    box-shadow: 5px 6px 0 var(--line);
}

.summary-card span {
    display: block;

    color: var(--paper);

    font-size: 14px;
    margin-bottom: 8px;
}

.summary-card strong {
    color: var(--yellow);

    font-family: var(--display);

    font-size: 38px;
    line-height: 1;
}

.pantau {
    margin-top: 30px;
    background: var(--paper);
    border: var(--bd);
    border-radius: 15px;
    padding: 22px 25px;
    box-shadow: 5px 6px 0 var(--line);
}

.pantau[hidden] {
    display: none;
}

.pantau-kepala {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}

.pantau-kepala h2 {
    font-family: var(--display);
    font-size: 22px;
    margin: 0;
    color: var(--ink);
}

.pantau-badge {
    font-family: var(--display);
    font-weight: 800;
    font-size: 0.85rem;
    background: var(--yellow);
    border: 2px solid var(--line);
    border-radius: 999px;
    padding: 4px 12px;
    min-width: 34px;
    text-align: center;
}

.pantau-daftar {
    display: grid;
    gap: 10px;
}

.pantau-baris {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    border: 2px solid var(--line);
    border-radius: 12px;
    padding: 12px 15px;
    background: var(--cream);
}

.pantau-nama {
    font-family: var(--display);
    font-weight: 700;
    font-size: 1rem;
    color: var(--ink);
}

.pantau-kelas {
    font-size: 0.85rem;
    color: var(--ink-soft);
}

.pantau-progress {
    margin-left: auto;
    font-family: var(--display);
    font-weight: 700;
    font-size: 0.85rem;
    background: var(--yellow);
    border: 2px solid var(--line);
    border-radius: 999px;
    padding: 3px 11px;
    font-variant-numeric: tabular-nums;
}

.pantau-kosong {
    margin: 0;
    color: var(--ink-soft);
    font-size: 0.92rem;
}


/* =========================
   RESPONSIVE
========================= */

@media (max-width:900px) {

    .hasil-header {
        flex-direction: column;
    }

    .hasil-info {
        grid-template-columns: 1fr;
    }

    .hasil-toolbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .hasil-summary {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 600px) {

    .hasil-ulangan {
        padding-top: 30px;
    }

    .hasil-header h1 {
        font-size: 45px;
        letter-spacing: -2px;
    }

    .hasil-filter {
        width: 100%;
    }

    .hasil-filter select {
        flex: 1;
    }

}
.btn-back {
    color: var(--ink);

    font-size: 15px;
    font-weight: 700;

    text-decoration: none;

    border: var(--bd);
    border-radius: 12px;

    padding: 12px 18px;

    background: var(--paper);

    box-shadow: 4px 4px 0 var(--line);

    white-space: nowrap;

    transition: .2s ease;
}
.btn-back:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.btn-back {
    cursor: pointer;
    font-family: inherit;
}

/* =========================
   ANALITIK
========================= */

.analitik {
    margin-top: 34px;
}

.analitik-kepala {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}

.analitik-kepala h2 {
    font-family: var(--display);
    font-size: 28px;
    letter-spacing: -1px;
    margin: 0;
}

.analitik-ringkas {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 18px;
}

.analitik-kartu {
    background: var(--paper);
    border: var(--bd);
    border-radius: 15px;
    padding: 16px 18px;
    box-shadow: 5px 6px 0 var(--line);
}

.analitik-kartu span {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: var(--ink-soft);
    margin-bottom: 6px;
}

.analitik-kartu strong {
    font-family: var(--display);
    font-size: 32px;
    line-height: 1;
    font-variant-numeric: tabular-nums;
}

.an-soal {
    background: var(--paper);
    border: var(--bd);
    border-radius: 15px;
    padding: 18px 20px;
    margin-bottom: 14px;
    box-shadow: 5px 6px 0 var(--line);
}

.an-soal-kepala {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 8px;
}

.an-nomor {
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: var(--bd);
    border-radius: 999px;
    background: var(--yellow);
    font-weight: 800;
    font-size: 14px;
    font-variant-numeric: tabular-nums;
    flex: none;
}

.an-persen {
    font-size: 13px;
    font-weight: 800;
    padding: 5px 12px;
    border: var(--bd);
    border-radius: 999px;
    background: #DDF5E6;
    color: var(--green);
}

.an-persen.rendah {
    background: #FDE7E7;
    color: #C62828;
}

.an-detik {
    margin-left: auto;
    font-size: 13px;
    font-weight: 700;
    color: var(--ink-soft);
    font-variant-numeric: tabular-nums;
}

.an-teks {
    font-size: 15px;
    font-weight: 600;
    margin: 0 0 12px;
    overflow-wrap: break-word;
}

.an-opsi {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 6px;
    font-size: 13px;
}

.an-huruf {
    flex: none;
    width: 24px;
    text-align: center;
    font-weight: 800;
    border: var(--bd);
    border-radius: 7px;
    background: var(--paper);
    padding: 2px 0;
}

.an-bar-luar {
    flex: 1;
    min-width: 0;
    height: 14px;
    border: var(--bd);
    border-radius: 999px;
    background: #fff;
    overflow: hidden;
}

.an-bar {
    display: block;
    height: 100%;
    background: #D8D2BC;
    border-radius: 999px;
}

.an-opsi.kunci .an-bar {
    background: var(--green);
}

.an-opsi.kunci {
    border-color: var(--green);
    background: #DDF5E6;
}

.an-opsi.kunci .an-huruf {
    background: var(--yellow);
}

.an-jumlah {
    flex: none;
    min-width: 74px;
    text-align: right;
    font-variant-numeric: tabular-nums;
    color: var(--ink-soft);
    font-weight: 700;
}

.an-pengecoh {
    display: inline-block;
    margin-top: 10px;
    font-size: 13px;
    font-weight: 700;
    background: #FFF3D6;
    border: var(--bd);
    border-radius: 999px;
    padding: 5px 12px;
}

@media (max-width:900px) {
    .analitik-ringkas {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .analitik-ringkas {
        grid-template-columns: 1fr;
    }
}

/* tabel hasil di hp: kolom No & Nama tetap menempel saat digeser */
@media (max-width:900px) {
    .hasil-table {
        min-width: 640px;
    }
    .hasil-table th,
    .hasil-table td {
        padding: 12px 10px;
        font-size: 13px;
    }
    .hasil-table th:nth-child(1),
    .hasil-table td:nth-child(1) {
        position: sticky;
        left: 0;
        z-index: 2;
        width: 44px;
        min-width: 44px;
        background: var(--paper);
    }
    .hasil-table thead th:nth-child(1) {
        background: var(--ink);
    }
    .hasil-table th:nth-child(2),
    .hasil-table td:nth-child(2) {
        position: sticky;
        left: 44px;
        z-index: 2;
        background: var(--paper);
        box-shadow: 2px 0 0 var(--line);
    }
    .hasil-table thead th:nth-child(2) {
        background: var(--ink);
    }
    .hasil-table tbody tr:hover td:nth-child(1),
    .hasil-table tbody tr:hover td:nth-child(2) {
        background: var(--cream);
    }
}


/* =========================
   FILTER HITUNG + CETAK
========================= */

.hasil-filter {
    flex-wrap: wrap;
}

.hasil-filter-hitung {
    color: var(--ink-soft);
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.btn-cetak {
    display: inline-flex;
    align-items: center;
    gap: 8px;

    color: var(--ink);
    font-size: 15px;
    font-weight: 700;
    font-family: inherit;

    cursor: pointer;
    text-decoration: none;

    border: var(--bd);
    border-radius: 12px;
    padding: 12px 18px;

    background: var(--yellow);

    box-shadow: 4px 4px 0 var(--line);

    white-space: nowrap;

    transition: .2s ease;
}

.btn-cetak:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}

.btn-cetak:focus-visible {
    outline: 3px solid var(--line);
    outline-offset: 3px;
}

.btn-cetak svg {
    width: 16px;
    height: 16px;
    flex: none;
}


/* =========================
   SKELETON TABEL
========================= */

.hasil-skeleton {
    padding: 16px;
}

.hasil-skeleton[hidden] {
    display: none !important;
}


/* =========================
   SEBARAN NILAI
========================= */

.sebaran {
    background: var(--paper);
    border: var(--bd);
    border-radius: 15px;
    padding: 18px 20px;
    margin-bottom: 14px;
    box-shadow: 5px 6px 0 var(--line);
}

.sebaran h3 {
    font-family: var(--display);
    font-size: 20px;
    letter-spacing: -.5px;
    margin: 0 0 14px;
}

.sebaran-plot {
    display: flex;
    align-items: stretch;
    gap: 10px;
    height: 180px;
}

.sebaran-kolom {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}

.sebaran-jumlah {
    font-family: var(--display);
    font-size: 13px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    color: var(--ink);
}

.sebaran-tiang {
    flex: 1;
    width: 100%;
    display: flex;
    align-items: flex-end;
}

.sebaran-batang {
    width: 100%;
    min-height: 3px;
    background: var(--yellow);
    border: var(--bd);
    border-bottom: none;
    border-radius: 8px 8px 0 0;
    box-sizing: border-box;
}

.sebaran-label {
    font-family: var(--display);
    font-size: 11px;
    font-weight: 700;
    color: var(--ink-soft);
    white-space: nowrap;
}

@media (max-width: 600px) {
    .sebaran-plot {
        gap: 4px;
        height: 150px;
    }
    .sebaran-label {
        font-size: 9px;
    }
}


/* =========================
   CETAK
========================= */

@media print {

    @page {
        margin: 14mm;
    }

    html,
    body {
        background: #fff !important;
    }

    .gtop,
    .no-print,
    .btn-back,
    .hasil-filter,
    .bg-dots,
    .bg-spot,
    .grain,
    .koreksi-simpan,
    .koreksi-isi input {
        display: none !important;
    }

    .hasil-ulangan {
        padding: 0 !important;
        max-width: none !important;
        min-height: 0 !important;
    }

    .hasil-ulangan,
    .hasil-ulangan * {
        color: #000 !important;
        box-shadow: none !important;
    }

    .hasil-table-wrapper,
    .hasil-info-item,
    .summary-card,
    .analitik-kartu,
    .an-soal,
    .sebaran {
        background: #fff !important;
        border-color: #000 !important;
        break-inside: avoid;
    }

    .hasil-table {
        min-width: 0 !important;
        width: 100% !important;
    }

    .hasil-table thead {
        background: #fff !important;
    }

    .hasil-table th,
    .hasil-table td {
        position: static !important;
        box-shadow: none !important;
    }

    tr,
    .hasil-summary,
    .analitik,
    .koreksi {
        break-inside: avoid;
    }

    .sebaran-batang {
        background: var(--yellow) !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

}
</style>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Ulangan · Ujianku</title>
    <link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
    <link rel="stylesheet" href="assets/css/skeleton.css?v=2">
    <link rel="stylesheet" href="assets/css/topbar-guru.css?v=2">
    <style>.hasil-ulangan{padding-top:28px;min-height:calc(100dvh - 60px);box-sizing:border-box}</style>
<link rel="icon" href="assets/img/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/img/icon-180.png">
<link rel="manifest" href="manifest.json">
<script src="assets/js/tema.js?v=5"></script>
<link rel="stylesheet" href="assets/css/tema.css?v=9">
<link rel="stylesheet" href="assets/css/quiziz.css?v=15">
<link rel="stylesheet" href="assets/css/tema-natural.css?v=15">
<link rel="stylesheet" href="assets/css/tema-gelap.css?v=20">
<link rel="stylesheet" href="assets/css/tema-kaca.css?v=1">
<link rel="stylesheet" href="assets/css/layar-besar.css?v=1">
<link rel="stylesheet" href="assets/css/gerak.css?v=1">
<script defer src="assets/js/gerak.js?v=1"></script>
</head>
<body>
    <?php $gtop_sorot = 'hasil'; include __DIR__ . '/topbar-guru.php'; ?>
    <section class="hasil-ulangan">

    <!-- HEADER -->
    <div class="hasil-header">

        <div>
            <p class="eyebrow">Fitur Guru</p>

            <h1>Hasil Ulangan</h1>

            <p>
                Lihat hasil pengerjaan dan nilai siswa
                berdasarkan kelas.
            </p>
        </div>

        <a href="<?php echo $halaman_kembali; ?>" class="btn-back">
            &larr; Kembali
        </a>

    </div>


    <!-- INFO ULANGAN -->
    <div class="hasil-info">

        <div class="hasil-info-item">
            <span>Nama Ulangan</span>
            <strong id="namaUlangan">-</strong>
        </div>

        <div class="hasil-info-item">
            <span>Mata Pelajaran</span>
            <strong id="namaMapel">-</strong>
        </div>

    </div>

    <div class="hasil-toolbar">

        <div>
            <h2>Daftar Siswa</h2>

            <p>
                Hasil pengerjaan siswa pada ulangan ini.
            </p>
        </div>


        <div class="hasil-filter">

            <label for="hasilFilterKelas">Kelas</label>

            <select id="hasilFilterKelas">
                <option value="">Semua kelas</option>
            </select>

            <span id="hasilFilterHitung" class="hasil-filter-hitung"></span>

            <button type="button" class="btn-cetak no-print" id="btnCetak">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                Cetak
            </button>

            <button type="button" class="btn-cetak no-print" id="btnCsvHasil">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Unduh CSV
            </button>

        </div>

    </div>

    <div class="hasil-table-wrapper">

        <div id="hasilSkeleton" class="sk-baris hasil-skeleton" hidden aria-hidden="true">
            <div class="sk-blok"></div>
            <div class="sk-blok"></div>
            <div class="sk-blok"></div>
            <div class="sk-blok"></div>
        </div>

        <table class="hasil-table">

            <thead>

                <tr>
                    <th>No</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Benar</th>
                    <th>Salah</th>
                    <th>Nilai</th>
                    <th>Status</th>
                </tr>

            </thead>


            <tbody id="hasilList">
            </tbody>

        </table>

    </div>

    <section class="pantau no-print" id="pantauSekarang" hidden>

        <div class="pantau-kepala">

            <h2>Sedang Berlangsung</h2>

            <span class="pantau-badge" id="pantauJumlah">0</span>

        </div>

        <div class="pantau-daftar" id="pantauDaftar">

            <p class="pantau-kosong">Memuat…</p>

        </div>

    </section>

    <div class="hasil-summary">

        <div class="summary-card">

            <span>Total Siswa</span>

            <strong id="totalSiswa">0</strong>

        </div>

        <div class="summary-card">

            <span>Sedang Berlangsung</span>

            <strong id="sedangBerlangsung">0</strong>

        </div>

        <div class="summary-card">

            <span>Sudah Mengerjakan</span>

            <strong id="sudahMengerjakan">0</strong>

        </div>

        <div class="summary-card">

            <span id="labelLulus">Lulus</span>

            <strong id="jumlahLulus">0</strong>

        </div>

        <div class="summary-card">

            <span>Belum Mengerjakan</span>

            <strong id="belumMengerjakan">0</strong>

        </div>

    </div>

    <section class="analitik" id="analitik" hidden>

        <div class="analitik-kepala">

            <h2>Analitik Soal</h2>

            <button type="button" class="btn-back" id="btnCsv">Unduh CSV</button>

        </div>

        <div class="analitik-ringkas" id="analitikRingkas"></div>

        <div class="sebaran" id="sebaranNilai" hidden>
            <h3>Sebaran Nilai</h3>
            <div class="sebaran-plot" id="sebaranPlot"></div>
        </div>

        <div id="analitikSoal"></div>

    </section>

    <section class="koreksi" id="koreksiEssay" hidden>

        <h2>Koreksi Essay</h2>

        <p class="koreksi-sub">Baca jawaban uraian siswa, beri nilai 0–100 dan komentar. Nilai ujian langsung dihitung ulang.</p>

        <div id="koreksiDaftar" class="koreksi-daftar"></div>

    </section>


</section>
<style>
.koreksi{margin-top:28px;border:2px solid #111;border-radius:14px;background:#fffdf5;padding:20px}
.koreksi h2{margin:0 0 6px;font-size:20px}
.koreksi-sub{margin:0 0 16px;color:#555;font-size:14px}
.koreksi-daftar{display:grid;gap:16px}
.koreksi-kartu{border:2px solid var(--line,#111);border-radius:12px;background:var(--paper,#fff);color:var(--ink,#161616);padding:16px}
.koreksi-kepala{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:10px}
.koreksi-kepala strong{font-size:15px}
.koreksi-chip{font-size:12px;font-weight:800;border:2px solid #111;border-radius:999px;padding:3px 10px;background:#ffe98a}
.koreksi-chip--sudah{background:#b8f2c0}
.koreksi-soal{margin-top:12px}
.koreksi-soal-pertanyaan{font-weight:700;font-size:14px;margin:0 0 6px}
.koreksi-jawaban{border:2px dashed #bbb;border-radius:10px;padding:12px;background:#fafafa;white-space:pre-wrap;font-size:14px;line-height:1.5;margin:0 0 10px;max-height:220px;overflow:auto}
.koreksi-kosong{color:#888;font-style:italic;margin:0 0 10px;font-size:13px}
.koreksi-isi{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.koreksi-isi label{display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:800;color:#555}
.koreksi-isi input[type=number]{width:110px;border:2px solid #111;border-radius:8px;padding:9px 10px;font-size:15px;font-family:inherit}
.koreksi-isi input[type=text]{flex:1;min-width:200px;border:2px solid #111;border-radius:8px;padding:9px 10px;font-size:14px;font-family:inherit}
.koreksi-simpan{border:2px solid #111;border-radius:10px;background:#ffd60a;font-weight:800;padding:10px 18px;font-size:14px;cursor:pointer;min-height:42px}
.koreksi-simpan:hover{background:#ffdf4d}
.koreksi-simpan:disabled{opacity:.55;cursor:not-allowed}
@media (max-width:600px){.koreksi{padding:14px}.koreksi-isi input[type=text]{min-width:100%}}
</style>
<script>window.SESI_URL_LOGIN = <?php echo json_encode($peran === 'siswa' ? 'login-siswa.php' : 'login-guru.php'); ?>;</script>
<script src="assets/js/sesi.js"></script>
<script src="assets/js/notifikasi.js"></script>
<script src="hasil_ulangan.js"></script>
</body>
</html>
<?php endif; ?>