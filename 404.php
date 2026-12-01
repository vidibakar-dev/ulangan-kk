<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<title>Halaman Tidak Ditemukan &middot; Ujianku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="landing.css?v=5">
<link rel="icon" href="assets/img/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/img/icon-180.png">
<link rel="manifest" href="manifest.json">
<style>
  .hilang {
    max-width:600px;
    margin: 12vh auto 0;
    padding: 0 20px;
    text-align: center;
  }

  .hilang__kode {
    font-family: var(--display, ui-sans-serif, system-ui, sans-serif);
    font-weight: 800;
    font-size: clamp(4.5rem, 16vw, 7rem);
    line-height: 1;
    letter-spacing: -.04em;
    margin: 0;
  }

  .hilang__kode span {
    background: var(--yellow, #FFD60A);
    border: 3px solid var(--ink, #111);
    border-radius: 18px;
    box-shadow: 8px 8px 0 var(--ink, #111);
    padding: 2px 18px 6px;
    display: inline-block;
  }

  .hilang__teks {
    margin: 26px auto 0;
    max-width: 38ch;
    color: var(--ink-soft, #3c3c3c);
    font-size: 1.02rem;
    line-height: 1.55;
  }

  .hilang__aksi {
    margin-top: 30px;
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
  }

  .hilang__btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 0 24px;
    border: 2.5px solid var(--ink, #111);
    border-radius: 12px;
    font-family: var(--display, ui-sans-serif, system-ui, sans-serif);
    font-weight: 700;
    font-size: .95rem;
    text-decoration: none;
    color: var(--ink, #111);
    background: #fff;
    box-shadow: 4px 4px 0 var(--ink, #111);
    touch-action: manipulation;
  }

  .hilang__btn--utama {
    background: var(--yellow, #FFD60A);
  }

  .hilang__btn:active {
    transform: translate(2px, 2px);
    box-shadow: none;
  }

  .hilang__btn:focus-visible {
    outline: 3px solid var(--ink, #111);
    outline-offset: 3px;
  }
</style>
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
  <main class="hilang">
    <h1 class="hilang__kode"><span>404</span></h1>
    <p class="hilang__teks">
      Halaman yang kamu cari tidak ada atau sudah dipindahkan.
      Tenang — ini bukan nilai ulanganmu.
    </p>
    <div class="hilang__aksi">
      <a class="hilang__btn hilang__btn--utama" href="landing.php">Ke Beranda</a>
      <a class="hilang__btn" href="javascript:history.back()">Kembali</a>
    </div>
  </main>
</body>
</html>
