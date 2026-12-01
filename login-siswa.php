<?php
$salah = !empty($_GET['salah']); $terkunci = !empty($_GET['terkunci']);
// Tujuan setelah login (dipakai kalau siswa membuka link ruang dalam keadaan
// belum masuk). Hanya pola ruang_siswa.php yang diterima — bukan URL bebas,
// supaya tidak bisa dipakai mengalihkan ke situs lain.
$next = trim((string) ($_GET['next'] ?? ''));
if (!preg_match('#^ruang_siswa\.php\?ulanganid=\d{1,10}&kode=\d{4,8}$#', $next)) $next = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<title>Masuk Siswa &middot; Ujianku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="login.css?v=7">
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
<body class="hal-login">

<div class="bg-dots" aria-hidden="true"></div>
<div class="bg-spot" aria-hidden="true"></div>
<div class="grain" aria-hidden="true"></div>

<header class="topbar">
  <a class="brand" href="#">
    <span class="brand__mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/>
        <path d="M22 10v6"/>
        <path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>
      </svg>
    </span>
    <span class="brand__name">Ujianku<b>.</b></span>
    <span class="brand__tag">Ruang Siswa</span>
  </a>

  <div class="seal" aria-hidden="true">
    <svg viewBox="0 0 92 92">
      <g class="seal__spin">
        <circle class="seal__ring" cx="46" cy="46" r="42"/>
        <defs>
          <path id="sealPath" d="M46,46 m-34,0 a34,34 0 1,1 68,0 a34,34 0 1,1 -68,0"/>
        </defs>
        <text class="seal__text">
          <textPath href="#sealPath" startOffset="0">UJIAN HARIAN &#183; SEMESTER GANJIL &#183;</textPath>
        </text>
      </g>
      <path class="seal__core" d="M46 33.5l4.6 9.3 10.3 1.5-7.45 7.26 1.76 10.25L46 56.98l-9.21 4.84 1.76-10.25L31.1 44.3l10.3-1.5z"/>
      <path class="seal__bolt" d="M44.4 40.8l-2.6 8.2 3.4-.9-1.2 6.4 5.2-6.5-3.6-.4z"/>
    </svg>
  </div>
</header>

<main class="stage">

  <div class="hero">
    <h1 class="title">
      <span class="ln"><span>Masuk</span></span>
      <span class="ln"><span class="role">Siswa</span></span>
    </h1>
    <p class="lede">Isi nama, kelas, dan password untuk mulai mengerjakan.</p>
    <ul class="hero-points">
      <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Cukup nama dan kelas</li>
      <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Dikerjakan dari browser</li>
      <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Nilai muncul begitu selesai</li>
    </ul>
  </div>

  <section class="panel" aria-label="Form login siswa">
    <div class="panel__head">
      <h2>Isi data akun</h2>
      <span class="panel__no">Form&nbsp;02</span>
    </div>

    <form data-peran="siswa" method="post" action="aksi_login.php" novalidate>
      <input type="hidden" name="peran" value="siswa">
      <?php if ($next !== ''): ?>
      <input type="hidden" name="next" value="<?php echo htmlspecialchars($next, ENT_QUOTES); ?>">
      <?php endif; ?>
      <div class="field">
        <label for="nama">Nama siswa</label>
        <div class="wrap-in">
          <input type="text" id="nama" name="nama" placeholder="Nama Anda"
                 autocomplete="username" spellcheck="false" required>
        </div>
        <span class="err">Nama wajib diisi.</span>
      </div>

      <div class="field">
        <label for="kelas">Kelas</label>
        <div class="wrap-in">
          <input type="text" id="kelas" name="kelas" placeholder="Kelas Anda"
                 autocomplete="off" spellcheck="false" autocapitalize="characters" required>
        </div>
        <span class="err">Kelas wajib diisi.</span>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="wrap-in">
          <input type="password" id="password" name="password" placeholder="Masukkan password"
                 autocomplete="current-password" required>
          <button type="button" class="eye" data-toggle-password
                  aria-pressed="false" aria-label="Tampilkan password">
            <svg class="i-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg class="i-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
              <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
              <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
              <path d="m2 2 20 20"/>
            </svg>
          </button>
        </div>
        <span class="err">Password wajib diisi.</span>
      </div>

      <button type="submit" class="cta" data-magnet>
        <span class="cta__label">Masuk</span>
        <span class="arrow" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="M5 12h14"/>
            <path d="m12 5 7 7-7 7"/>
          </svg>
        </span>
      </button>

      <p class="msg gagal" data-pesan role="status" aria-live="polite"<?php if (!$salah && !$terkunci) echo ' hidden'; ?>><?php echo $terkunci ? 'Terlalu banyak percobaan gagal. Tunggu beberapa menit lalu coba lagi.' : 'Nama, kelas, atau password salah.'; ?></p>
    </form>

    <p class="footer">
      <span>Kamu guru?</span>
      <a class="switch" href="login-guru.php">
        <span>Masuk di sini</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M7 7h10v10"/>
          <path d="M7 17 17 7"/>
        </svg>
      </a>
    </p>

    <p class="footer footer--admin">
      <span>Pengelola sistem?</span>
      <a class="switch" href="login-admin.php">
        <span>Login admin</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M7 7h10v10"/>
          <path d="M7 17 17 7"/>
        </svg>
      </a>
    </p>
  </section>

</main>

<div class="ticker" aria-hidden="true">
  <div class="ticker__track">
    <div class="ticker__group">
      <span>Ujian Harian</span><span class="dot"></span>
      <span>Siap Mengerjakan</span><span class="dot"></span>
      <span>Ruang Siswa</span><span class="dot"></span>
      <span>Semangat</span><span class="dot"></span>
      <span>Ujian Harian</span><span class="dot"></span>
      <span>Siap Mengerjakan</span><span class="dot"></span>
      <span>Ruang Siswa</span><span class="dot"></span>
      <span>Semangat</span><span class="dot"></span>
    </div>
    <div class="ticker__group">
      <span>Ujian Harian</span><span class="dot"></span>
      <span>Siap Mengerjakan</span><span class="dot"></span>
      <span>Ruang Siswa</span><span class="dot"></span>
      <span>Semangat</span><span class="dot"></span>
      <span>Ujian Harian</span><span class="dot"></span>
      <span>Siap Mengerjakan</span><span class="dot"></span>
      <span>Ruang Siswa</span><span class="dot"></span>
      <span>Semangat</span><span class="dot"></span>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2.117.2/dist/umd/supabase.js"></script>
<script src="login.js?v=2"></script>
</body>
</html>
