<?php
$og_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$og_skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$og_url = $og_skema . '://' . $og_host . '/landing.php';
$og_gambar = $og_skema . '://' . $og_host . '/assets/img/icon-512.png';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<meta name="description" content="Ujianku - guru menyusun soal pilihan ganda atau essay, siswa mengerjakan lewat browser, nilai dihitung otomatis dan tersimpan di satu database.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Ujianku">
<meta property="og:title" content="Ujianku - Ulangan Harian Online">
<meta property="og:description" content="Guru menyusun soal, siswa mengerjakan lewat browser, nilai dihitung otomatis. Mulai ulangan online hanya dengan browser.">
<meta property="og:url" content="<?php echo htmlspecialchars($og_url); ?>">
<meta property="og:image" content="<?php echo htmlspecialchars($og_gambar); ?>">
<meta name="twitter:card" content="summary">
<title>Ujianku &middot; Ulangan Harian Online</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="landing.css?v=5">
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
<script>
/* Tirai pembuka hanya boleh tampil SEKALI per sesi tab.
   Ditulis inline dan di <head> supaya kelasnya sudah menempel SEBELUM
   tirai dilukis — kalau ditaruh di gerak.js (defer) akan ada kedipan
   satu frame. Kalau sessionStorage diblokir (mode privat ketat), cukup
   lewati tanpa error: tirai tetap muncul, aplikasi tetap jalan. */
(function () {
  try {
    var kunci = "ujianku-tirai";
    if (sessionStorage.getItem(kunci)) {
      document.documentElement.className += " tanpa-tirai";
    } else {
      sessionStorage.setItem(kunci, "1");
    }
  } catch (e) { /* diam saja */ }
})();
</script>
</head>
<body>
<!-- Tirai pembuka. Murni CSS: terbuka sendiri walaupun JS mati, dan
     pointer-events:none jadi tidak pernah menghalangi klik. -->
<div class="gerak-tirai" aria-hidden="true">
  <div class="gerak-tirai__isi">
    <span class="gerak-tirai__mark">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/>
        <path d="M22 10v6"/>
        <path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>
      </svg>
    </span>
    <span class="gerak-tirai__nama">Ujianku</span>
  </div>
</div>

<a class="skip" href="#utama">Lewati ke konten</a>

