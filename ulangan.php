<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ulangan Harian</title>

  <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
  <script src="login.js"></script>

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', system-ui, sans-serif;
      background: #fff9d9;
      color: #111;
      min-height: 100vh;
    }

    header {
      position: sticky;
      top: 0;
      z-index: 30;
      background: #FFD60A;
      border-bottom: 2px solid #141414;
      padding: 10px clamp(16px, 4vw, 40px);
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 14px;
    }

    .uheader__brand {
      display: inline-flex;
      align-items: center;
      gap: 9px;
      min-width: 0;
    }

    .uheader__mark {
      display: grid;
      place-items: center;
      flex: none;
      inline-size: 36px;
      block-size: 36px;
      background: #0E0E0E;
      border: 2px solid #141414;
      border-radius: 10px;
    }

    .uheader__mark svg {
      inline-size: 19px;
      block-size: 19px;
    }

    .uheader__nama {
      font-family: 'Bricolage Grotesque', system-ui, sans-serif;
      font-weight: 800;
      font-size: 1.1rem;
      letter-spacing: -.03em;
      color: #0E0E0E;
      white-space: nowrap;
    }

    .uheader__aksi {
      display: flex;
      align-items: center;
      gap: 10px;
      flex: none;
    }

    .timer {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-inline-size: 96px;
      background: #FFFFFF;
      color: #111;
      border: 2px solid #141414;
      border-radius: 999px;
      padding: 8px 16px;
      font-family: 'Bricolage Grotesque', system-ui, sans-serif;
      font-weight: 800;
      font-size: 1.05rem;
      font-variant-numeric: tabular-nums;
      box-shadow: 2px 2px 0 #0E0E0E;
      line-height: 1;
    }

    .timer--kritis {
      background: #C62828;
      color: #fff;
      animation: denyut-kritis 1.4s ease-in-out infinite;
    }

    @keyframes denyut-kritis {
      50% { box-shadow: 2px 2px 0 #0E0E0E, 0 0 0 6px rgba(198, 40, 40, .35); }
    }

    @media (prefers-reduced-motion: reduce) {
      .timer--kritis { animation: none; }
    }

    .sr-only {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0 0 0 0);
      white-space: nowrap;
      border: 0;
    }

    .tombol-fokus {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: #fff;
      color: #0E0E0E;
      border: 2px solid #141414;
      border-radius: 999px;
      padding: 8px 16px;
      font-family: 'Inter', system-ui, sans-serif;
      font-size: .85rem;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 2px 2px 0 #0E0E0E;
      min-height: 44px;
      touch-action: manipulation;
      white-space: nowrap;
    }

    .tombol-fokus:hover {
      transform: translate(-1px, -1px);
      box-shadow: 3px 3px 0 #0E0E0E;
    }

    .tombol-fokus:active {
      transform: translate(1px, 1px);
      box-shadow: none;
    }

    .tombol-fokus:focus-visible {
      outline: 3px solid #141414;
      outline-offset: 3px;
    }

    .tombol-fokus[aria-pressed="true"] {
      background: #0E0E0E;
      color: #FFD60A;
    }

    .tombol-fokus svg {
      width: 18px;
      height: 18px;
    }

    .banner-latihan {
      margin: 18px auto 0;
      width: 90%;
      max-width: 1100px;
      background: #fff;
      border: 2.5px solid #111;
      border-radius: 12px;
      box-shadow: 5px 5px 0 #111;
      padding: 12px 16px;
      font-size: .95rem;
    }

    .banner-latihan strong {
      background: #ffd60a;
      border: 2px solid #111;
      border-radius: 8px;
      padding: 2px 8px;
      margin-right: 8px;
    }

    .container {
      width: 90%;
      max-width: 1100px;
      margin: 35px auto;
    }

    .info {
      background: white;
      border: 2px solid #111;
      box-shadow: 7px 7px 0 #111;
      border-radius: 15px;
      padding: 20px;
      margin-bottom: 30px;
    }

    .info h1 {
      font-size: 28px;
      margin-bottom: 8px;
    }

    .info p {
      color: #555;
      margin-top: 4px;
    }

    .question-box {
      background: white;
      border: 2px solid #111;
      border-radius: 15px;
      padding: 28px;
      box-shadow: 7px 7px 0 #111;
    }

    .nomor {
      font-weight: bold;
      margin-bottom: 15px;
      color: #555;
    }

    .pertanyaan {
      font-size: 22px;
      font-weight: bold;
      line-height: 1.5;
      margin-bottom: 25px;
    }

    .foto-soal {
      display: block;
      max-width: min(520px, 100%);
      border: 2px solid #111;
      border-radius: 12px;
      margin: 0 0 20px;
    }

    .foto-soal[hidden] {
      display: none;
    }

    .pilihan {
      display: flex;
      flex-direction: column;
      gap: 13px;
    }

    .jawaban {
      border: 2px solid #111;
      border-radius: 10px;
      padding: 15px;
      cursor: pointer;
      background: #fff;
      transition: 0.2s;
    }

    .jawaban:hover {
      background: #fff5a8;
    }

    .jawaban.selected {
      background: #ffd60a;
      font-weight: bold;
    }

    .jawaban input {
      display: none;
    }

    .petunjuk-ganda {
      font-size: 14px;
      font-weight: bold;
      color: #555;
      margin: 0 0 4px;
    }

    .isian-label {
      display: block;
      font-size: 14px;
      font-weight: bold;
      color: #555;
      margin-bottom: 8px;
    }

    .isian-input {
      width: 100%;
      border: 2px solid #111;
      border-radius: 10px;
      padding: 15px;
      font-size: 16px;
      font-family: inherit;
      background: #fff;
      box-sizing: border-box;
    }

    .isian-input:focus {
      outline: 3px solid #111;
      outline-offset: 2px;
      background: #fff5a8;
    }

    .isian-essay {
      min-height: 140px;
      resize: vertical;
      line-height: 1.5;
    }

    .matching-hint {
      font-size: 14px;
      color: #555;
      margin: 0 0 14px;
    }

    .matching-daftar {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .matching-baris {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .matching-kiri {
      flex: 1;
      min-width: 0;
      border: 2px solid #111;
      border-radius: 10px;
      padding: 12px 14px;
      background: #fff8d6;
      font-weight: 600;
      font-size: 15px;
    }

    .matching-select {
      flex: 1;
      min-width: 0;
      border: 2px solid #111;
      border-radius: 10px;
      padding: 12px 10px;
      font-size: 15px;
      font-family: inherit;
      background: #fff;
    }

    .matching-select:focus {
      outline: 3px solid #111;
      outline-offset: 2px;
    }

    .urutkan-daftar {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .urutkan-baris {
      display: flex;
      align-items: center;
      gap: 12px;
      border: 2px solid #111;
      border-radius: 10px;
      padding: 10px 12px;
      background: #fff;
    }

    .urutkan-nomor {
      flex-shrink: 0;
      width: 30px;
      height: 30px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 2px solid #111;
      border-radius: 8px;
      background: #FFD60A;
      font-weight: 800;
    }

    .urutkan-teks {
      flex: 1;
      min-width: 0;
      font-size: 15px;
      font-weight: 600;
    }

    .urutkan-tombol {
      flex-shrink: 0;
      border: 2px solid #111;
      border-radius: 8px;
      background: #fff;
      font-weight: 800;
      padding: 6px 10px;
      cursor: pointer;
    }

    .urutkan-tombol:disabled {
      opacity: .35;
      cursor: not-allowed;
    }

    .navigasi {
      margin-top: 25px;
      display: flex;
      justify-content: space-between;
      gap: 15px;
    }

    button {
      border: 2px solid #111;
      background: #ffd60a;
      padding: 13px 22px;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
      font-size: 15px;
    }

    button:hover {
      transform: translateY(-2px);
    }

    button:disabled {
      opacity: 0.5;
      cursor: not-allowed;
      transform: none;
    }

    .ragu {
      background: white;
    }

    .selesai {
      background: #111;
      color: white;
    }

    .nomor-soal {
      margin-top: 30px;
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .nomor-btn {
      width: 42px;
      height: 42px;
      padding: 0;
      background: white;
    }

    .nomor-btn.active {
      background: #ffd60a;
    }

    .nomor-btn.dijawab {
      background: #bdf5cf;
    }

    .ragu.aktif {
      background: #ff9f43;
    }

    .nomor-btn.ragu-btn {
      box-shadow: inset 0 -6px 0 #ff9f43;
    }

    .ragu-list {
      margin-top: 16px;
      padding: 12px 14px;
      border: 2px solid #111;
      border-radius: 10px;
      background: #fff8e1;
      display: none;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .ragu-list b {
      font-size: 14px;
    }

    .ragu-chip {
      min-width: 42px;
      height: 38px;
      padding: 0 10px;
      background: #ff9f43;
      font-size: 15px;
    }

    .ragu-kosong {
      font-size: 14px;
      color: #4a463c;
    }

    .loading {
      text-align: center;
      padding: 50px;
      font-size: 20px;
      font-weight: bold;
    }

    .error {
      background: #ffe1e1;
      border: 2px solid #c00;
      padding: 20px;
      border-radius: 10px;
      color: #900;
      margin-bottom: 20px;
    }

    .tidak-ada-jawaban {
      background: #fff0f0;
      border: 2px solid #c00;
      color: #900;
      padding: 15px;
      border-radius: 10px;
      font-weight: bold;
    }

    @media (max-width:900px) {
      header {
        padding: 9px 14px;
        gap: 10px;
      }

      .uheader__nama {
        font-size: 1rem;
      }

      .timer {
        min-inline-size: 78px;
        padding: 7px 12px;
        font-size: .95rem;
      }

      .tombol-fokus {
        padding: 7px 12px;
        font-size: .8rem;
      }

      .info {
        flex-direction: column;
        align-items: flex-start;
      }

      .pertanyaan {
        font-size: 18px;
      }

      .navigasi {
        flex-direction: column;
      }
    }

    /* layar sempit: header ujian jadi ikon-saja supaya timer & tombol tidak tumpang tindih */
    @media (max-width:600px) {
      header {
        padding: 8px 12px;
        gap: 8px;
      }

      .uheader__nama {
        display: none;
      }

      .uheader__mark {
        inline-size: 34px;
        block-size: 34px;
      }

      .uheader__aksi {
        gap: 8px;
        margin-inline-start: auto;
      }

      .timer {
        min-inline-size: 74px;
        padding: 7px 10px;
      }

      .tombol-fokus {
        padding: 8px 10px;
        min-height: 40px;
      }

      #fokusTeks,
      .keluar-teks {
        display: none;
      }

      .btn--keluar {
        padding: 8px 10px;
        min-height: 40px;
      }
    }
  </style>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
  <link id="gm-css" rel="stylesheet" href="assets/css/game.css?v=3">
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

<header>
  <div class="uheader__brand">
    <span class="uheader__mark" aria-hidden="true">
      <svg viewBox="0 0 64 64" fill="none">
        <path d="M32 14 L10 24 L32 34 L54 24 Z" fill="#FFD60A"/>
        <path d="M18 28.5 V38 C18 38 24 43 32 43 C40 43 46 38 46 38 V28.5" stroke="#FFD60A" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M54 24 V36" stroke="#FFD60A" stroke-width="4" stroke-linecap="round"/>
      </svg>
    </span>
    <span class="uheader__nama">Ujianku</span>
  </div>
  <div class="uheader__aksi">
    <div class="timer" id="timer" role="timer" aria-label="Sisa waktu ulangan">60:00</div>
    <span id="timerPesan" class="sr-only" aria-live="polite"></span>
    <button type="button" id="btnFokus" class="tombol-fokus" aria-pressed="false" aria-label="Mode fokus">>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M4 9V5a1 1 0 0 1 1-1h4"/>
        <path d="M20 9V5a1 1 0 0 0-1-1h-4"/>
        <path d="M4 15v4a1 1 0 0 0 1 1h4"/>
        <path d="M20 15v4a1 1 0 0 1-1 1h-4"/>
      </svg>
      <span id="fokusTeks">Mode Fokus</span>
    </button>
    <a class="btn btn--keluar" href="logout.php" aria-label="Keluar dari akun"
       onclick="return confirm('Keluar dari akun sekarang?\nJawaban yang belum dikirim tidak akan tersimpan.');">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      <span class="keluar-teks">Keluar</span>
    </a>
  </div>
</header>

<div id="bannerLatihan" class="banner-latihan" role="status" hidden>
  <strong>Mode Latihan</strong> kunci jawaban dibuka dan jawaban tidak disimpan.
</div>

<div class="container">

  <div class="info">
    <h1 id="judulUlangan">Ulangan Harian</h1>

    <p id="namaSiswa">
      Siswa: -
    </p>

    <p id="kelasSiswa">
      Kelas: -
    </p>
  </div>

  <!-- LOADING -->
  <div id="loading" class="loading">
    Memuat soal...
  </div>

  <!-- ERROR -->
  <div
    id="error"
    class="error"
    style="display:none;"
  ></div>

  <!-- AREA UJIAN -->
  <div
    id="areaUjian"
    style="display:none;"
  >

    <div class="question-box">

      <div
        class="nomor"
        id="nomorSoal"
      >
        Soal 1 dari 0
      </div>

      <div
        class="pertanyaan"
        id="pertanyaan"
      >
        -
      </div>

      <img
        class="foto-soal"
        id="fotoSoalUjian"
        alt="Foto soal"
        hidden>

      <div
        class="pilihan"
        id="pilihan"
      >
      </div>

      <div class="navigasi">

        <button
          id="btnSebelum"
          onclick="soalSebelumnya()"
        >
          ← Sebelumnya
        </button>

        <button
          id="btnRagu"
          class="ragu"
          onclick="tandaiRagu()"
        >
          Ragu-ragu
        </button>

        <button
          id="btnSelanjutnya"
          onclick="soalBerikutnya()"
        >
          Selanjutnya →
        </button>

        <button
          id="btnSelesai"
          class="selesai"
          onclick="selesaiUjian()"
          style="display:none;"
        >
          Selesai
        </button>

      </div>

    </div>

    <div
      class="nomor-soal"
      id="nomorNavigasi"
    ></div>

    <div class="ragu-list" id="raguList">
      <b><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="width:1em;height:1em;vertical-align:-.12em"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg> Lompat ke soal ragu:</b>
      <span id="raguChips"></span>
      <span class="ragu-kosong" id="raguKosong" hidden>Belum ada soal yang ditandai ragu.</span>
    </div>

  </div>

  <!-- AREA GAME (mode Quizizz, diisi game-mode.js) -->
  <div
    id="areaGame"
    style="display:none;"
  ></div>

</div>


<script>

  // ==========================================
  // VARIABEL
  // ==========================================

  let semuaSoal = [];

  let nomorSekarang = 0;

  let jawabanSiswa = {};

  let waktuSoalMulai = 0;

  let waktuSoalId = null;

  window.UJIAN_WAKTU = {};


  function catatWaktuSoal() {

    if (waktuSoalId && waktuSoalMulai) {

      const tambah = Math.max(
        0,
        Math.round(
          (Date.now() - waktuSoalMulai) / 1000
        )
      );

      window.UJIAN_WAKTU[waktuSoalId] =
        (
          window.UJIAN_WAKTU[waktuSoalId] ||
          0
        ) + tambah;

    }

    waktuSoalMulai = 0;
    waktuSoalId = null;

  }

  let soalRagu = {};

  let waktuTersisa = 60 * 60;

  let timerInterval = null;


  // ==========================================
  // AUTOSAVE & RESUME
  // jawaban disimpan berkala ke server + snapshot lokal,
  // supaya ujian bisa dilanjut kalau tab/browser tertutup.
  // ==========================================

  let autosaveAktif = false;

  let autosaveTanda = null;

  let autosaveBarisDicoba = false;


  function kunciSnapshot() {
    return "jawaban_ujian_" + ulanganid;
  }


  function simpanSnapshotLokal() {
    if (modeLatihan || !ulanganid) return;
    try {
      localStorage.setItem(
        kunciSnapshot(),
        JSON.stringify({ jawaban: jawabanSiswa, waktu: window.UJIAN_WAKTU || {} })
      );
    } catch (e) { /* penyimpanan penuh/ditolak — abaikan */ }
  }


  async function autosaveServer() {
    if (!autosaveAktif || modeLatihan || !ulanganid || sedangMenyimpan) return;
    const tanda = JSON.stringify({ jawaban: jawabanSiswa, waktu: window.UJIAN_WAKTU || {} });
    if (tanda === autosaveTanda) return;
    autosaveTanda = tanda;
    simpanSnapshotLokal();
    const kirimBaris = !autosaveBarisDicoba;
    autosaveBarisDicoba = true;
    try {
      const res = await fetch("api/ujian.php?aksi=autosave", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        keepalive: true,
        body: JSON.stringify({
          ulanganid: Number(ulanganid),
          jawaban: jawabanSiswa,
          waktu: window.UJIAN_WAKTU || {},
          mulai_baris: kirimBaris
        })
      });
      const data = await res.json();
      if (data && data.ok === false && String(data.pesan || "").indexOf("sudah selesai") !== -1) {
        autosaveAktif = false;
      }
    } catch (e) { /* offline: snapshot lokal tetap menjaga jawaban */ }
  }


  setInterval(function () { autosaveServer(); }, 4000);

  document.addEventListener("visibilitychange", function () {
    if (document.visibilityState === "hidden") autosaveServer();
  });

  window.addEventListener("pagehide", function () { autosaveServer(); });


  // ==========================================
  // AMBIL ULANGAN ID
  // ==========================================

  const params = new URLSearchParams(
    window.location.search
  );

  let ulanganid = params.get("ulanganid");

  // mode latihan: latihan=1 -> soal dibuka beserta kunci, hasil tidak disimpan.
  const modeLatihan = params.get("latihan") === "1";

  // kode ruang: dari URL saat masuk lewat kolom kode; disimpan agar refresh tetap lolos.
  const kodeRuangDariUrl = params.get("kode");


  // Kalau URL tidak membawa ID,
  // coba ambil dari sessionStorage

  if (!ulanganid) {

    ulanganid =
      sessionStorage.getItem("ulanganid");

  }


  // Kalau ada ID, simpan ke sessionStorage

  if (ulanganid) {

    sessionStorage.setItem(
      "ulanganid",
      ulanganid
    );

    if (kodeRuangDariUrl) {
      sessionStorage.setItem(
        "kode_ujian_" + ulanganid,
        kodeRuangDariUrl
      );
    }

  }


  // ==========================================
  // SAAT HALAMAN DIBUKA
  // ==========================================

  document.addEventListener(
    "DOMContentLoaded",
    async function () {

      // sessionStorage bisa kosong (tab baru) — isi dari sesi server dulu.
      try {
        if (!sessionStorage.getItem("userid")) {
          const rInfo = await fetch("api/profil.php?aksi=info");
          const dInfo = await rInfo.json();
          if (dInfo.ok && dInfo.data && dInfo.data.userid) {
            sessionStorage.setItem("userid", String(dInfo.data.userid));
            if (dInfo.data.nama) sessionStorage.setItem("nama_siswa", dInfo.data.nama);
            if (dInfo.data.kelas) sessionStorage.setItem("kelas", dInfo.data.kelas);
          }
        }
      } catch (e) {
        // biarkan; alur berikutnya yang menangani sesi bermasalah
      }

      const nama =
        sessionStorage.getItem(
          "nama_siswa"
        );

      const kelas =
        sessionStorage.getItem(
          "kelas"
        );


      document.getElementById(
        "namaSiswa"
      ).textContent =
        "Siswa: " + (nama || "-");


      document.getElementById(
        "kelasSiswa"
      ).textContent =
        "Kelas: " + (kelas || "-");


      // ======================================
      // MUAT LAGI TANDA RAGU
      // ======================================

      try {
        soalRagu =
          JSON.parse(
            sessionStorage.getItem("soal_ragu")
          ) || {};
      } catch (e) {
        soalRagu = {};
      }


      // ======================================
      // SIMPAN WAKTU MULAI
      // HANYA DI SESSION STORAGE
      // ======================================

      const waktuMulai =
        sessionStorage.getItem(
          "waktu_mulai"
        );


      if (!waktuMulai) {

        sessionStorage.setItem(
          "waktu_mulai",
          new Date().toISOString()
        );

      }


      // ======================================
      // CEK ID ULANGAN
      // ======================================

      if (!ulanganid) {

        tampilError(
          "ID ulangan tidak ditemukan."
        );

        return;

      }


      // ======================================
      // AMBIL SOAL
      // ======================================

      await ambilSoal();

    }
  );


  // ==========================================
  // AMBIL SOAL DARI SUPABASE
  // ==========================================

  async function ambilSoal() {

    try {

      const kodeUjian =
        params.get("kode") ||
        sessionStorage.getItem("kode_ujian_" + ulanganid) ||
        "";

      const resSoal = await fetch(
        `api/ujian.php?aksi=soal&ulanganid=${ulanganid}` +
          (modeLatihan ? "&latihan=1" : "") +
          (kodeUjian ? "&kode=" + encodeURIComponent(kodeUjian) : "")
      );

      const hasilSoal = await resSoal.json();


      if (!hasilSoal.ok) {

        throw new Error(hasilSoal.pesan);

      }


      const dataSoal = hasilSoal.soal;
      const dataJawaban = hasilSoal.jawaban;


      // ======================================
      // CEK SOAL
      // ======================================

      if (
        !dataSoal ||
        dataSoal.length === 0
      ) {

        tampilError(
          "Belum ada soal untuk ulangan ini."
        );

        return;

      }


      // soal + jawaban sudah dari api


      // ======================================
      // GABUNG SOAL + JAWABAN
      // ======================================

      semuaSoal =
        dataSoal.map(
          function (soal) {

            const jawabanUntukSoal =
              (dataJawaban || []).filter(
                function (item) {

                  return String(
                    item.soalid
                  ) === String(
                    soal.soalid
                  );

                }
              );


            return {

              soalid:
                soal.soalid,

              ulanganid:
                soal.ulanganid,

              pertanyaan:
                soal.pertanyaan,

              tipe_soal:
                soal.tipe_soal,

              nomor_soal:
                soal.nomor_soal,

              gambar:
                soal.gambar || "",

              opsi_kanan:
                Array.isArray(soal.opsi_kanan)
                  ? soal.opsi_kanan
                  : null,

              items_acak:
                Array.isArray(soal.items_acak)
                  ? soal.items_acak
                  : null,

              jawaban:
                jawabanUntukSoal

            };

          }
        );


      console.log(
        "SEMUA SOAL:",
        semuaSoal
      );


      // ======================================
      // ACAK URUTAN (jika guru mengaktifkan)
      // ======================================

      function acakArray(daftar) {

        for (
          let i = daftar.length - 1;
          i > 0;
          i--
        ) {

          const j = Math.floor(
            Math.random() * (i + 1)
          );

          const temp = daftar[i];
          daftar[i] = daftar[j];
          daftar[j] = temp;

        }

        return daftar;

      }


      if (hasilSoal.acak_soal) {

        window.UJIAN_ACAK = true;

        acakArray(semuaSoal);

        semuaSoal.forEach(
          function (soal) {

            if (
              Array.isArray(soal.jawaban) &&
              soal.jawaban.length > 1
            ) {

              acakArray(soal.jawaban);

            }

          }
        );

      } else if (hasilSoal.acak_opsi) {

        // acak opsi saja: nomor soal tetap, hanya urutan pilihan yang diacak.
        window.UJIAN_ACAK = true;

        semuaSoal.forEach(
          function (soal) {

            if (
              Array.isArray(soal.jawaban) &&
              soal.jawaban.length > 1
            ) {

              acakArray(soal.jawaban);

            }

          }
        );

      }

      console.log(
        "SEMUA JAWABAN:",
        dataJawaban
      );


      // ======================================
      // WAKTU MULAI DARI SERVER (resume)
      // timer dihitung dari waktu server, bukan muat ulang tab.
      // ======================================

      if (!modeLatihan && hasilSoal.waktu_mulai) {

        const msMulai = Date.parse(hasilSoal.waktu_mulai);

        if (!isNaN(msMulai)) {

          const durasiMs = (Number(hasilSoal.durasi) || 60) * 60000;

          sessionStorage.setItem(
            "waktu_akhir_" + ulanganid,
            String(msMulai + durasiMs)
          );

          window.WAKTU_DARI_SERVER = true;

        }

      }


      // ======================================
      // PULIHKAN JAWABAN (snapshot lokal / server)
      // ======================================

      if (!modeLatihan) pulihkanJawaban(hasilSoal);


      // ======================================
      // TAMPILKAN UJIAN
      // ======================================

      document.getElementById(
        "loading"
      ).style.display = "none";


      document.getElementById(
        "error"
      ).style.display = "none";


      if (modeLatihan) {
        document.getElementById("bannerLatihan").hidden = false;
      }


      if (hasilSoal.nama_ujian) {
        document.getElementById("judulUlangan").textContent = hasilSoal.nama_ujian;
      }


      if (hasilSoal.game_aktif) {

        // mode game (Quizizz): satu soal per layar, dikerjakan game-mode.js
        document.getElementById(
          "areaUjian"
        ).style.display = "none";


        document.getElementById(
          "areaGame"
        ).style.display = "block";


        mulaiTimer(hasilSoal.durasi);


        document.dispatchEvent(
          new CustomEvent("ujian:game", {
            detail: { durasi: hasilSoal.durasi, nama: hasilSoal.nama_ujian || "", bukaPembahasan: !!hasilSoal.buka_pembahasan }
          })
        );

      } else {

        document.getElementById(
          "areaUjian"
        ).style.display = "block";


        buatNomorNavigasi();

        renderRaguList();

        tampilkanSoal();

        mulaiTimer(hasilSoal.durasi);

      }


      // autosave mulai berjalan setelah soal tampil (non-latihan).
      if (!modeLatihan) {
        autosaveAktif = true;
        autosaveTanda = null;
      }

      document.dispatchEvent(
        new CustomEvent("ujian:siap")
      );

    }

    catch (error) {

      console.error(
        "Gagal mengambil soal:",
        error
      );


      tampilError(
        "Gagal mengambil soal: " +
        error.message
      );

    }

  }


  // ==========================================
  // TAMPILKAN SOAL
  // ==========================================

  function tampilkanSoal() {

    const soal =
      semuaSoal[
        nomorSekarang
      ];


    if (!soal) {

      return;

    }


    catatWaktuSoal();
    waktuSoalId = soal.soalid;
    waktuSoalMulai = Date.now();


    document.getElementById(
      "nomorSoal"
    ).textContent =
      "Soal " +
      (nomorSekarang + 1) +
      " dari " +
      semuaSoal.length;


    document.getElementById(
      "pertanyaan"
    ).textContent =
      soal.pertanyaan;


    const fotoUjian =
      document.getElementById(
        "fotoSoalUjian"
      );

    if (soal.gambar) {
      fotoUjian.src = soal.gambar;
      fotoUjian.hidden = false;
    } else {
      fotoUjian.removeAttribute("src");
      fotoUjian.hidden = true;
    }


    const pilihanContainer =
      document.getElementById(
        "pilihan"
      );


    pilihanContainer.innerHTML = "";


    const tipeSoalAktif =
      soal.tipe_soal || "pilihan ganda";


    // ======================================
    // ISIAN SINGKAT
    // ======================================

    if (tipeSoalAktif === "isian") {

      const sudah =
        typeof jawabanSiswa[soal.soalid] === "string"
          ? jawabanSiswa[soal.soalid]
          : "";

      const labelIsian =
        document.createElement("label");

      labelIsian.className = "isian-label";
      labelIsian.textContent = "Jawaban singkat";

      const inputIsian =
        document.createElement("input");

      inputIsian.type = "text";
      inputIsian.className = "isian-input";
      inputIsian.value = sudah;
      inputIsian.placeholder = "Ketik jawabanmu di sini...";
      inputIsian.maxLength = 200;
      inputIsian.setAttribute(
        "aria-label",
        "Jawaban singkat"
      );

      inputIsian.addEventListener(
        "input",
        function () {

          const isi =
            inputIsian.value.trim();

          if (isi) {

            jawabanSiswa[soal.soalid] = isi;

          } else {

            delete jawabanSiswa[soal.soalid];

          }

          updateNomorNavigasi();

        }
      );

      pilihanContainer.appendChild(
        labelIsian
      );

      pilihanContainer.appendChild(
        inputIsian
      );

    }


    // ======================================
    // ESSAY (jawaban uraian, dinilai guru)
    // ======================================

    else if (tipeSoalAktif === "essay") {

      const sudah =
        typeof jawabanSiswa[soal.soalid] === "string"
          ? jawabanSiswa[soal.soalid]
          : "";

      const labelEssay =
        document.createElement("label");

      labelEssay.className = "isian-label";
      labelEssay.textContent =
        "Jawaban uraian (dinilai guru setelah ujian)";

      const textareaEssay =
        document.createElement("textarea");

      textareaEssay.className =
        "isian-input isian-essay";
      textareaEssay.value = sudah;
      textareaEssay.placeholder =
        "Ketik jawaban uraianmu di sini...";
      textareaEssay.rows = 6;
      textareaEssay.maxLength = 2000;
      textareaEssay.setAttribute(
        "aria-label",
        "Jawaban uraian"
      );

      textareaEssay.addEventListener(
        "input",
        function () {

          const isi =
            textareaEssay.value.trim();

          if (isi) {

            jawabanSiswa[soal.soalid] = isi;

          } else {

            delete jawabanSiswa[soal.soalid];

          }

          updateNomorNavigasi();

        }
      );

      pilihanContainer.appendChild(
        labelEssay
      );

      pilihanContainer.appendChild(
        textareaEssay
      );

    }


    // ======================================
    // MATCHING (cocokkan pasangan)
    // ======================================

    else if (tipeSoalAktif === "matching") {

      renderMatching(
        pilihanContainer,
        soal
      );

    }


    // ======================================
    // URUTKAN (susun urutan item)
    // ======================================

    else if (tipeSoalAktif === "urutkan") {

      renderUrutkan(
        pilihanContainer,
        soal
      );

    }


    // ======================================
    // KOMPLEKS (banyak jawaban)
    // ======================================

    else if (tipeSoalAktif === "kompleks") {

      renderOpsiCentang(
        pilihanContainer,
        soal,
        true
      );

    }


    // ======================================
    // PILIHAN GANDA / BENAR-SALAH
    // ======================================

    else {

      renderOpsiCentang(
        pilihanContainer,
        soal,
        false
      );

    }


    // ======================================
    // TOMBOL SEBELUMNYA
    // ======================================

    document.getElementById(
      "btnSebelum"
    ).disabled =
      nomorSekarang === 0;


    // ======================================
    // TOMBOL SELANJUTNYA / SELESAI
    // ======================================

    if (
      nomorSekarang ===
      semuaSoal.length - 1
    ) {

      document.getElementById(
        "btnSelanjutnya"
      ).style.display =
        "none";


      document.getElementById(
        "btnSelesai"
      ).style.display =
        "inline-block";

    }

    else {

      document.getElementById(
        "btnSelanjutnya"
      ).style.display =
        "inline-block";


      document.getElementById(
        "btnSelesai"
      ).style.display =
        "none";

    }


    // ======================================
    // STATUS TOMBOL RAGU
    // ======================================

    const btnRagu =
      document.getElementById("btnRagu");

    const ditandai =
      Boolean(soalRagu[soal.soalid]);


    btnRagu.textContent =
      ditandai
        ? "Ditandai Ragu ✓"
        : "Ragu-ragu";

    btnRagu.classList.toggle(
      "aktif",
      ditandai
    );


    updateNomorNavigasi();

  }


  // ==========================================
  // PILIH JAWABAN
  // ==========================================

  // ==========================================
  // RENDER MATCHING
  // kolom kiri dari rows jawaban; kolom kanan dari opsi_kanan (teracak).
  // jawabanSiswa[soalid] = { label kiri: teks kanan dipilih }
  // ==========================================

  function renderMatching(wadah, soal) {

    const baris = (soal.jawaban || []).map(j => {
      let d = null;
      try { d = JSON.parse(j.isi_jawaban || ""); } catch (e) { d = null; }
      const kiri = d && d.k != null ? String(d.k) : "";
      const kunci = d && d.b != null ? String(d.b) : "";
      return { label: String(j.pilihan ?? ""), kiri, kunci };
    }).filter(r => r.kiri !== "");

    let opsiKanan = Array.isArray(soal.opsi_kanan) && soal.opsi_kanan.length
      ? soal.opsi_kanan.map(String)
      : baris.map(r => r.kunci).filter(Boolean);

    if (!opsiKanan.length) opsiKanan = baris.map((r, i) => r.kunci || ("Opsi " + (i + 1)));

    const tersimpan = (jawabanSiswa[soal.soalid] && typeof jawabanSiswa[soal.soalid] === "object" && !Array.isArray(jawabanSiswa[soal.soalid]))
      ? jawabanSiswa[soal.soalid]
      : {};

    const judul = document.createElement("p");
    judul.className = "matching-hint";
    judul.textContent = "Pilih pasangan yang tepat untuk setiap item di kolom kiri.";
    wadah.appendChild(judul);

    const daftar = document.createElement("div");
    daftar.className = "matching-daftar";

    baris.forEach(r => {

      const barisEl = document.createElement("div");
      barisEl.className = "matching-baris";

      const kiri = document.createElement("span");
      kiri.className = "matching-kiri";
      kiri.textContent = r.label + ". " + r.kiri;

      const select = document.createElement("select");
      select.className = "matching-select";
      select.setAttribute("aria-label", "Pasangan untuk " + r.kiri);

      const opsiKosong = document.createElement("option");
      opsiKosong.value = "";
      opsiKosong.textContent = "— pilih jawaban —";
      select.appendChild(opsiKosong);

      opsiKanan.forEach(teks => {
        const op = document.createElement("option");
        op.value = teks;
        op.textContent = teks;
        select.appendChild(op);
      });

      if (tersimpan[r.label]) select.value = tersimpan[r.label];

      select.addEventListener("change", () => {

        const sekarang = {};

        daftar.querySelectorAll(".matching-baris").forEach(b => {
          const lab = b.dataset.label;
          const val = b.querySelector("select").value;
          if (val) sekarang[lab] = val;
        });

        const jumlahBaris = baris.length;
        const jumlahTerisi = Object.keys(sekarang).length;

        if (jumlahTerisi && jumlahTerisi === jumlahBaris) {
          jawabanSiswa[soal.soalid] = sekarang;
        } else if (jumlahTerisi) {
          jawabanSiswa[soal.soalid] = sekarang;
        } else {
          delete jawabanSiswa[soal.soalid];
        }

        updateNomorNavigasi();

      });

      barisEl.dataset.label = r.label;
      barisEl.append(kiri, select);
      daftar.appendChild(barisEl);

    });

    wadah.appendChild(daftar);

  }


  // ==========================================
  // RENDER URUTKAN
  // item tampil sesuai items_acak (teracak dari server);
  // jawabanSiswa[soalid] = [teks item sesuai urutan siswa]
  // ==========================================

  function renderUrutkan(wadah, soal) {

    let itemTampil = Array.isArray(soal.items_acak) && soal.items_acak.length
      ? soal.items_acak.map(String)
      : (soal.jawaban || [])
          .slice()
          .sort((a, b) => (Number(a.pilihan) || 0) - (Number(b.pilihan) || 0))
          .map(j => String(j.isi_jawaban || ""))
          .filter(Boolean);

    const tersimpan = Array.isArray(jawabanSiswa[soal.soalid])
      ? jawabanSiswa[soal.soalid].map(String)
      : null;

    // kalau ada jawaban tersimpan (resume), pakai urutan siswa
    if (tersimpan && tersimpan.length === itemTampil.length) {
      itemTampil = tersimpan;
    }

    const judul = document.createElement("p");
    judul.className = "matching-hint";
    judul.textContent = "Gunakan tombol panah untuk menyusun urutan, dari yang paling atas.";
    wadah.appendChild(judul);

    const daftar = document.createElement("div");
    daftar.className = "urutkan-daftar";

    const gerakkan = (idx, arah) => {

      const target = idx + arah;
      if (target < 0 || target >= itemTampil.length) return;

      const t = itemTampil[idx];
      itemTampil[idx] = itemTampil[target];
      itemTampil[target] = t;

      jawabanSiswa[soal.soalid] = itemTampil.slice();
      updateNomorNavigasi();
      tampilkanSoal();

    };

    itemTampil.forEach((teks, idx) => {

      const barisEl = document.createElement("div");
      barisEl.className = "urutkan-baris";

      const nomor = document.createElement("span");
      nomor.className = "urutkan-nomor";
      nomor.textContent = String(idx + 1);

      const isi = document.createElement("span");
      isi.className = "urutkan-teks";
      isi.textContent = teks;

      const naik = document.createElement("button");
      naik.type = "button";
      naik.className = "urutkan-tombol";
      naik.textContent = "▲";
      naik.setAttribute("aria-label", "Naikkan " + teks);
      naik.disabled = idx === 0;
      naik.addEventListener("click", () => gerakkan(idx, -1));

      const turun = document.createElement("button");
      turun.type = "button";
      turun.className = "urutkan-tombol";
      turun.textContent = "▼";
      turun.setAttribute("aria-label", "Turunkan " + teks);
      turun.disabled = idx === itemTampil.length - 1;
      turun.addEventListener("click", () => gerakkan(idx, 1));

      barisEl.append(nomor, isi, naik, turun);
      daftar.appendChild(barisEl);

    });

    wadah.appendChild(daftar);

  }


  // ==========================================
  // RENDER OPSI PG / KOMPLEKS / BS
  // ==========================================

  function renderOpsiCentang(
    wadah,
    soal,
    ganda
  ) {

    const daftarPilihan =
      Array.isArray(
        soal.jawaban
      )
        ? [...soal.jawaban]
        : [];


    if (
      daftarPilihan.length === 0
    ) {

      wadah.innerHTML = `
        <div class="tidak-ada-jawaban">
          Pilihan jawaban belum ditemukan.
        </div>
      `;

      return;

    }


    // Urutan asli (A, B, C...) kecuali guru mengaktifkan acak.
    if (!window.UJIAN_ACAK) {

      daftarPilihan.sort(
        function (a, b) {

          return String(
            a.pilihan
          ).localeCompare(
            String(
              b.pilihan
            )
          );

        }
      );

    }


    const tersimpan =
      jawabanSiswa[
        soal.soalid
      ];

    const dipilihBanyak =
      ganda && Array.isArray(tersimpan)
        ? tersimpan
        : [];


    if (ganda) {

      const info =
        document.createElement(
          "p"
        );

      info.className =
        "petunjuk-ganda";

      info.textContent =
        "Boleh pilih lebih dari satu jawaban.";

      wadah.appendChild(
        info
      );

    }


    daftarPilihan.forEach(
      function (itemJawaban) {

        const label =
          document.createElement(
            "label"
          );


        label.className =
          "jawaban";


        const sedangDipilih = ganda
          ? dipilihBanyak.indexOf(
              itemJawaban.pilihan
            ) >= 0
          : tersimpan ===
            itemJawaban.pilihan;


        if (sedangDipilih) {

          label.classList.add(
            "selected"
          );

        }


        label.innerHTML = `
          <input
            type="${ganda ? "checkbox" : "radio"}"
            name="jawaban-${soal.soalid}"
            value="${escapeHTML(
              itemJawaban.pilihan
            )}"
            ${sedangDipilih ? "checked" : ""}
          >

          <strong>
            ${escapeHTML(
              itemJawaban.pilihan
            )}.
          </strong>

          ${escapeHTML(
            itemJawaban.isi_jawaban
          )}
        `;


        const kotak =
          label.querySelector(
            "input"
          );


        kotak.addEventListener(
          "change",
          function () {

            if (ganda) {

              const sekarang =
                Array.isArray(
                  jawabanSiswa[
                    soal.soalid
                  ]
                )
                  ? [
                      ...jawabanSiswa[
                        soal.soalid
                      ]
                    ]
                  : [];

              const posisi =
                sekarang.indexOf(
                  itemJawaban.pilihan
                );

              if (
                kotak.checked &&
                posisi < 0
              ) {

                sekarang.push(
                  itemJawaban.pilihan
                );

              }

              if (
                !kotak.checked &&
                posisi >= 0
              ) {

                sekarang.splice(
                  posisi,
                  1
                );

              }

              if (
                sekarang.length
              ) {

                sekarang.sort();

                jawabanSiswa[
                  soal.soalid
                ] = sekarang;

              } else {

                delete jawabanSiswa[
                  soal.soalid
                ];

              }

              label.classList.toggle(
                "selected",
                kotak.checked
              );

              updateNomorNavigasi();

            } else {

              pilihJawaban(
                soal.soalid,
                itemJawaban.pilihan
              );

            }

          }
        );


        wadah.appendChild(
          label
        );

      }
    );

  }


  // ==========================================
  // PULIHKAN JAWABAN (autosave & resume)
  // prioritas: snapshot lokal (paling baru) -> jawaban tersimpan di server.
  // ==========================================

  function pulihkanJawaban(hasilSoal) {

    let sumber = null;

    try {
      const raw = localStorage.getItem(kunciSnapshot());
      if (raw) sumber = JSON.parse(raw);
    } catch (e) {
      sumber = null;
    }

    if (sumber && sumber.jawaban && typeof sumber.jawaban === "object") {
      jawabanSiswa = sumber.jawaban;
      if (sumber.waktu && typeof sumber.waktu === "object") {
        window.UJIAN_WAKTU = Object.assign(window.UJIAN_WAKTU || {}, sumber.waktu);
      }
      return;
    }

    const dariServer = hasilSoal.jawaban_siswa;

    if (dariServer && dariServer.jawaban && typeof dariServer.jawaban === "object") {
      jawabanSiswa = dariServer.jawaban;
      if (dariServer.waktu && typeof dariServer.waktu === "object") {
        window.UJIAN_WAKTU = Object.assign(window.UJIAN_WAKTU || {}, dariServer.waktu);
      }
    }

  }


  function pilihJawaban(
    soalid,
    pilihan
  ) {

    jawabanSiswa[
      soalid
    ] = pilihan;


    tampilkanSoal();

  }


  // ==========================================
  // BUAT NOMOR SOAL
  // ==========================================

  function buatNomorNavigasi() {

    const container =
      document.getElementById(
        "nomorNavigasi"
      );


    container.innerHTML = "";


    semuaSoal.forEach(
      function (soal, index) {

        const button =
          document.createElement(
            "button"
          );


        button.className =
          "nomor-btn";


        button.textContent =
          index + 1;


        button.addEventListener(
          "click",
          function () {

            nomorSekarang =
              index;

            tampilkanSoal();

          }
        );


        container.appendChild(
          button
        );

      }
    );

  }


  // ==========================================
  // UPDATE NOMOR SOAL
  // ==========================================

  function updateNomorNavigasi() {

    const buttons =
      document.querySelectorAll(
        ".nomor-btn"
      );


    buttons.forEach(
      function (button, index) {

        button.classList.remove(
          "active"
        );

        button.classList.remove(
          "dijawab"
        );

        button.classList.remove(
          "ragu-btn"
        );


        if (
          index ===
          nomorSekarang
        ) {

          button.classList.add(
            "active"
          );

        }


        const id =
          semuaSoal[
            index
          ].soalid;


        if (
          jawabanSiswa[id]
        ) {

          button.classList.add(
            "dijawab"
          );

        }


        if (
          soalRagu[id]
        ) {

          button.classList.add(
            "ragu-btn"
          );

        }

      }
    );

  }


  // ==========================================
  // SOAL SEBELUMNYA
  // ==========================================

  function soalSebelumnya() {

    if (
      nomorSekarang > 0
    ) {

      nomorSekarang--;

      tampilkanSoal();

    }

  }


  // ==========================================
  // SOAL BERIKUTNYA
  // ==========================================

  function soalBerikutnya() {

    if (
      nomorSekarang <
      semuaSoal.length - 1
    ) {

      nomorSekarang++;

      tampilkanSoal();

    }

  }


  // ==========================================
  // RAGU-RAGU
  // ==========================================

  function tandaiRagu() {

    const soal =
      semuaSoal[
        nomorSekarang
      ];


    if (!soal) {

      return;

    }


    soalRagu[
      soal.soalid
    ] =
      !soalRagu[
        soal.soalid
      ];


    sessionStorage.setItem(
      "soal_ragu",
      JSON.stringify(soalRagu)
    );


    renderRaguList();


    if (
      nomorSekarang <
      semuaSoal.length - 1
    ) {

      nomorSekarang++;

      tampilkanSoal();

    } else {

      tampilkanSoal();

    }

  }


  // ==========================================
  // DAFTAR LOMPAT SOAL RAGU
  // ==========================================

  function renderRaguList() {

    const kotak =
      document.getElementById("raguList");

    const isi =
      document.getElementById("raguChips");

    const kosong =
      document.getElementById("raguKosong");


    if (!kotak || !isi) {
      return;
    }


    isi.innerHTML = "";


    const daftar = [];


    semuaSoal.forEach(
      function (soal, index) {

        if (soalRagu[soal.soalid]) {
          daftar.push(index);
        }

      }
    );


    if (daftar.length === 0) {

      kotak.style.display = "none";

      if (kosong) kosong.hidden = true;

      return;

    }


    kotak.style.display = "flex";

    if (kosong) kosong.hidden = true;


    daftar.forEach(function (index) {

      const chip =
        document.createElement("button");

      chip.className = "ragu-chip";

      chip.textContent = index + 1;

      chip.title =
        "Lompat ke soal " + (index + 1);

      chip.addEventListener(
        "click",
        function () {

          nomorSekarang = index;

          tampilkanSoal();

          const kotakSoal =
            document.querySelector(
              ".question-box"
            );

          if (kotakSoal) {
            kotakSoal.scrollIntoView({
              behavior: "smooth",
              block: "start",
            });
          }

        }
      );

      isi.appendChild(chip);

    });

  }


  // ==========================================
  // TIMER
  // ==========================================

  function mulaiTimer(durasiMenit) {

    const kunciAkhir =
      "waktu_akhir_" + ulanganid;


    let akhir =
      Number(
        sessionStorage.getItem(kunciAkhir)
      );


    // waktu mulai dari server: kalau sudah lewat, ujian habis — kirim otomatis.
    if (window.WAKTU_DARI_SERVER && akhir && akhir <= Date.now()) {
      selesaiUjian(true);
      return;
    }


    if (!akhir || akhir <= Date.now()) {

      if (
        !Number(durasiMenit) ||
        Number(durasiMenit) <= 0
      ) {
        durasiMenit = 60;
      }

      akhir =
        Date.now() +
        Number(durasiMenit) * 60000;

      sessionStorage.setItem(
        kunciAkhir,
        String(akhir)
      );

    }


    const hitung = function () {

      waktuTersisa = Math.max(
        0,
        Math.ceil(
          (akhir - Date.now()) / 1000
        )
      );

      tampilkanTimer();


      if (waktuTersisa <= 0) {

        clearInterval(timerInterval);

        if (window.Notifikasi) {
          Notifikasi.peringatan("Waktu ulangan habis. Jawaban dikirim otomatis.");
        }

        selesaiUjian(true);

      }

    };


    hitung();

    if (waktuTersisa <= 0) {
      return;
    }


    timerInterval = setInterval(hitung, 1000);

  }


  // ==========================================
  // TAMPILKAN TIMER
  // ==========================================

  function tampilkanTimer() {

    const menit =
      Math.floor(
        waktuTersisa / 60
      );


    const detik =
      waktuTersisa % 60;


    const elTimer =
      document.getElementById(
        "timer"
      );

    elTimer.textContent =
      String(menit)
        .padStart(2, "0") +
      ":" +
      String(detik)
        .padStart(2, "0");

    elTimer.classList.toggle(
      "timer--kritis",
      waktuTersisa > 0 && waktuTersisa <= 300
    );

    const pesanTimer =
      document.getElementById(
        "timerPesan"
      );

    if (pesanTimer) {
      [300, 60, 10].forEach(function (ambang) {
        if (
          waktuTersisa === ambang &&
          !tampilkanTimer._bilang[ambang]
        ) {
          tampilkanTimer._bilang[ambang] = true;
          pesanTimer.textContent =
            ambang >= 60
              ? "Sisa waktu " + (ambang / 60) + " menit"
              : "Sisa waktu " + ambang + " detik";
        }
      });
    }

  }

  tampilkanTimer._bilang = {};


  // ==========================================
  // SELESAI UJIAN
  // ==========================================

  var sedangMenyimpan = false;

  async function selesaiUjian(tanpaKonfirmasi) {

    if (sedangMenyimpan) return;
    sedangMenyimpan = true;

    catatWaktuSoal();

    const jumlahDijawab =
      Object.keys(
        jawabanSiswa
      ).length;


    if (!tanpaKonfirmasi) {

      // daftar nomor soal yang belum terjawab (termasuk jawaban kosong)
      const kosong = [];
      semuaSoal.forEach(function (soal, indeks) {
        const isi = jawabanSiswa[soal.soalid];
        const terisi = typeof isi === "string" ? isi.trim() !== "" : isi != null;
        if (!terisi) {
          kosong.push(typeof soal.nomor_soal === "number" ? soal.nomor_soal : indeks + 1);
        }
      });
      let daftarKosong = "";
      if (kosong.length) {
        const tampil = kosong.slice(0, 15).join(", ");
        daftarKosong =
          "\n\nBelum dijawab: nomor " + tampil +
          (kosong.length > 15 ? " (dan " + (kosong.length - 15) + " lainnya)" : "");
      }

      const yakin = window.Notifikasi
        ? await Notifikasi.konfirmasi(
            "Kamu sudah menjawab " +
            jumlahDijawab +
            " dari " +
            semuaSoal.length +
            " soal." +
            daftarKosong +
            "\n\n" +
            "Yakin ingin menyelesaikan ulangan?",
            { judul: "Selesaikan ulangan?" }
          )
        : confirm(
            "Kamu sudah menjawab " +
            jumlahDijawab +
            " dari " +
            semuaSoal.length +
            " soal." +
            daftarKosong +
            "\n\n" +
            "Yakin ingin menyelesaikan ulangan?"
          );


      if (!yakin) {

        sedangMenyimpan = false;

        return;

      }

    }


    try {

      // ======================================
      // STOP TIMER
      // ======================================

      clearInterval(
        timerInterval
      );


      // ======================================
      // AMBIL USER ID
      // ======================================

      const userid =
        sessionStorage.getItem(
          "userid"
        );


      if (!userid) {

        sedangMenyimpan = false;

        if (window.Notifikasi) {
          Notifikasi.gagal("Data siswa tidak ditemukan. Silakan login kembali.");
        }

        return;

      }


      // ======================================
      // CEK ULANGAN ID
      // ======================================

      if (!ulanganid) {

        sedangMenyimpan = false;

        if (window.Notifikasi) {
          Notifikasi.gagal("ID ulangan tidak ditemukan.");
        }

        return;

      }


      // ======================================
      // HITUNG JAWABAN BENAR
      // ======================================

      let jumlahBenar = 0;


      semuaSoal.forEach(
        function (soal) {

          const jawabanDipilih =
            jawabanSiswa[
              soal.soalid
            ];


          if (!jawabanDipilih) {

            return;

          }


          const jawabanBenar =
            soal.jawaban.find(
              function (jawaban) {

                return (
                  jawaban.benar === true
                );

              }
            );


          if (
            jawabanBenar &&
            jawabanDipilih ===
            jawabanBenar.pilihan
          ) {

            jumlahBenar++;

          }

        }
      );


      // ======================================
      // HITUNG NILAI
      // ======================================

      let nilai = 0;


      if (
        semuaSoal.length > 0
      ) {

        nilai =
          Math.round(
            (
              jumlahBenar /
              semuaSoal.length
            ) * 100
          );

      }


      // mode game: nilai & poin dihitung game-mode.js ( nilai = poin / jumlah soal )
      let poinGame = 0;


      if (
        window.UJIAN_GAME &&
        window.UJIAN_GAME.aktif
      ) {

        poinGame =
          Number(window.UJIAN_GAME.poin) || 0;


        nilai =
          Number(window.UJIAN_GAME.nilai) || 0;


        jumlahBenar =
          Number(window.UJIAN_GAME.benar) || 0;

      }


      console.log(
        "Jumlah benar:",
        jumlahBenar
      );


      console.log(
        "Nilai:",
        nilai
      );


      // latihan: nilai sudah dihitung lokal dari kunci — jangan kirim hasil ke server.
      let hasilSimpan = { ok: true };

      if (!modeLatihan) {

        const resSimpan = await fetch(
          "api/ujian.php?aksi=simpan",
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify({
              ulanganid: Number(ulanganid),
              userid: Number(userid),
              nilai: nilai,
              poin: poinGame,
              jawaban: jawabanSiswa,
              waktu: window.UJIAN_WAKTU || {}
            }),
          }
        );

        hasilSimpan = await resSimpan.json();

      }


      if (!hasilSimpan.ok) {

        throw new Error(hasilSimpan.pesan);

      }


      // ujian biasa: nilai resmi dihitung server dari kunci (browser tidak pegang kunci).
      if (
        typeof hasilSimpan.nilai === "number" &&
        !(
          window.UJIAN_GAME &&
          window.UJIAN_GAME.aktif
        )
      ) {

        nilai = hasilSimpan.nilai;

        if (typeof hasilSimpan.benar === "number") {
          jumlahBenar = hasilSimpan.benar;
        }

      }


      // latihan: tampilkan nilai latihan, jawaban tidak disimpan, kembali ke daftar.
      if (modeLatihan) {

        if (window.Notifikasi) {
          Notifikasi.sukses(
            "Latihan selesai — nilai kamu " +
              nilai +
              " (" +
              jumlahBenar +
              " dari " +
              semuaSoal.length +
              " benar). Jawaban tidak disimpan."
          );
        }

        setTimeout(function () {
          window.location.href = "siswa.php";
        }, 1800);

        return;
      }


      // ======================================
      // SIMPAN KE SESSION STORAGE
      // ======================================

      sessionStorage.setItem(
        "jawaban_siswa",
        JSON.stringify(
          jawabanSiswa
        )
      );


      sessionStorage.setItem(
        "soal_ujian",
        JSON.stringify(
          semuaSoal
        )
      );


      sessionStorage.setItem(
        "ulanganid",
        ulanganid
      );


      sessionStorage.setItem(
        "nilai",
        nilai
      );


      sessionStorage.setItem(
        "jumlah_benar",
        jumlahBenar
      );


      if (typeof hasilSimpan.salah === "number") {

        sessionStorage.setItem(
          "jumlah_salah",
          hasilSimpan.salah
        );

        sessionStorage.setItem(
          "jumlah_kosong",
          hasilSimpan.kosong
        );

      }


      sessionStorage.setItem(
        "waktu_tersisa",
        waktuTersisa
      );


      // ujian selesai: matikan autosave & bersihkan snapshot lokal.
      autosaveAktif = false;
      try {
        localStorage.removeItem(kunciSnapshot());
      } catch (e) { /* abaikan */ }


      // ======================================
      // PINDAH KE HALAMAN HASIL
      // ======================================

      window.location.href =
        "hasil_ulangan.php?ulanganid=" +
        encodeURIComponent(
          ulanganid
        ) +
        (
          window.UJIAN_PEMBAHASAN
            ? "&pembahasan=1"
            : ""
        );

    }


    catch (error) {

      console.error(
        "Gagal menyimpan hasil ulangan:",
        error
      );

      if (
        error.message &&
        error.message.indexOf("sudah selesai") !== -1
      ) {

        if (window.Notifikasi) {
          Notifikasi.info("Nilai kamu sudah tersimpan sebelumnya.");
        }

        setTimeout(function () {
          window.location.href =
            "hasil_ulangan.php?ulanganid=" +
            encodeURIComponent(ulanganid) +
            (window.UJIAN_PEMBAHASAN ? "&pembahasan=1" : "");
        }, 1000);

        return;

      }

      sedangMenyimpan = false;

      if (window.Notifikasi) {
        Notifikasi.gagal("Gagal menyimpan hasil ulangan:\n" + error.message);
      } else {
        alert("Gagal menyimpan hasil ulangan:\n" + error.message);
      }

    }

  }


  // ==========================================
  // ESCAPE HTML
  // ==========================================

  function escapeHTML(
    text
  ) {

    const div =
      document.createElement(
        "div"
      );


    div.textContent =
      text ?? "";


    return div.innerHTML;

  }


  // ==========================================
  // ERROR
  // ==========================================

  function tampilError(
    pesan
  ) {

    document.getElementById(
      "loading"
    ).style.display =
      "none";


    const error =
      document.getElementById(
        "error"
      );


    error.style.display =
      "block";


    error.textContent =
      pesan;

  }


  // ==========================================
  // MODE FOKUS (FULLSCREEN)
  // ==========================================

  const btnFokus =
    document.getElementById("btnFokus");

  btnFokus.addEventListener("click", function () {

    if (!document.fullscreenElement) {
      if (document.documentElement.requestFullscreen) {
        document.documentElement.requestFullscreen().catch(function () {
          if (window.Notifikasi) {
            Notifikasi.peringatan("Browser menolak masuk mode fokus.");
          }
        });
      } else if (window.Notifikasi) {
        Notifikasi.peringatan("Browser ini belum mendukung mode fokus.");
      }
    } else {
      document.exitFullscreen();
    }

  });

  document.addEventListener("fullscreenchange", function () {

    const aktif = Boolean(document.fullscreenElement);

    btnFokus.setAttribute("aria-pressed", String(aktif));

    document.getElementById("fokusTeks").textContent =
      aktif ? "Keluar Fokus" : "Mode Fokus";

  });


  // ==========================================
  // SHORTCUT PAPAN KETIK
  // 1-5 pilih opsi, panah kiri/kanan navigasi,
  // R tandai ragu. Tidak aktif saat mengetik.
  // ==========================================

  document.addEventListener("keydown", function (e) {

    if (e.ctrlKey || e.metaKey || e.altKey) return;

    const t = e.target;

    if (
      t &&
      (t.tagName === "INPUT" ||
        t.tagName === "TEXTAREA" ||
        t.tagName === "SELECT" ||
        t.isContentEditable)
    ) {
      return;
    }

    const areaUjian = document.getElementById("areaUjian");

    if (!areaUjian || areaUjian.style.display === "none") return;

    if (typeof semuaSoal === "undefined" || !semuaSoal.length) return;

    if (e.key === "ArrowRight") {
      soalBerikutnya();
      return;
    }

    if (e.key === "ArrowLeft") {
      soalSebelumnya();
      return;
    }

    if (e.key === "r" || e.key === "R") {
      tandaiRagu();
      return;
    }

    if (/^[1-5]$/.test(e.key)) {

      const labels = document.querySelectorAll("#pilihan label.jawaban");
      const idx = Number(e.key) - 1;

      if (labels[idx]) {
        const input = labels[idx].querySelector("input");
        if (input) {
          input.click();
          input.focus();
          e.preventDefault();
        }
      }

    }

  });

</script>

<script src="assets/js/notifikasi.js"></script>
<script src="assets/js/game-skor.js"></script>
<script src="assets/js/avatar.js"></script>
<script src="assets/js/game-mode.js"></script>
<script src="assets/js/anti-curang.js"></script>

</body>
</html>