<?php
require_once __DIR__ . '/sesi.php';
require __DIR__ . '/koneksi.php';
require_once __DIR__ . '/kelas.php';
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  header('Location: login-guru.php');
  exit;
}
$nama_guru = $_SESSION['nama'] ?? 'Guru';
// session tidak ditulis lagi setelah titik ini: tutup agar request lain
// (css/js/api) tidak antre nunggu kunci session file.
session_write_close();

$daftar_ulangan = sb_ambil('ulangan', 'select=status') ?? [];
$jml_ulangan = count($daftar_ulangan);
$aktif = 0;
foreach ($daftar_ulangan as $u) { if (($u['status'] ?? '') === 'aktif') $aktif++; }

$daftar_soal = sb_ambil('soal', 'select=tipe_soal') ?? [];
$jml_soal = count($daftar_soal);
$hitung_tipe = [];
foreach ($daftar_soal as $s) {
  $t = trim($s['tipe_soal'] ?? '');
  if ($t === '') $t = 'lainnya';
  $hitung_tipe[$t] = ($hitung_tipe[$t] ?? 0) + 1;
}
$label_tipe = [
  'pilihan ganda' => 'Pilihan Ganda',
  'kompleks' => 'Kompleks',
  'isian' => 'Isian',
  'bs' => 'Benar-Salah',
  'essay' => 'Essay',
];
$urutan_tipe = ['pilihan ganda', 'kompleks', 'isian', 'bs', 'essay'];