<div class="shell">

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
        <a href="#demo">Contoh soal</a>
        <a href="#peran">Untuk guru &amp; siswa</a>
        <a href="#alur">Alur ulangan</a>
      </nav>

      <div class="entry">
        <a class="entry__link" href="login-admin.php">Admin</a>
        <a class="entry__link" href="login-guru.php">Masuk guru</a>
        <a class="btn" href="login-siswa.php">Masuk siswa</a>
      </div>
    </div>
  </header>

  <div class="qz-marquee" aria-hidden="true">
    <div class="qz-marquee__track">
      <span>★ Ulangan harian</span><span>★ Nilai otomatis</span><span>★ Pilihan ganda &amp; essay</span><span>★ Tanpa bagi-bagi file</span><span>★ Rekap langsung</span><span>★ Ramah HP</span>
      <span>★ Ulangan harian</span><span>★ Nilai otomatis</span><span>★ Pilihan ganda &amp; essay</span><span>★ Tanpa bagi-bagi file</span><span>★ Rekap langsung</span><span>★ Ramah HP</span>
    </div>
  </div>

  <main id="utama">

    <section class="hero">
      <div class="qz-hero-art" aria-hidden="true">
        <span class="qz-blob qz-blob--1"></span>
        <span class="qz-blob qz-blob--2"></span>
        <span class="qz-emoji qz-emoji--1">📚</span>
        <span class="qz-emoji qz-emoji--2">🏆</span>
        <span class="qz-sticker qz-sticker--1">✨ Gratis!</span>
        <span class="qz-sticker qz-sticker--2">🎯 Nilai otomatis</span>
      </div>
      <div class="wrap">
        <p class="hero__kicker">Sistem ulangan harian</p>
        <h1>Ulangan harian,<br>tanpa <span class="nb">bagi-bagi</span> file.</h1>
        <p class="lede">Guru menyusun soal pilihan ganda atau essay, siswa mengerjakan lewat browser. Nilai dihitung otomatis dan tersimpan di satu database yang sama.</p>

        <div class="cta-row">
          <a class="btn" href="login-siswa.php">Masuk sebagai siswa</a>
          <a class="btn btn--ghost" href="login-guru.php">Masuk sebagai guru</a>
        </div>
        <p class="cta-note">Pengelola sistem? <a href="login-admin.php">Login admin</a></p>

        <ul class="facts">
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            Cukup nama dan kelas
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            Pilihan ganda dan essay
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            Nilai dihitung saat selesai
          </li>
        </ul>
      </div>
    </section>

    <section class="section" id="demo">
      <div class="wrap">
        <div class="head">
          <h2>Seperti ini tampilannya saat dikerjakan</h2>
          <p>Satu soal ditampilkan dalam satu waktu, lengkap dengan sisa waktu. Begitu siswa menekan selesai, nilainya langsung muncul.</p>
        </div>

        <div class="demo">
          <div class="paper">
            <div class="paper__head">
              <div>
                <p class="paper__title">Ulangan Harian Matematika</p>
                <p class="paper__sub">Kelas XI RPL 2</p>
              </div>
              <span class="timer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M9 2h6"/></svg>
                42:10
              </span>
            </div>

            <div class="paper__body">
              <p class="q">
                <span class="q__no" aria-hidden="true">1</span>
                Hasil dari 2 &times; 3 + 4 adalah &hellip;
              </p>
              <div class="options" role="group" aria-label="Pilihan jawaban contoh">
                <label class="opt"><input type="radio" name="demo" value="A"><span class="opt__key">A</span>10</label>
                <label class="opt"><input type="radio" name="demo" value="B"><span class="opt__key">B</span>12</label>
                <label class="opt"><input type="radio" name="demo" value="C"><span class="opt__key">C</span>14</label>
                <label class="opt"><input type="radio" name="demo" value="D"><span class="opt__key">D</span>16</label>
              </div>
            </div>
          </div>

          <aside class="result" aria-label="Contoh nilai">
            <p class="result__label">Nilai setelah selesai</p>
            <p class="result__score">85<small>/100</small></p>
            <ul>
              <li><span>Benar</span><b>17/20</b></li>
              <li><span>Waktu</span><b>42:10</b></li>
              <li><span>Status</span><b>Selesai</b></li>
            </ul>
          </aside>
        </div>
      </div>
    </section>

    <section class="section" id="peran">
      <div class="wrap">
        <div class="head">
          <h2>Dua peran, satu alur</h2>
          <p>Guru dan siswa masuk ke halaman yang berbeda, tapi bekerja di data yang sama.</p>
        </div>

        <div class="roles">
          <article class="role">
            <h3>Guru</h3>
            <ul>
              <li>Menyusun soal pilihan ganda dan essay</li>
              <li>Mengatur durasi dan jadwal buka-tutup ulangan</li>
              <li>Melihat hasil tiap siswa per kelas</li>
            </ul>
          </article>
          <article class="role">
            <h3>Siswa</h3>
            <ul>
              <li>Masuk dengan nama dan kelas</li>
              <li>Mengerjakan langsung dari browser</li>
              <li>Nilai muncul begitu selesai</li>
            </ul>
          </article>
        </div>
      </div>
    </section>

    <section class="section" id="alur">
      <div class="wrap">
        <div class="head">
          <h2>Alur ulangan</h2>
        </div>

        <ol class="flow">
          <li class="flow__item">
            <span class="flow__no">Langkah 1</span>
            <h3>Guru menyiapkan ulangan</h3>
            <p>Susun soal, atur durasi, lalu aktifkan agar bisa dikerjakan.</p>
          </li>
          <li class="flow__item">
            <span class="flow__no">Langkah 2</span>
            <h3>Siswa masuk dan mengerjakan</h3>
            <p>Login dengan nama dan kelas, kerjakan di browser masing-masing.</p>
          </li>
          <li class="flow__item">
            <span class="flow__no">Langkah 3</span>
            <h3>Nilai tersimpan otomatis</h3>
            <p>Jawaban tersimpan dan nilai dihitung begitu siswa menekan selesai.</p>
          </li>
        </ol>
      </div>
    </section>

    <section class="section section--last">
      <div class="wrap">
        <div class="end">
          <div>
            <h2>Masuk untuk mulai</h2>
            <p>Pilih halaman sesuai peran. Cukup satu kali login.</p>
          </div>
          <div class="cta-row">
            <a class="btn" href="login-siswa.php">Masuk sebagai siswa</a>
            <a class="btn btn--ghost" href="login-guru.php">Masuk sebagai guru</a>
            <a class="btn btn--ghost" href="login-admin.php">Masuk sebagai admin</a>
          </div>
        </div>
      </div>
    </section>

  </main>

  <footer class="foot">
    <div class="wrap foot__in">
      <div>
        <a class="brand" href="#atas">
          <span class="brand__mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>
          </span>
          <span class="brand__name">Ujianku</span>
        </a>
        <p>Ulangan harian online: guru menyusun, siswa mengerjakan, nilai tersimpan di satu database.</p>
      </div>
      <nav class="foot__links" aria-label="Tautan footer">
        <a href="login-siswa.php">Login siswa</a>
        <a href="login-guru.php">Login guru</a>
        <a href="login-admin.php">Login admin</a>
      </nav>
    </div>
    <div class="wrap foot__base">
      <span>&copy; 2026 Ujianku|Kelompok 8| DEBBY FRANSURYA S.Kom</span>
      <span>Proyek ulangan harian sekolah</span>
    </div>
  </footer>

</div>

</body>
</html>
