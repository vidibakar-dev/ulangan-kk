<?php
session_start();
require __DIR__ . '/koneksi.php';
if (empty($_SESSION['userid'])) {
  header('Location: login-guru.php');
  exit;
}
$nama_guru = $_SESSION['nama'] ?? 'Guru';

$daftar_ulangan = sb_ambil('ulangan', 'select=status') ?? [];
$jml_ulangan = count($daftar_ulangan);
$aktif = 0;
foreach ($daftar_ulangan as $u) { if (($u['status'] ?? '') === 'aktif') $aktif++; }

$daftar_soal = sb_ambil('soal', 'select=tipe_soal') ?? [];
$jml_soal = count($daftar_soal);
$pg = 0;
foreach ($daftar_soal as $s) { if (($s['tipe_soal'] ?? '') === 'pilihan ganda') $pg++; }

$daftar_siswa = sb_ambil('users', 'peran=eq.siswa&select=kelas') ?? [];
$jml_siswa = count($daftar_siswa);
$kelas_x = 0; $kelas_xi = 0;
foreach ($daftar_siswa as $sw) {
  $k = trim($sw['kelas'] ?? '');
  if (stripos($k, 'XI') === 0) $kelas_xi++;
  elseif (stripos($k, 'X') === 0) $kelas_x++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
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
.topbar__in{display:flex;align-items:center;justify-content:space-between;gap:10px;padding-block:14px;}
.brand{display:inline-flex;align-items:center;gap:8px;text-decoration:none;color:var(--ink);}
.brand__mark{
  display:grid;place-items:center;inline-size:38px;block-size:38px;
  background:var(--ink);color:var(--yellow);border:var(--bd);border-radius:11px;
}
.brand__mark svg{inline-size:20px;block-size:20px;}
.brand__name{font-family:var(--display);font-weight:800;font-size:1.14rem;letter-spacing:-.03em;}
.nav{display:flex;align-items:center;gap:20px;margin:10px;}
.nav a{
  color:var(--ink);text-decoration:none;font-weight:600;font-size:.93rem;
  background-image:linear-gradient(var(--ink),var(--ink));
  background-size:0% 2px;background-position:0 100%;background-repeat:no-repeat;
  padding-block-end:3px;transition:background-size .28s ease;
}
.nav a:hover,.nav a:focus-visible{background-size:100% 2px;}
.entry{display:flex;align-items:center;gap:16px;}
.entry__link{color:var(--ink);text-decoration:none;font-weight:600;font-size:.93rem;}
.entry__link:hover,.entry__link:focus-visible{text-decoration:underline;text-underline-offset:3px;}

/* =========================
   DASHBOARD GURU
========================= */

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
    max-width: 650px;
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
}
@media (max-width: 850px) {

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
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}
.feature-card {
    background: var(--ink);
    color: var(--paper);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 30px;
    min-height: 280px;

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

    border-radius: 14px;

    font-size: 28px;

    margin-bottom: 22px;
}
.feature-card h3 {
    font-family: var(--display);
    color: var(--paper);

    font-size: 28px;
    line-height: 1.1;
    letter-spacing: -1px;

    margin: 0 0 12px;
}
.feature-card p {
    color: #D8D8D8;

    font-size: 16px;
    line-height: 1.6;

    margin: 0 0 25px;
}
.feature-card a {
    margin-top: auto;

    display: inline-flex;
    align-items: center;

    width: fit-content;

    color: var(--yellow);

    font-size: 16px;
    font-weight: 700;

    text-decoration: none;

    border-bottom: 2px solid var(--yellow);

    padding-bottom: 4px;

    transition: .2s ease;
}
.feature-card a:hover {
    color: var(--yellow-soft);
    border-color: var(--yellow-soft);
    transform: translateX(4px);
}
.result-card {
    margin-top: 20px;

    background: var(--yellow);
    color: var(--ink);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 28px 30px;

    box-shadow: 7px 8px 0 var(--line);

    display: flex;
    align-items: center;
    gap: 22px;

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.result-card:hover {
    transform: translateY(-5px);
    box-shadow: 9px 13px 0 var(--line);
}
.result-icon {
    width: 62px;
    height: 62px;

    flex-shrink: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--ink);
    color: var(--yellow);

    border-radius: 15px;

    font-size: 28px;
}
.result-content {
    flex: 1;
}
.result-content h3 {
    font-family: var(--display);

    font-size: 28px;
    line-height: 1;

    margin: 0 0 8px;
}
.result-content p {
    color: var(--ink-soft);

    font-size: 16px;
    line-height: 1.5;

    margin: 0;
}
.result-card > a {
    color: var(--ink);

    font-size: 16px;
    font-weight: 800;

    text-decoration: none;

    border-bottom: 2px solid var(--ink);

    padding-bottom: 4px;

    white-space: nowrap;

    transition: .2s ease;
}
.result-card > a:hover {
    transform: translateX(4px);
}
@media (max-width: 750px) {

    .feature-grid {
        grid-template-columns: 1fr;
    }

    .result-card {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .result-content {
        min-width: calc(100% - 84px);
    }

    .result-card > a {
        margin-left: 84px;
    }
}
@media (max-width: 600px) {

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

    .result-card {
        padding: 25px;
    }
}
.stat-card:hover {
    
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}

    </style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Guru</title>

    <link rel="stylesheet" href="guru.css">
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
        <a href="#demo">Dasbor</a>
        <a href="#peran">👤 Guru</a>
        <a href="#alur">log out</a>
      </nav>
    </div>
  </header>

    <main class="dashboard">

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

            <h3>Jumlah Ulangan</h3>

            <div class="stat-number">
                <?php echo $jml_ulangan; ?><span>/total</span>
            </div>

            <div class="stat-line"></div>

            <div class="stat-detail">
                <span>Aktif</span>
                <strong><?php echo $aktif; ?></strong>
            </div>

            <div class="stat-detail">
                <span>Selesai</span>
                <strong><?php echo $jml_ulangan - $aktif; ?></strong>
            </div>

        </div>


        <!-- JUMLAH SOAL -->
        <div class="stat-card">

            <h3>Jumlah Soal</h3>

            <div class="stat-number">
                <?php echo $jml_soal; ?><span>/total</span>
            </div>

            <div class="stat-line"></div>

            <div class="stat-detail">
                <span>Pilihan Ganda</span>
                <strong><?php echo $pg; ?></strong>
            </div>

            <div class="stat-detail">
                <span>Essay</span>
                <strong><?php echo $jml_soal - $pg; ?></strong>
            </div>

        </div>

        <div class="stat-card">

            <h3>Jumlah Siswa</h3>

            <div class="stat-number">
                <?php echo $jml_siswa; ?><span>/total</span>
            </div>

            <div class="stat-line"></div>

            <div class="stat-detail">
                <span>Kelas X</span>
                <strong><?php echo $kelas_x; ?></strong>
            </div>

            <div class="stat-detail">
                <span>Kelas XI</span>
                <strong><?php echo $kelas_xi; ?></strong>
            </div>

        </div>

    </section>

</main>

        <section class="features">

            <div class="section-title">
                <h2>Fitur Guru</h2>
                <p>Kelola kebutuhan ulangan siswa.</p>
            </div>


            <div class="feature-grid">

                <div class="feature-card">

                    <div class="feature-icon">
                        📝
                    </div>

                    <h3>Susun Soal</h3>

                    <p>
                        Buat dan kelola soal
                        pilihan ganda dan essay.
                    </p>

                    <a href="kelola_soal.html">
                        Kelola Soal →
                    </a>

                </div>

                <div class="feature-card">

                    <div class="feature-icon">
                        ⏰
                    </div>

                    <h3>Jadwal Ulangan</h3>

                    <p>
                        Atur waktu buka, tutup,
                        dan durasi ulangan.
                    </p>

                    <a href="jadwal_ulangan.html">
                        Atur Jadwal →
                    </a>

                </div>

            </div>

             <div class="result-card">

                <div class="result-icon">
                    📊
                </div>

                <div class="result-content">

                    <h3>Hasil Ulangan</h3>

                    <p>
                        Lihat nilai setiap siswa
                        berdasarkan kelas.
                    </p>

                </div>

                <a href="hasil_ulangan.html">
                    Lihat Hasil →
                </a>

            </div>

        </section>

    </main>

</body>
</html>