$daftar_siswa = sb_ambil('users', 'peran=eq.siswa&select=kelas') ?? [];
$jml_siswa = count($daftar_siswa);
$hitung_kelas = [];
foreach ($daftar_siswa as $sw) {
  $k = trim($sw['kelas'] ?? '');
  if ($k === '' || $k === '-') $k = 'Tanpa kelas';
  $hitung_kelas[$k] = ($hitung_kelas[$k] ?? 0) + 1;
}
arsort($hitung_kelas);
$hitung_kelas = array_slice($hitung_kelas, 0, 4, true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
<style>
html, body {
    margin: 0;
    padding: 0;
    overflow-x: hidden;
}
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
.topbar{
  position:sticky;inset-block-start:0;z-index:20;
  border-block-end:var(--bd);
  background:color-mix(in oklab, var(--yellow) 90%, white 10%);
  backdrop-filter:blur(8px);
}
.topbar__in{
  max-width:1400px;margin:0 auto;box-sizing:border-box;
  display:flex;align-items:center;justify-content:space-between;gap:16px;
  /* boleh wrap SELALU, bukan cuma di <=900px. Tanpa ini menu meluber
     tepat di 1px atas breakpoint (mis. 901px) — batas breakpoint cuma
     menggeser masalahnya, bukan menghilangkannya. */
  flex-wrap:wrap;row-gap:8px;
  padding:10px var(--pad-x);
}
.brand{display:inline-flex;align-items:center;gap:8px;text-decoration:none;color:var(--ink);}
.brand__mark{
  display:grid;place-items:center;inline-size:38px;block-size:38px;
  background:var(--solid-bg,#161616);color:var(--on-solid,var(--yellow));border:var(--bd);border-radius:11px;
}
.brand__mark svg{inline-size:20px;block-size:20px;}
.brand__name{font-family:var(--display);font-weight:800;font-size:1.14rem;letter-spacing:-.03em;}
.nav{display:flex;align-items:center;gap:22px;margin:0;flex-wrap:wrap;justify-content:flex-end;}
.nav a{
  color:var(--ink);text-decoration:none;font-weight:600;font-size:.93rem;white-space:nowrap;
  background-image:linear-gradient(var(--ink),var(--ink));
  background-size:0% 2px;background-position:0 100%;background-repeat:no-repeat;
  padding-block-end:3px;transition:background-size .28s ease;
}
.nav a:hover,.nav a:focus-visible{background-size:100% 2px;}
.nav a:focus-visible{outline:3px solid var(--ink-line,var(--ink));outline-offset:4px;}
.nav a.nav--keluar{
  border:var(--bd);border-radius:999px;
  padding:8px 18px;background:var(--paper);
  box-shadow:2px 2px 0 var(--ink-shade,var(--ink));
  transition:transform .15s ease, box-shadow .15s ease;
}
.nav a.nav--keluar:hover{background:var(--paper);transform:translate(-1px,-1px);box-shadow:3px 3px 0 var(--ink-shade,var(--ink));}
.nav a.nav--keluar:active{transform:none;box-shadow:none;}
.entry{display:flex;align-items:center;gap:16px;}
.entry__link{color:var(--ink);text-decoration:none;font-weight:600;font-size:.93rem;}
.entry__link:hover,.entry__link:focus-visible{text-decoration:underline;text-underline-offset:3px;}

.dashboard {
    width: 100%;
    max-width: 1400px;
    margin: 0 auto;
    padding: 40px var(--pad-x) 70px;
    font-family: var(--ui);
    box-sizing: border-box;
}
.dashboard-header {
    margin-bottom: 35px;
}

.dashboard-header .eyebrow {
    color: var(--ink-soft);
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 8px;
}

.dashboard-header h1 {
    font-family: var(--display);
    font-size: clamp(42px, 6vw, 72px);
    line-height: .95;
    letter-spacing: -3px;
    color: var(--ink);
    margin: 0 0 15px;
}

.dashboard-header p {
    color: var(--ink-soft);
    font-size: 18px;
    line-height: 1.6;
    max-width:600px;
}
.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}
.stat-card {
    background: var(--ink);
    color: var(--paper);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 30px;

    min-height: 270px;

    box-shadow: 7px 8px 0 var(--line);

    font-family: var(--ui);
}
.stat-card h3 {
    color: var(--paper);

    font-size: 18px;
    font-weight: 600;

    margin: 0 0 18px;
}
.stat-number {
    font-family: var(--display);

    color: var(--yellow);

    font-size: clamp(55px, 6vw, 75px);
    font-weight: 800;

    line-height: .95;
    letter-spacing: -3px;

    margin-bottom: 22px;
}
.stat-number span {
    color: var(--paper);

    font-family: var(--ui);

    font-size: 20px;
    font-weight: 600;

    letter-spacing: -1px;

    margin-left: 6px;
}
.stat-line {
    height: 1px;
    background: #444;

    margin-bottom: 5px;
}
.stat-detail {
    display: flex;
    justify-content: space-between;
    align-items: center;

    padding: 13px 0;

    border-bottom: 1px solid #383838;

    color: var(--paper);

    font-size: 16px;
}
.stat-detail:last-child {
    border-bottom: none;
}

.stat-detail strong {
    color: var(--paper);
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
@media (max-width:900px) {

    .dashboard-stats {
        grid-template-columns: 1fr;
    }

    .dashboard-header h1 {
        letter-spacing: -2px;
    }

}

@media (max-width: 600px) {

    .dashboard {
        padding-top: 30px;
        padding-bottom: 34px;
    }

    .features {
        padding-top: 30px;
        padding-bottom: 44px;
    }

    .dashboard-header h1 {
        font-size: 42px;
    }

    .dashboard-header p {
        font-size: 16px;
    }

    .stat-card {
        min-height: auto;
        padding: 25px;
    }

}
.features {
    width: 100%;
    max-width: 1400px;
    box-sizing: border-box;
    margin: 0 auto;
    padding: 40px var(--pad-x) 70px;
    font-family: var(--ui);
}
.section-title {
    margin-bottom: 30px;
}
.section-title h2 {
    font-family: var(--display);
    color: var(--ink);
    font-size: clamp(40px, 5vw, 60px);
    line-height: .95;
    letter-spacing: -2px;
    margin: 0 0 12px;
}
.section-title p {
    color: var(--ink-soft);
    font-size: 18px;
    line-height: 1.5;
    margin: 0;
}
.feature-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}
.feature-card {
    background: var(--paper);
    color: var(--ink);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 30px;
    min-height: 240px;

    box-shadow: 7px 8px 0 var(--line);

    display: flex;
    flex-direction: column;

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 9px 13px 0 var(--line);
}
.feature-icon {
    width: 58px;
    height: 58px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--yellow);
    color: var(--ink);

    border: var(--bd);
    border-radius: 14px;

    font-size: 28px;

    margin-bottom: 22px;
}
.feature-icon svg {
    width: 30px;
    height: 30px;
}
#dasbor,
#fitur,
#akun {
    scroll-margin-top: 80px;
}
.feature-card h3 {
    font-family: var(--display);
    color: var(--ink);

    font-size: 28px;
    line-height: 1.1;
    letter-spacing: -1px;

    margin: 0 0 12px;
}
.feature-card p {
    color: var(--ink-soft);

    font-size: 16px;
    line-height: 1.6;

    margin: 0 0 25px;
}
.feature-card a {
    margin-top: auto;

    display: inline-flex;
    align-items: center;

    width: fit-content;

    color: var(--ink);

    font-size: 16px;
    font-weight: 800;

    text-decoration: none;

    border-bottom: 3px solid var(--yellow);

    padding-bottom: 4px;

    transition: .2s ease;
}
.feature-card a:hover {
    border-color: var(--ink-line,var(--ink));
    transform: translateX(4px);
}
.feature-card a:focus-visible {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 4px;
}
@media (max-width: 900px) {

    .feature-grid {
        grid-template-columns: 1fr;
    }

    .feature-card {
        min-height: auto;
    }

}
@media (max-width:900px) {

    .topbar__in {
        flex-wrap: wrap;
        row-gap: 10px;
    }

    .nav a[href^="#"] {
        display: none;
    }

}
@media (max-width: 600px) {

    .nav {
        gap: 12px;
        margin: 0;
    }

    .nav a {
        font-size: .82rem;
        white-space: nowrap;
    }

    .features {
        padding-top: 30px;
    }

    .section-title h2 {
        font-size: 42px;
        letter-spacing: -2px;
    }

    .section-title p {
        font-size: 16px;
    }

    .feature-card {
        padding: 25px;
    }
}
.stat-card:hover {
    
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}

