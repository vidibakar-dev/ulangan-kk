<?php
require_once __DIR__ . '/sesi.php';
require __DIR__ . '/koneksi.php';
require_once __DIR__ . '/kelas.php';
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'admin') {
  header('Location: login-admin.php');
  exit;
}
$nama_admin = $_SESSION['nama'] ?? 'Admin';
// session tidak ditulis lagi setelah titik ini: tutup agar request lain
// (css/js/api) tidak antre nunggu kunci session file.
session_write_close();

$daftar_guru  = sb_ambil('users', 'peran=eq.guru&select=nama') ?? [];
$jml_guru     = count($daftar_guru);

$daftar_admin = sb_ambil('users', 'peran=eq.admin&select=nama') ?? [];
$jml_admin    = count($daftar_admin);

$daftar_siswa = sb_ambil('users', 'peran=eq.siswa&select=kelas') ?? [];
$jml_siswa    = count($daftar_siswa);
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
  --bd-soft:1px solid rgba(20,20,20,.16);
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
  /* boleh wrap SELALU — lihat catatan di guru.php */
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
.brand__tag{
  font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;
  border:var(--bd);border-radius:999px;padding:3px 10px;background:var(--paper);
}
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
.stat-detail:last-child { border-bottom: none; }
.stat-detail strong {
    color: var(--paper);
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.stat-card:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
@media (max-width:900px) {
    .dashboard-stats { grid-template-columns: 1fr; }
    .dashboard-header h1 { letter-spacing: -2px; }
}
@media (max-width: 600px) {
    .dashboard { padding-top: 30px; padding-bottom: 34px; }
    .dashboard-header h1 { font-size: 42px; }
    .dashboard-header p { font-size: 16px; }
    .stat-card { min-height: auto; padding: 25px; }
}
.section-title { margin: 46px 0 30px; }
.section-title h2 {
    font-family: var(--display);
    color: var(--ink);
    font-size: clamp(32px, 4vw, 48px);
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
.akun-field--lebar { grid-column: 1 / -1; }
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

    /* WAJIB: tanpa ini width:100% + min-height menambah padding,
       field melebar keluar kartu dan jadi terlalu tinggi. */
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
.akun-salah.tampil { display: block; }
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
.btn svg { width: 18px; height: 18px; }
.btn--utama {
    background: var(--yellow);
    color: var(--ink);
    box-shadow: 4px 4px 0 var(--line);
}
.btn--utama:hover { transform: translate(2px, 2px); box-shadow: 2px 2px 0 var(--line); }
.btn--utama:active { transform: none; box-shadow: none; }
.btn--utama:focus-visible { outline: 3px solid var(--ink-line,var(--ink)); outline-offset: 4px; }
.btn--garis {
    background: var(--paper);
    color: var(--ink);
    box-shadow: 4px 4px 0 var(--line);
}
.btn--garis:hover { transform: translate(2px, 2px); box-shadow: 2px 2px 0 var(--line); }
.btn--garis:focus-visible { outline: 3px solid var(--ink-line,var(--ink)); outline-offset: 4px; }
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
.akun-backup .btn { width: fit-content; }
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
    background: var(--paper);
    color: var(--ink);
}
.akun-daftar {
    margin-top: 22px;
    border-top: var(--bd-soft);
    padding-top: 18px;
}
.akun-daftar h3 { margin: 0 0 12px; }
.akun-tabel {
    width: 100%;
    border-collapse: collapse;
    font-size: 15px;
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
.akun-tabel .sel-aksi { display: flex; gap: 8px; flex-wrap: wrap; }
.mini-btn {
    font-family: var(--ui);
    font-size: 13px;
    font-weight: 700;
    border: var(--bd);
    border-radius: 9px;
    padding: 6px 11px;
    background: var(--paper);
    color: var(--ink);
    cursor: pointer;
}
.mini-btn:hover { transform: translate(1px, 1px); }
.mini-btn--bahaya { color: #B42318; border-color: #B42318; }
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
@media (max-width: 900px) {
    .akun-grid { grid-template-columns: 1fr; }
}
@media (max-width:900px) {
    .topbar__in { flex-wrap: wrap; row-gap: 10px; }
    .nav a[href^="#"] { display: none; }
}
@media (max-width: 600px) {
    .nav { gap: 12px; margin: 0; }
    .nav a { font-size: .82rem; white-space: nowrap; }
    .akun-panel { padding: 24px 20px; }
    .akun-form { grid-template-columns: 1fr; }
    .akun-backup .btn { width: 100%; }
    .akun-tabel th:nth-child(3),
    .akun-tabel td:nth-child(3) { display: none; }
    /* tabel akun tidak bisa menyusut di bawah lebar isinya; beri gulir
       supaya kolom AKSI tidak terpotong di layar kecil. */
    .akun-daftar { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .akun-tabel { font-size: 13px; }
    .akun-tabel th,
    .akun-tabel td { padding: 8px; }
    .akun-tabel .btn { padding: 8px 12px; font-size: .8rem; }
}
/* ============================================================
   PERBAIKAN: menu atas meluber di lebar tablet (<=900px).
   .nav berisi banyak tautan nowrap dan .topbar__in tidak boleh
   wrap, jadi tautan "Log Out" terdorong keluar layar.
   ============================================================ */
@media (max-width: 900px) {
    .topbar__in { flex-wrap: wrap; row-gap: 8px; }
    .nav { flex-wrap: wrap; gap: 14px; justify-content: flex-end; }
}
</style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin · Ujianku</title>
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
        <span class="brand__tag">Admin</span>
      </a>

      <nav class="nav" aria-label="Navigasi utama">
        <a href="#dasbor">Dasbor</a>
        <a href="#akun-guru">Akun Guru</a>
        <a href="#akun-siswa">Akun Siswa</a>
        <a href="#akun">Keamanan</a>
        <a href="logout.php" class="nav--keluar">Log Out</a>
      </nav>
    </div>
  </header>

    <main class="dashboard" id="dasbor">

    <section class="dashboard-header">
        <p class="eyebrow">Dashboard Admin</p>
        <h1>Selamat Datang, <?php echo htmlspecialchars($nama_admin); ?></h1>
        <p>
            Kelola akun guru dan siswa di sini — buat akun baru,
            reset password, atau hapus akun yang tidak terpakai.
        </p>
    </section>

    <section class="dashboard-stats">

        <div class="stat-card">
            <h3>Guru</h3>
            <div class="stat-number">
                <?php echo $jml_guru; ?><span>guru</span>
            </div>
            <div class="stat-line"></div>
            <div class="stat-detail">
                <span>Akun guru aktif</span>
                <strong><?php echo $jml_guru; ?></strong>
            </div>
            <div class="stat-detail">
                <span>Admin</span>
                <strong><?php echo $jml_admin; ?></strong>
            </div>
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

        <div class="stat-card">
            <h3>Peran</h3>
            <div class="stat-number">
                <?php echo $jml_guru + $jml_siswa + $jml_admin; ?><span>akun</span>
            </div>
            <div class="stat-line"></div>
            <div class="stat-detail">
                <span>Guru</span>
                <strong><?php echo $jml_guru; ?></strong>
            </div>
            <div class="stat-detail">
                <span>Siswa</span>
                <strong><?php echo $jml_siswa; ?></strong>
            </div>
            <div class="stat-detail">
                <span>Admin</span>
                <strong><?php echo $jml_admin; ?></strong>
            </div>
        </div>

    </section>

    <!-- ==================== AKUN GURU ==================== -->
    <section id="akun-guru">
        <div class="section-title">
            <h2>Akun Guru</h2>
            <p>Buat akun guru baru supaya mereka bisa masuk lewat halaman login guru.</p>
        </div>

        <div class="akun-panel">
            <div class="akun-grid">
                <div>
                    <h3>Buat Akun Guru</h3>
                    <p>
                        Isi nama guru. Password boleh dikosongkan,
                        otomatis jadi <strong>guru123</strong>.
                    </p>

                    <form class="akun-form" id="formGuru" novalidate autocomplete="off">
                        <div class="akun-field akun-field--lebar">
                            <label for="guruNama">Nama Guru</label>
                            <input type="text" id="guruNama" name="guruNama" required maxlength="60" placeholder="Contoh: Bu Suci Miasih">
                        </div>
                        <div class="akun-field akun-field--lebar">
                            <label for="guruPassword">Password <small>(opsional)</small></label>
                            <input type="text" id="guruPassword" name="guruPassword" placeholder="kosongkan = guru123" maxlength="60">
                        </div>
                        <div class="akun-aksi">
                            <button type="submit" class="btn btn--utama" id="tombolGuru">Buat Akun Guru</button>
                        </div>
                        <p class="akun-hasil" id="hasilGuru" hidden></p>
                    </form>
                </div>

                <div class="akun-backup">
                    <h3>Buat Banyak Sekaligus</h3>
                    <p>
                        Satu guru per baris, format:
                        <strong>Nama</strong> atau <strong>Nama | Password</strong>
                    </p>
                    <form id="formGuruBanyak" novalidate autocomplete="off">
                        <textarea id="guruBanyak" rows="6"
                            placeholder="Bu Suci Miasih&#10;Pak Budi | guru123&#10;Bu Rina"></textarea>
                        <div class="akun-field akun-field--lebar" style="margin-top:12px">
                            <label for="guruPasswordBanyak">Password untuk semua <small>(opsional)</small></label>
                            <input type="text" id="guruPasswordBanyak" placeholder="kosongkan = guru123" maxlength="60">
                        </div>
                        <div class="akun-aksi">
                            <button type="submit" class="btn btn--garis" id="tombolGuruBanyak">Buat Semua Guru</button>
                        </div>
                        <p class="akun-hasil" id="hasilGuruBanyak" hidden></p>
                    </form>
                </div>
            </div>

            <div class="akun-daftar">
                <h3>Daftar Akun Guru (<span id="guruJumlah">0</span>)</h3>
                <div id="daftarGuru"><p class="kosong">Memuat...</p></div>
            </div>
        </div>
    </section>

    <!-- ==================== AKUN SISWA ==================== -->
    <section id="akun-siswa">
        <div class="section-title">
            <h2>Akun Siswa</h2>
            <p>Buat akun login siswa, atau rapikan akun yang sudah ada.</p>
        </div>

        <div class="akun-panel">
            <div class="akun-grid">
                <div>
                    <h3>Buat Akun Siswa</h3>
                    <p>
                        Isi nama dan kelas siswa. Password boleh dikosongkan,
                        otomatis jadi <strong>siswa123</strong>.
                    </p>

                    <form class="akun-form" id="formSiswa" novalidate autocomplete="off">
                        <div class="akun-field">
                            <label for="siswaNama">Nama Siswa</label>
                            <input type="text" id="siswaNama" name="siswaNama" required maxlength="60">
                        </div>
                        <div class="akun-field">
                            <label for="siswaKelas">Kelas</label>
                            <select id="siswaKelas" name="siswaKelas" required>
                            <?php echo kelas_options('Pilih kelas'); ?>
                        </select>
                        </div>
                        <div class="akun-field akun-field--lebar">
                            <label for="siswaPassword">Password <small>(opsional)</small></label>
                            <input type="text" id="siswaPassword" name="siswaPassword" placeholder="kosongkan = siswa123" maxlength="60">
                        </div>
                        <div class="akun-aksi">
                            <button type="submit" class="btn btn--utama" id="tombolSiswa">Buat Akun Siswa</button>
                        </div>
                        <p class="akun-hasil" id="hasilSiswa" hidden></p>
                    </form>
                </div>

                <div class="akun-backup">
                    <h3>Buat Banyak Sekaligus</h3>
                    <p>
                        Satu siswa per baris, format:
                        <strong>Nama | Kelas</strong> (boleh tambah <strong>| Password</strong>)
                    </p>
                    <form id="formSiswaBanyak" novalidate autocomplete="off">
                        <textarea id="siswaBanyak" rows="6"
                            placeholder="Debby | XI RPL 2&#10;Steve | XI RPL 1 | siswa123&#10;Alya | X TKJ 3"></textarea>
                        <div class="akun-field akun-field--lebar" style="margin-top:12px">
                            <label for="siswaPasswordBanyak">Password untuk semua <small>(opsional)</small></label>
                            <input type="text" id="siswaPasswordBanyak" placeholder="kosongkan = siswa123" maxlength="60">
                        </div>
                        <div class="akun-aksi">
                            <button type="submit" class="btn btn--garis" id="tombolSiswaBanyak">Buat Semua Siswa</button>
                        </div>
                        <p class="akun-hasil" id="hasilSiswaBanyak" hidden></p>
                    </form>
                </div>
            </div>

            <div class="akun-daftar">
                <h3>Daftar Akun Siswa (<span id="siswaJumlah">0</span>)</h3>
                <div id="daftarSiswa"><p class="kosong">Memuat...</p></div>
            </div>
        </div>
    </section>

    <!-- ==================== KEAMANAN ==================== -->
    <section id="akun">
        <div class="section-title">
            <h2>Akun &amp; Keamanan</h2>
            <p>Ganti password admin kamu dan salin cadangan data.</p>
        </div>

        <div class="akun-panel">
            <div class="akun-grid">
                <div>
                    <h3>Ganti Password</h3>
                    <p>
                        Perbarui password akun admin secara berkala
                        demi keamanan data ulangan.
                    </p>

                    <form class="akun-form" id="formGantiPassword" novalidate autocomplete="off">
                        <div class="akun-field">
                            <label for="passwordLama">Password Lama</label>
                            <input type="password" id="passwordLama" name="passwordLama" autocomplete="current-password" required>
                        </div>
                        <div class="akun-field">
                            <label for="passwordBaru">Password Baru</label>
                            <input type="password" id="passwordBaru" name="passwordBaru" autocomplete="new-password" data-password-meter required>
                        </div>
                        <div class="akun-field akun-field--lebar">
                            <label for="passwordKonfirmasi">Ulangi Password Baru</label>
                            <input type="password" id="passwordKonfirmasi" name="passwordKonfirmasi" autocomplete="new-password" required>
                            <p class="akun-salah" id="pesanKonfirmasi" role="alert">Konfirmasi password tidak sama dengan password baru.</p>
                        </div>
                        <div class="akun-aksi">
                            <button type="submit" class="btn btn--utama" id="tombolGantiPassword">Simpan Password Baru</button>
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

    <script>window.SESI_URL_LOGIN = "login-admin.php";</script>
    <script src="assets/js/sesi.js"></script>
    <script src="assets/js/tombol-loading.js"></script>
    <script src="assets/js/notifikasi.js"></script>
    <script src="assets/js/password.js?v=2"></script>

    <script>
    // ============ ganti password admin sendiri ============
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
    // ============ kelola akun guru & siswa ============
    (function () {
        var API = "api/admin.php";

        function esc(s) {
            return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
                return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
            });
        }
        function hasil(el, teks, kelas) {
            el.hidden = false;
            el.textContent = teks;
            el.className = "akun-hasil " + (kelas || "");
        }

        // -------- satu pengelola akun per peran --------
        function kelolaAkun(cfg) {
            var form      = document.getElementById(cfg.form);
            var formBanyak= document.getElementById(cfg.formBanyak);
            var hasilSatu = document.getElementById(cfg.hasil);
            var hasilBanyak = document.getElementById(cfg.hasilBanyak);
            var wadah     = document.getElementById(cfg.daftar);
            var jumlahEl  = document.getElementById(cfg.jumlah);

            var kolomKelas = cfg.peran === "siswa";

            async function muatDaftar() {
                try {
                    var res = await fetch(API + "?aksi=daftar&peran=" + cfg.peran);
                    var data = await res.json();
                    if (!data.ok) {
                        wadah.innerHTML = '<p class="kosong">' + esc(data.pesan || "Gagal memuat daftar akun.") + '</p>';
                        return;
                    }
                    var rows = data.data || [];
                    jumlahEl.textContent = rows.length;
                    if (!rows.length) {
                        wadah.innerHTML = '<p class="kosong">' + esc(cfg.kosong) + '</p>';
                        return;
                    }
                    var html = '<table class="akun-tabel"><thead><tr>' +
                        "<th>Nama</th><th>Kelas</th><th>User ID</th><th>Aksi</th></tr></thead><tbody>";
                    rows.forEach(function (s) {
                        html += "<tr><td>" + esc(s.nama) + "</td><td>" +
                            esc(kolomKelas ? (s.kelas || "-") : "-") + "</td><td>" + esc(s.userid) + "</td>" +
                            '<td><span class="sel-aksi">' +
                            '<button type="button" class="mini-btn reset-pass" data-userid="' + s.userid +
                            '" data-nama="' + esc(s.nama) + '">Reset Password</button>' +
                            '<button type="button" class="mini-btn mini-btn--bahaya hapus-akun" data-userid="' + s.userid +
                            '" data-nama="' + esc(s.nama) + '">Hapus</button>' +
                            '</span></td></tr>';
                    });
                    html += "</tbody></table>";
                    wadah.innerHTML = html;
                } catch (e) {
                    wadah.innerHTML = '<p class="kosong">Gagal menghubungi server.</p>';
                }
            }

            wadah.addEventListener("click", async function (e) {
                var tombolReset = e.target.closest(".reset-pass");
                var tombolHapus = e.target.closest(".hapus-akun");

                if (tombolReset) {
                    var userid = tombolReset.getAttribute("data-userid");
                    var nama = tombolReset.getAttribute("data-nama");
                    var baru = prompt("Password baru untuk " + nama + ":\n(kosongkan = " + cfg.bawaan + ")");
                    if (baru === null) return;
                    baru = baru.trim();
                    if (baru && (baru.length < 4 || baru.length > 60)) {
                        Notifikasi.gagal("Password harus 4-60 karakter.");
                        return;
                    }
                    tombolReset.disabled = true;
                    try {
                        var res = await fetch(API + "?aksi=reset", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ userid: Number(userid), password: baru })
                        });
                        var data = await res.json();
                        if (!data.ok) { Notifikasi.gagal(data.pesan || "Gagal mereset password."); return; }
                        Notifikasi.sukses(data.pesan + " — password baru: " + data.password);
                    } catch (err) {
                        Notifikasi.gagal("Gagal menghubungi server. Coba lagi.");
                    } finally {
                        tombolReset.disabled = false;
                    }
                    return;
                }

                if (tombolHapus) {
                    var uid = tombolHapus.getAttribute("data-userid");
                    var nm = tombolHapus.getAttribute("data-nama");
                    if (!confirm('Hapus akun "' + nm + '"?\nTindakan ini tidak bisa dibatalkan.')) return;
                    tombolHapus.disabled = true;
                    try {
                        var res2 = await fetch(API + "?aksi=hapus", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ userid: Number(uid) })
                        });
                        var data2 = await res2.json();
                        if (!data2.ok) { Notifikasi.gagal(data2.pesan || "Gagal menghapus akun."); tombolHapus.disabled = false; return; }
                        Notifikasi.sukses(data2.pesan || "Akun dihapus.");
                        await muatDaftar();
                    } catch (err) {
                        tombolHapus.disabled = false;
                        Notifikasi.gagal("Gagal menghubungi server. Coba lagi.");
                    }
                }
            });

            // -------- form satu akun --------
            form.addEventListener("submit", async function (e) {
                e.preventDefault();
                var tombol = document.getElementById(cfg.tombol);
                var nama = document.getElementById(cfg.nama).value.trim();
                var kelas = cfg.kelas ? document.getElementById(cfg.kelas).value.trim() : "";
                var pass = document.getElementById(cfg.pass).value.trim();

                if (!nama || (cfg.peran === "siswa" && !kelas)) {
                    hasil(hasilSatu, cfg.peran === "siswa" ? "Nama dan kelas wajib diisi." : "Nama wajib diisi.", "gagal");
                    return;
                }
                tombol.disabled = true;
                try {
                    var res = await fetch(API + "?aksi=buat", {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({ peran: cfg.peran, nama: nama, kelas: kelas, password: pass })
                    });
                    var data = await res.json();
                    if (!data.ok) {
                        var pesanGagal = (data.hasil && data.hasil[0] && data.hasil[0].pesan) || data.pesan || "Gagal membuat akun.";
                        hasil(hasilSatu, pesanGagal, "gagal");
                        return;
                    }
                    var r = data.hasil[0];
                    hasil(hasilSatu, "Akun dibuat! Login dengan: " + r.pesan + " — password: " + r.password, "ok");
                    form.reset();
                    Notifikasi.sukses("Akun " + r.pesan + " berhasil dibuat.");
                    await muatDaftar();
                } catch (err) {
                    hasil(hasilSatu, "Gagal menghubungi server. Coba lagi.", "gagal");
                } finally {
                    tombol.disabled = false;
                }
            });

            // -------- form banyak akun --------
            formBanyak.addEventListener("submit", async function (e) {
                e.preventDefault();
                var tombol = document.getElementById(cfg.tombolBanyak);
                var isi = document.getElementById(cfg.banyak).value;
                var passBanyak = document.getElementById(cfg.passBanyak).value.trim();

                var daftar = isi.split("\n").map(function (baris) {
                    var bagian = baris.split("|").map(function (t) { return t.trim(); });
                    if (cfg.peran === "siswa") {
                        return { nama: bagian[0] || "", kelas: bagian[1] || "", password: bagian[2] || "" };
                    }
                    return { nama: bagian[0] || "", password: bagian[1] || "" };
                }).filter(function (a) {
                    return a.nama && (cfg.peran !== "siswa" || a.kelas);
                });

                if (!daftar.length) {
                    hasil(hasilBanyak,
                        cfg.peran === "siswa" ? "Tidak ada baris valid. Format: Nama | Kelas" : "Tidak ada baris valid. Format: Nama",
                        "gagal");
                    return;
                }
                if (passBanyak) daftar.forEach(function (a) { a.password = passBanyak; });

                tombol.disabled = true;
                try {
                    var res = await fetch(API + "?aksi=buat", {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({ peran: cfg.peran, daftar: daftar })
                    });
                    var data = await res.json();
                    var teks = (data.hasil || []).map(function (r) {
                        return (r.ok ? "✓ " : "✗ ") + r.pesan;
                    }).join("\n");
                    hasil(hasilBanyak, data.sukses + " akun dibuat.\n" + teks, data.ok ? "ok" : "gagal");
                    if (data.ok) {
                        document.getElementById(cfg.banyak).value = "";
                        Notifikasi.sukses(data.sukses + " akun " + cfg.peran + " berhasil dibuat.");
                        await muatDaftar();
                    }
                } catch (err) {
                    hasil(hasilBanyak, "Gagal menghubungi server. Coba lagi.", "gagal");
                } finally {
                    tombol.disabled = false;
                }
            });

            muatDaftar();
        }

        kelolaAkun({
            peran: "guru",
            form: "formGuru", nama: "guruNama", kelas: null, pass: "guruPassword", tombol: "tombolGuru", hasil: "hasilGuru",
            formBanyak: "formGuruBanyak", banyak: "guruBanyak", passBanyak: "guruPasswordBanyak",
            tombolBanyak: "tombolGuruBanyak", hasilBanyak: "hasilGuruBanyak",
            daftar: "daftarGuru", jumlah: "guruJumlah",
            kosong: "Belum ada akun guru. Buat yang pertama lewat form di atas.",
            bawaan: "guru123"
        });

        kelolaAkun({
            peran: "siswa",
            form: "formSiswa", nama: "siswaNama", kelas: "siswaKelas", pass: "siswaPassword", tombol: "tombolSiswa", hasil: "hasilSiswa",
            formBanyak: "formSiswaBanyak", banyak: "siswaBanyak", passBanyak: "siswaPasswordBanyak",
            tombolBanyak: "tombolSiswaBanyak", hasilBanyak: "hasilSiswaBanyak",
            daftar: "daftarSiswa", jumlah: "siswaJumlah",
            kosong: "Belum ada akun siswa. Buat yang pertama lewat form di atas.",
            bawaan: "siswa123"
        });
    })();
    </script>
</body>
</html>