.akun-panel {
    background: var(--paper);
    color: var(--ink);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 34px;

    box-shadow: 7px 8px 0 var(--line);

    margin-bottom: 22px;

    font-family: var(--ui);
}
.akun-panel h3 {
    font-family: var(--display);
    font-size: 30px;
    letter-spacing: -1px;

    margin: 0 0 8px;
}
.akun-panel > p {
    color: var(--ink-soft);

    font-size: 16px;
    line-height: 1.55;

    margin: 0 0 26px;

    max-width: 620px;
}
.akun-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr);
    gap: 22px;
    align-items: start;
}
.akun-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 20px;
}
.akun-field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.akun-field--lebar {
    grid-column: 1 / -1;
}
.akun-field label {
    font-size: 14px;
    font-weight: 700;
    color: var(--ink);
}
.akun-field input,
.akun-field select,
.akun-field textarea {
    font-family: var(--ui);
    font-size: 15px;
    color: var(--ink);

    border: var(--bd);
    border-radius: 12px;

    padding: 12px 14px;

    background: var(--cream);

    /* WAJIB: tanpa ini `width:100%` dan `min-height` menambah padding,
       sehingga field melebar keluar kartu (dan jadi terlalu tinggi). */
    box-sizing: border-box;
    width: 100%;
    max-width: 100%;
    min-height: 46px;

    transition: border-color .15s ease;
}
.akun-field input:focus-visible,
.akun-field select:focus-visible,
.akun-field textarea:focus-visible {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 3px;
}
.akun-field input[aria-invalid="true"],
.akun-field select[aria-invalid="true"],
.akun-field textarea[aria-invalid="true"] {
    border-color: #B42318;
    background: #FFF3F2;
}
.akun-salah {
    display: none;
    color: #B42318;
    font-size: 13px;
    font-weight: 700;
    margin: 0;
}
.akun-salah.tampil {
    display: block;
}
.akun-aksi {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;

    font-family: var(--ui);
    font-size: 15px;
    font-weight: 800;

    text-decoration: none;
    text-align: center;

    border: var(--bd);
    border-radius: 12px;

    padding: 13px 22px;

    cursor: pointer;

    transition: transform .15s ease, box-shadow .15s ease;
}
.btn svg {
    width: 18px;
    height: 18px;
}
.btn--utama {
    background: var(--yellow);
    color: var(--ink);

    box-shadow: 4px 4px 0 var(--line);
}
.btn--utama:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.btn--utama:active {
    transform: none;
    box-shadow: none;
}
.btn--utama:focus-visible {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 4px;
}
.btn--garis {
    background: var(--paper);
    color: var(--ink);

    box-shadow: 4px 4px 0 var(--line);
}
.btn--garis:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.btn--garis:focus-visible {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 4px;
}
.akun-backup {
    background: var(--cream);
    border: var(--bd);
    border-radius: 14px;

    padding: 24px;

    display: flex;
    flex-direction: column;
    gap: 16px;
}
.akun-backup p {
    color: var(--ink-soft);
    font-size: 15px;
    line-height: 1.55;
    margin: 0;
}
.akun-backup .btn {
    width: fit-content;
}
/* --- kelola akun siswa --- */
.akun-daftar {
    margin-top: 22px;
    border-top: var(--bd-soft);
    padding-top: 18px;
}
.akun-daftar h3 {
    margin: 0 0 12px;
}
.akun-tabel {
    width: 100%;
    border-collapse: collapse;
    font-size: 15px;
    /* border-collapse + width:100% tetap bisa melebar melewati kartu
       kalau isi sel tidak bisa menyusut. Batasi ke lebar induk. */
    box-sizing: border-box;
    max-width: 100%;
}
.akun-tabel th,
.akun-tabel td {
    text-align: left;
    padding: 9px 12px;
    border-bottom: 1px solid rgba(22, 22, 22, .12);
}
.akun-tabel th {
    font-family: var(--display, inherit);
    font-weight: 800;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--ink-soft);
}
.akun-tabel td:nth-child(3) {
    font-family: ui-monospace, monospace;
    font-size: 13.5px;
}
.akun-daftar p.kosong {
    color: var(--ink-soft);
    margin: 0;
}
.akun-hasil {
    margin: 12px 0 0;
    font-size: 14.5px;
    line-height: 1.6;
    white-space: pre-line;
}
.akun-hasil.ok { color: var(--green-deep, #0B7C3C); }
.akun-hasil.gagal { color: #B42318; }
.akun-backup textarea {
    font-family: var(--ui, inherit);
    font-size: 14.5px;
    border: var(--bd-soft);
    border-radius: 10px;
    padding: 10px 12px;
    width: 100%;
    box-sizing: border-box;
    resize: vertical;
    min-height: 110px;
}
@media (max-width: 600px) {
    .akun-tabel th:nth-child(3),
    .akun-tabel td:nth-child(3) {
        display: none;
    }
}
@media (max-width: 900px) {
    .akun-grid {
        grid-template-columns: 1fr;
    }
    /* Menu atas: banyak tautan nowrap, dan .topbar__in tidak boleh wrap,
       jadi "Log Out" terdorong keluar layar di tablet (768px). */
    .topbar__in {
        flex-wrap: wrap;
        row-gap: 8px;
    }
    .nav {
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 14px;
    }
}
@media (max-width: 600px) {
    .akun-panel {
        padding: 24px 20px;
    }
    .akun-form {
        grid-template-columns: 1fr;
    }
    .akun-backup .btn {
        width: 100%;
    }
    /* tabel daftar akun tidak bisa menyusut di bawah lebar isinya;
       beri gulir sendiri supaya tidak menembus kartu. */
    .akun-daftar {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .akun-tabel {
        font-size: 13px;
    }
    .akun-tabel th,
    .akun-tabel td {
        padding: 8px;
    }
    .akun-tabel .btn {
        padding: 8px 12px;
        font-size: .8rem;
    }
}

    </style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Guru · Ujianku</title>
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

   <header class="topbar">
    <div class="wrap topbar__in">
      <a class="brand" href="#atas" id="atas">
        <span class="brand__mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/>
            <path d="M22 10v6"/>
            <path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>
          </svg>
        </span>
        <span class="brand__name">Ujianku</span>
      </a>

      <nav class="nav" aria-label="Navigasi utama">
        <a href="#dasbor">Dasbor</a>
        <a href="#fitur">Fitur</a>
        <a href="kelola_soal.php">Kelola Soal</a>
        <a href="#pengumuman">Pengumuman</a>
        <a href="#akun-siswa">Akun Siswa</a>
        <a href="#akun">Akun</a>
        <a href="logout.php" class="nav--keluar">Log Out</a>
      </nav>
    </div>
  </header>

    <main class="dashboard" id="dasbor">

    <section class="dashboard-header">

        <p class="eyebrow">Dashboard Guru</p>

        <h1>Selamat Datang, <?php echo htmlspecialchars($nama_guru); ?></h1>

        <p>
            Kelola ulangan, soal, dan hasil siswa
            dari satu tempat.
        </p>

    </section>


    <section class="dashboard-stats">

        <!-- JUMLAH ULANGAN -->
        <div class="stat-card">

            <h3>Ulangan</h3>

            <div class="stat-number">
                <?php echo $jml_ulangan; ?><span>ulangan</span>
            </div>

            <div class="stat-line"></div>

            <div class="stat-detail">
                <span>Aktif</span>
                <strong><?php echo $aktif; ?></strong>
            </div>

            <div class="stat-detail">
                <span>Nonaktif</span>
                <strong><?php echo $jml_ulangan - $aktif; ?></strong>
            </div>

        </div>


        <!-- JUMLAH SOAL -->
        <div class="stat-card">

            <h3>Soal</h3>

            <div class="stat-number">
                <?php echo $jml_soal; ?><span>soal</span>
            </div>

            <div class="stat-line"></div>

            <?php foreach ($urutan_tipe as $kode_tipe): ?>
            <div class="stat-detail">
                <span><?php echo $label_tipe[$kode_tipe]; ?></span>
                <strong><?php echo $hitung_tipe[$kode_tipe] ?? 0; ?></strong>
            </div>
            <?php endforeach; ?>
            <?php foreach ($hitung_tipe as $kode_tipe => $jumlah_tipe): ?>
                <?php if (!isset($label_tipe[$kode_tipe])): ?>
            <div class="stat-detail">
                <span><?php echo htmlspecialchars($kode_tipe); ?></span>
                <strong><?php echo $jumlah_tipe; ?></strong>
            </div>
                <?php endif; ?>
            <?php endforeach; ?>

        </div>

        <div class="stat-card">

            <h3>Siswa</h3>

            <div class="stat-number">
                <?php echo $jml_siswa; ?><span>siswa</span>
            </div>

            <div class="stat-line"></div>

            <?php if ($hitung_kelas): ?>
                <?php foreach ($hitung_kelas as $nama_kelas => $jumlah_kelas): ?>
            <div class="stat-detail">
                <span><?php echo htmlspecialchars($nama_kelas); ?></span>
                <strong><?php echo $jumlah_kelas; ?></strong>
            </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="stat-detail">
                <span>Belum ada siswa</span>
                <strong>0</strong>
            </div>
            <?php endif; ?>

        </div>

    </section>

        <section class="features" id="fitur">

            <div class="section-title">
                <h2>Fitur Guru</h2>
                <p>Kelola kebutuhan ulangan siswa.</p>
            </div>


            <div class="feature-grid">

                <div class="feature-card">

                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <rect x="3" y="3" width="18" height="18" rx="3"/>
                            <line x1="12" y1="8" x2="12" y2="16"/>
                            <line x1="8" y1="12" x2="16" y2="12"/>
                        </svg>
                    </div>

                    <h3>Buat Ulangan</h3>

                    <p>
                        Mulai ulangan baru: nama,
                        mata pelajaran, dan waktunya.
                    </p>

                    <a href="buat_ulangan.php">
                        Buat Ulangan →
                    </a>

                </div>

                <div class="feature-card">

                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                        </svg>
                    </div>

                    <h3>Susun Soal</h3>

                    <p>
                        Buat dan kelola soal pilihan
                        ganda, kompleks, isian,
                        dan lainnya.
                    </p>

                    <a href="kelola_soal.php">
                        Kelola Soal →
                    </a>

                </div>

                <div class="feature-card">

                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </div>

                    <h3>Jadwal Ulangan</h3>

                    <p>
                        Atur jadwal, mode game,
                        acak soal, dan pembahasan.
                    </p>

                    <a href="jadwal_ulangan.php">
                        Atur Jadwal →
                    </a>

                </div>

                <div class="feature-card">

                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <line x1="18" y1="20" x2="18" y2="10"/>
                            <line x1="12" y1="20" x2="12" y2="4"/>
                            <line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
                    </div>

                    <h3>Hasil &amp; Analitik</h3>

                    <p>
                        Lihat nilai siswa dan
                        analitik tiap soal.
                    </p>

                    <a href="hasil_ulangan.php">
                        Lihat Hasil →
                    </a>

                </div>

            </div>

        </section>

        <section id="pengumuman">

            <div class="section-title">
                <h2>Pengumuman</h2>
                <p>Tulis info singkat untuk siswa — muncul langsung di dasbor mereka.</p>
            </div>

            <div class="akun-panel">

                <div class="akun-grid">
                    <div>
                        <h3>Tulis Pengumuman</h3>
                        <form id="formPengumuman" novalidate autocomplete="off">
                            <div class="akun-field">
                                <label for="pgmJudul">Judul</label>
                                <input type="text" id="pgmJudul" maxlength="120" required
                                    placeholder="Contoh: Ulangan Bab 3 hari Jumat">
                            </div>
                            <div class="akun-field">
                                <label for="pgmIsi">Isi</label>
                                <textarea id="pgmIsi" rows="4" maxlength="2000" required
                                    placeholder="Tulis isi pengumuman di sini…"></textarea>
                            </div>
                            <div class="akun-field">
                                <label for="pgmKelas">Untuk Kelas <small>(kosongkan = semua kelas)</small></label>
                                <select id="pgmKelas">
                    <?= kelas_options('Semua kelas') ?>
                </select>
                            </div>
                            <div class="akun-aksi">
                                <button type="submit" class="btn btn--utama" id="tombolPengumuman">Pasang Pengumuman</button>
                            </div>
                        </form>
                    </div>
                    <div class="akun-backup">
                        <h3>Pengumuman Aktif <span style="opacity:.6">(<span id="pgmJumlah">0</span>)</span></h3>
                        <div id="pgmDaftar"><p class="kosong">Memuat…</p></div>
                    </div>
                </div>

            </div>

        </section>

        <section id="akun-siswa">

            <div class="section-title">
                <h2>Akun Siswa</h2>
                <p>Buatkan akun login siswa langsung dari sini — tidak perlu lewat database lagi.</p>
            </div>

            <div class="akun-panel">

                <div class="akun-grid">

                    <div>
                        <h3>Buat Akun Baru</h3>
                        <p>
                            Isi nama dan kelas siswa. Password boleh dikosongkan,
                            otomatis jadi <strong>siswa123</strong>.
                        </p>

                        <form class="akun-form" id="formBuatAkun" novalidate autocomplete="off">
                            <div class="akun-field">
                                <label for="akunNama">Nama Siswa</label>
                                <input type="text" id="akunNama" name="akunNama" required maxlength="60">
                            </div>

                            <div class="akun-field">
                                <label for="akunKelas">Kelas</label>
                                <select id="akunKelas" name="akunKelas" required>
                    <?= kelas_options('Pilih kelas') ?>
                </select>
                            </div>

                            <div class="akun-field">
                                <label for="akunPassword">Password <small>(opsional)</small></label>
                                <input type="text" id="akunPassword" name="akunPassword" placeholder="kosongkan = siswa123" maxlength="60">
                            </div>

                            <div class="akun-aksi">
                                <button type="submit" class="btn btn--utama" id="tombolBuatAkun">
                                    Buat Akun
                                </button>
                            </div>

                            <p class="akun-hasil" id="hasilAkun" hidden></p>
                        </form>
                    </div>

                    <div class="akun-backup">
                        <h3>Buat Banyak Sekaligus</h3>
                        <p>
                            Satu siswa per baris, format:
                            <strong>Nama | Kelas</strong>
                        </p>

                        <form id="formBuatAkunBanyak" novalidate autocomplete="off">
                            <textarea id="akunBanyak" rows="6"
                                placeholder="Debby | XI RPL 2&#10;Steve | XI RPL 1&#10;Alya | X TKJ 3"></textarea>

                            <div class="akun-field akun-field--lebar" style="margin-top:12px">
                                <label for="akunPasswordBanyak">Password untuk semua <small>(opsional)</small></label>
                                <input type="text" id="akunPasswordBanyak" placeholder="kosongkan = siswa123" maxlength="60">
                            </div>

                            <div class="akun-aksi">
                                <button type="submit" class="btn btn--garis" id="tombolBuatAkunBanyak">
                                    Buat Semua Akun
                                </button>
                            </div>

                            <p class="akun-hasil" id="hasilAkunBanyak" hidden></p>
                        </form>
                    </div>

                </div>

                <div class="akun-daftar">
                    <h3>Daftar Akun Siswa (<span id="akunJumlah">0</span>)</h3>
                    <div id="akunDaftar"><p class="kosong">Memuat…</p></div>
                </div>

            </div>

        </section>

        <section id="akun">

            <div class="section-title">
                <h2>Akun &amp; Keamanan</h2>
                <p>Kelola password dan salin cadangan data kamu.</p>
            </div>

            <div class="akun-panel">

                <div class="akun-grid">

                    <div>
                        <h3>Ganti Password</h3>
                        <p>
                            Perbarui password akun kamu secara berkala
                            demi keamanan data ulangan.
                        </p>

                        <form class="akun-form" id="formGantiPassword" novalidate autocomplete="off">
                            <div class="akun-field">
                                <label for="passwordLama">Password Lama</label>
                                <input type="password" id="passwordLama" name="passwordLama"
                                    autocomplete="current-password" required>
                            </div>

                            <div class="akun-field">
                                <label for="passwordBaru">Password Baru</label>
                                <input type="password" id="passwordBaru" name="passwordBaru"
                                    autocomplete="new-password" data-password-meter required>
                            </div>

                            <div class="akun-field akun-field--lebar">
                                <label for="passwordKonfirmasi">Ulangi Password Baru</label>
                                <input type="password" id="passwordKonfirmasi" name="passwordKonfirmasi"
                                    autocomplete="new-password" required>
                                <p class="akun-salah" id="pesanKonfirmasi" role="alert">Konfirmasi password tidak sama dengan password baru.</p>
                            </div>

                            <div class="akun-aksi">
                                <button type="submit" class="btn btn--utama" id="tombolGantiPassword">
                                    Simpan Password Baru
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="akun-backup">
                        <h3>Unduh Backup Data</h3>
                        <p>
                            Salinan semua data dalam format JSON —
                            berguna untuk arsip atau pemindahan data.
                        </p>
                        <a class="btn btn--garis" href="api/backup.php">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            Unduh Backup Data
                        </a>
                    </div>

                </div>

            </div>

        </section>

    </main>

    <script>window.SESI_URL_LOGIN = "login-guru.php";</script>
    <script src="assets/js/sesi.js"></script>
    <script src="assets/js/tombol-loading.js"></script>
    <script src="assets/js/notifikasi.js"></script>
    <script src="assets/js/password.js?v=2"></script>
    <script>
    (function () {
        var form = document.getElementById("formGantiPassword");
        if (!form) return;

        var lama = document.getElementById("passwordLama");
        var baru = document.getElementById("passwordBaru");
        var konfirmasi = document.getElementById("passwordKonfirmasi");
        var pesanKonfirmasi = document.getElementById("pesanKonfirmasi");
        var tombol = document.getElementById("tombolGantiPassword");

        function cekKonfirmasi() {
            var salah = baru.value !== "" && konfirmasi.value !== "" && baru.value !== konfirmasi.value;
            konfirmasi.setAttribute("aria-invalid", salah ? "true" : "false");
            pesanKonfirmasi.classList.toggle("tampil", salah);
            return !salah;
        }

        baru.addEventListener("input", cekKonfirmasi);
        konfirmasi.addEventListener("input", cekKonfirmasi);

        form.addEventListener("submit", async function (e) {
            e.preventDefault();

            if (!lama.value || !baru.value || !konfirmasi.value) {
                TombolLoading.mati(tombol);
                Notifikasi.peringatan("Semua kolom password wajib diisi.");
                return;
            }
            if (baru.value.length < 6) {
                TombolLoading.mati(tombol);
                Notifikasi.peringatan("Password baru minimal 6 karakter.");
                return;
            }
            if (baru.value !== konfirmasi.value) {
                TombolLoading.mati(tombol);
                cekKonfirmasi();
                Notifikasi.peringatan("Konfirmasi password tidak sama dengan password baru.");
                konfirmasi.focus();
                return;
            }

            try {
                var res = await fetch("api/profil.php?aksi=ganti_password", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ lama: lama.value, baru: baru.value })
                });
                var data = await res.json();
                if (!data.ok) {
                    Notifikasi.gagal(data.pesan || "Gagal mengganti password.");
                    return;
                }
                Notifikasi.sukses(data.pesan || "Password berhasil diganti.");
                form.reset();
                konfirmasi.removeAttribute("aria-invalid");
                pesanKonfirmasi.classList.remove("tampil");
            } catch (err) {
                Notifikasi.gagal("Gagal menghubungi server. Coba lagi.");
            } finally {
                TombolLoading.mati(tombol);
            }
        });
    })();
    </script>

    <script>
    // ============ kelola akun siswa ============
    (function () {
        var API = "api/akun.php";

        var formSatu = document.getElementById("formBuatAkun");
        var formBanyak = document.getElementById("formBuatAkunBanyak");
        var hasilSatu = document.getElementById("hasilAkun");
        var hasilBanyak = document.getElementById("hasilAkunBanyak");
        var wadahDaftar = document.getElementById("akunDaftar");
        var jumlahEl = document.getElementById("akunJumlah");

        function tampilkan(el, teks, kelas) {
            el.hidden = false;
            el.textContent = teks;
            el.className = "akun-hasil " + (kelas || "");
        }

        async function muatDaftar() {
            try {
                var res = await fetch(API + "?aksi=daftar");
                var data = await res.json();
                if (!data.ok) {
                    wadahDaftar.innerHTML = '<p class="kosong">Gagal memuat daftar akun.</p>';
                    return;
                }
                var rows = data.data || [];
                jumlahEl.textContent = rows.length;
                if (!rows.length) {
                    wadahDaftar.innerHTML = '<p class="kosong">Belum ada akun siswa. Buat yang pertama lewat form di atas.</p>';
                    return;
                }
                var html = '<table class="akun-tabel"><thead><tr>' +
                    "<th>Nama</th><th>Kelas</th><th>User ID</th><th>Aksi</th></tr></thead><tbody>";
                rows.forEach(function (s) {
                    html += "<tr><td>" + escapeNama(s.nama) + "</td><td>" +
                        escapeNama(s.kelas || "-") + "</td><td>" + s.userid + "</td>" +
                        '<td><button type="button" class="mini-btn reset-pass" data-userid="' + s.userid +
                        '" data-nama="' + escapeNama(s.nama) + '">Reset Password</button></td></tr>';
                });
                html += "</tbody></table>";
                wadahDaftar.innerHTML = html;
            } catch (e) {
                wadahDaftar.innerHTML = '<p class="kosong">Gagal menghubungi server.</p>';
            }
        }

        // reset password satu siswa (delegasi klik)
        wadahDaftar.addEventListener("click", async function (e) {
            var tombol = e.target.closest(".reset-pass");
            if (!tombol) return;
            var userid = tombol.getAttribute("data-userid");
            var nama = tombol.getAttribute("data-nama");
            var baru = prompt("Password baru untuk " + nama + ":\n(kosongkan = siswa123)");
            if (baru === null) return; // batal
            baru = baru.trim();
            if (baru && (baru.length < 4 || baru.length > 60)) {
                Notifikasi.gagal("Password harus 4-60 karakter.");
                return;
            }
            tombol.disabled = true;
            try {
                var res = await fetch(API + "?aksi=reset", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ userid: Number(userid), password: baru })
                });
                var data = await res.json();
                if (!data.ok) {
                    Notifikasi.gagal(data.pesan || "Gagal mereset password.");
                    return;
                }
                Notifikasi.sukses(data.pesan + " — password baru: " + data.password);
            } catch (err) {
                Notifikasi.gagal("Gagal menghubungi server. Coba lagi.");
            } finally {
                tombol.disabled = false;
            }
        });

        function escapeNama(s) {
            return String(s).replace(/[&<>"']/g, function (c) {
                return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
            });
        }

        formSatu.addEventListener("submit", async function (e) {
            e.preventDefault();
            var tombol = document.getElementById("tombolBuatAkun");
            var nama = document.getElementById("akunNama").value.trim();
            var kelas = document.getElementById("akunKelas").value.trim();
            var pass = document.getElementById("akunPassword").value.trim();

            if (!nama || !kelas) {
                tampilkan(hasilSatu, "Nama dan kelas wajib diisi.", "gagal");
                return;
            }

            tombol.disabled = true;
            try {
                var res = await fetch(API + "?aksi=buat", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ nama: nama, kelas: kelas, password: pass })
                });
                var data = await res.json();
                if (!data.ok) {
                    var pesanGagal = (data.hasil && data.hasil[0] && data.hasil[0].pesan) || data.pesan || "Gagal membuat akun.";
                    tampilkan(hasilSatu, pesanGagal, "gagal");
                    return;
                }
                var r = data.hasil[0];
                tampilkan(hasilSatu,
                    "Akun dibuat! Login dengan: " + r.pesan +
                    " — password: " + r.password, "ok");
                formSatu.reset();
                Notifikasi.sukses("Akun " + r.pesan + " berhasil dibuat.");
                await muatDaftar();
            } catch (err) {
                tampilkan(hasilSatu, "Gagal menghubungi server. Coba lagi.", "gagal");
            } finally {
                tombol.disabled = false;
            }
        });

        formBanyak.addEventListener("submit", async function (e) {
            e.preventDefault();
            var tombol = document.getElementById("tombolBuatAkunBanyak");
            var isi = document.getElementById("akunBanyak").value;
            var passBanyak = document.getElementById("akunPasswordBanyak").value.trim();

            var daftar = isi.split("\n").map(function (baris) {
                var bagian = baris.split("|");
                return {
                    nama: (bagian[0] || "").trim(),
                    kelas: (bagian[1] || "").trim()
                };
            }).filter(function (a) { return a.nama && a.kelas; });

            if (!daftar.length) {
                tampilkan(hasilBanyak, "Tidak ada baris valid. Format: Nama | Kelas", "gagal");
                return;
            }
            if (passBanyak) daftar.forEach(function (a) { a.password = passBanyak; });

            tombol.disabled = true;
            try {
                var res = await fetch(API + "?aksi=buat", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ daftar: daftar })
                });
                var data = await res.json();
                var teks = (data.hasil || []).map(function (r) {
                    return (r.ok ? "✓ " : "✗ ") + r.pesan;
                }).join("\n");
                tampilkan(hasilBanyak,
                    data.sukses + " akun dibuat.\n" + teks,
                    data.ok ? "ok" : "gagal");
                if (data.ok) {
                    document.getElementById("akunBanyak").value = "";
                    Notifikasi.sukses(data.sukses + " akun siswa berhasil dibuat.");
                    await muatDaftar();
                }
            } catch (err) {
                tampilkan(hasilBanyak, "Gagal menghubungi server. Coba lagi.", "gagal");
            } finally {
                tombol.disabled = false;
            }
        });

        muatDaftar();
    })();
    </script>

    <script>
    // ============ papan pengumuman ============
    (function () {
        var API = "api/pengumuman.php";
        var form = document.getElementById("formPengumuman");
        var daftar = document.getElementById("pgmDaftar");
        var jumlahEl = document.getElementById("pgmJumlah");
        if (!form) return;

        function esc(s) {
            return String(s).replace(/[&<>"']/g, function (c) {
                return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
            });
        }

        function tanggal(iso) {
            try {
                return new Date(iso).toLocaleDateString("id-ID",
                    { day: "numeric", month: "short", year: "numeric" });
            } catch (e) { return ""; }
        }

        async function muat() {
            try {
                var res = await fetch(API + "?aksi=daftar");
                var data = await res.json();
                if (!data.ok) {
                    daftar.innerHTML = '<p class="kosong">' + esc(data.pesan || "Gagal memuat pengumuman.") + '</p>';
                    return;
                }
                var rows = data.data || [];
                jumlahEl.textContent = rows.length;
                if (!rows.length) {
                    daftar.innerHTML = '<p class="kosong">Belum ada pengumuman. Tulis yang pertama di form sebelah.</p>';
                    return;
                }
                var html = "";
                rows.forEach(function (p) {
                    html += '<div class="pgm-item">' +
                        '<div class="pgm-kepala"><strong>' + esc(p.judul) + '</strong>' +
                        '<button type="button" class="mini-btn pgm-hapus" data-id="' + p.pengumumanid + '">Hapus</button></div>' +
                        '<p class="pgm-isi">' + esc(p.isi).replace(/\n/g, "<br>") + '</p>' +
                        '<p class="pgm-meta">' + (p.kelas_target ? "Kelas " + esc(p.kelas_target) : "Semua kelas") +
                        " · " + tanggal(p.dibuat) + '</p>' +
                        '</div>';
                });
                daftar.innerHTML = html;
            } catch (e) {
                daftar.innerHTML = '<p class="kosong">Gagal menghubungi server.</p>';
            }
        }

        daftar.addEventListener("click", async function (e) {
            var tombol = e.target.closest(".pgm-hapus");
            if (!tombol) return;
            if (!confirm("Hapus pengumuman ini?")) return;
            tombol.disabled = true;
            try {
                var res = await fetch(API + "?aksi=hapus", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ id: Number(tombol.dataset.id) })
                });
                var data = await res.json();
                if (!data.ok) {
                    Notifikasi.gagal(data.pesan || "Gagal menghapus.");
                    tombol.disabled = false;
                    return;
                }
                Notifikasi.sukses("Pengumuman dihapus.");
                await muat();
            } catch (err) {
                tombol.disabled = false;
                Notifikasi.gagal("Gagal menghubungi server.");
            }
        });

        form.addEventListener("submit", async function (e) {
            e.preventDefault();
            var tombol = document.getElementById("tombolPengumuman");
            var judul = document.getElementById("pgmJudul").value.trim();
            var isi = document.getElementById("pgmIsi").value.trim();
            var kelas = document.getElementById("pgmKelas").value.trim();
            if (!judul || !isi) {
                Notifikasi.peringatan("Judul dan isi wajib diisi.");
                return;
            }
            tombol.disabled = true;
            try {
                var res = await fetch(API + "?aksi=buat", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ judul: judul, isi: isi, kelas: kelas })
                });
                var data = await res.json();
                if (!data.ok) {
                    Notifikasi.gagal(data.pesan || "Gagal memasang pengumuman.");
                    return;
                }
                Notifikasi.sukses("Pengumuman terpasang.");
                form.reset();
                await muat();
            } catch (err) {
                Notifikasi.gagal("Gagal menghubungi server.");
            } finally {
                tombol.disabled = false;
            }
        });

        muat();
    })();
    </script>
</body>
</html>