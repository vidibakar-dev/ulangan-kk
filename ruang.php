<?php
// ruang.php: lobby ruang kelas ala Quizizz (guru).
// Buka ruang -> bagikan PIN/link -> lihat peserta masuk -> Mulai (serentak) -> Akhiri.
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  header('Location: login-guru.php');
  exit;
}
$ulanganid = (int) ($_GET['ulanganid'] ?? 0);
if (!$ulanganid) {
  header('Location: jadwal_ulangan.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<title>Ruang Kelas &middot; Ujianku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="login.css?v=7">
<link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
<link rel="stylesheet" href="assets/css/topbar-guru.css?v=2">
<style>
html, body { margin: 0; padding: 0; }
:root{
  --yellow:#FFD60A; --ink:#0E0E0E; --ink-soft:#4A463C; --paper:#FFFFFF;
  --line:#141414; --green:#1F9D55; --bd:2px solid var(--line);
}
.ruang-page{min-height:calc(100dvh - 60px);box-sizing:border-box;padding:26px clamp(16px,4vw,44px) 60px;background:radial-gradient(circle at 12% 8%, #FFF1A8 0, transparent 32%),radial-gradient(circle at 88% 88%, #FFF1A8 0, transparent 28%),var(--paper)}
.ruang-in{max-width:980px;margin:0 auto}
.ruang-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:14px;margin-bottom:20px}
.ruang-head h1{font:800 clamp(24px,4vw,34px)/1.1 'Bricolage Grotesque',system-ui,sans-serif;margin:4px 0 2px}
.ruang-head p{margin:0;font:500 14px/1.5 Inter,system-ui,sans-serif;color:var(--ink-soft)}
.eyebrow{font:700 12px/1 Inter,system-ui,sans-serif;letter-spacing:.16em;text-transform:uppercase;color:#8a8272;margin:0}
.btn-back{display:inline-block;font:700 14px/1 Inter,system-ui,sans-serif;color:var(--ink);text-decoration:none;background:var(--paper);border:var(--bd);border-radius:12px;box-shadow:4px 4px 0 var(--line);padding:12px 18px;cursor:pointer}
.btn-back:hover{transform:translate(2px,2px);box-shadow:2px 2px 0 var(--line)}
.ruang-kartu{background:var(--paper);border:var(--bd);border-radius:22px;box-shadow:8px 8px 0 var(--line);padding:clamp(20px,4vw,34px)}
.ruang-status{display:inline-flex;align-items:center;gap:8px;font:800 12px/1 Inter,system-ui,sans-serif;letter-spacing:.12em;text-transform:uppercase;border:var(--bd);border-radius:999px;padding:8px 14px;background:var(--yellow)}
.ruang-status.is-berjalan{background:#DDF5E6;color:#0F7A3D}
.ruang-status.is-mati{background:#F4EFE0;color:#6b6555}
.ruang-kode{font:800 clamp(44px,9vw,84px)/1 'Bricolage Grotesque',system-ui,sans-serif;letter-spacing:.14em;color:var(--ink);margin:18px 0 6px;user-select:all}
.ruang-kode-label{font:700 13px/1 Inter,system-ui,sans-serif;letter-spacing:.14em;text-transform:uppercase;color:#8a8272;margin:0}
.ruang-share{display:flex;flex-wrap:wrap;gap:10px;margin:16px 0 6px}
.ruang-btn{font:800 15px/1 Inter,system-ui,sans-serif;border:var(--bd);border-radius:12px;background:var(--paper);color:var(--ink);box-shadow:4px 4px 0 var(--line);padding:13px 20px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.ruang-btn:hover{transform:translate(2px,2px);box-shadow:2px 2px 0 var(--line)}
.ruang-btn:focus-visible,.btn-back:focus-visible{outline:3px solid var(--line);outline-offset:3px}
.ruang-btn:disabled{opacity:.45;cursor:not-allowed;transform:none;box-shadow:4px 4px 0 var(--line)}
.ruang-btn--utama{background:var(--yellow)}
.ruang-btn--jalan{background:#DDF5E6;color:#0F7A3D}
.ruang-btn--bahaya{background:#FDE3E3;color:#8a1f1f}
.ruang-link{font:600 13px/1.4 Inter,system-ui,sans-serif;color:var(--ink-soft);word-break:break-all;background:#FFFDF3;border:2px dashed #c9c2ae;border-radius:12px;padding:10px 14px;margin-top:12px}
.ruang-timer{font:800 clamp(40px,8vw,72px)/1 'Bricolage Grotesque',system-ui,sans-serif;font-variant-numeric:tabular-nums;margin:14px 0 2px}
.ruang-peserta-head{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:26px 0 10px}
.ruang-peserta-head h2{font:800 18px/1.2 'Bricolage Grotesque',system-ui,sans-serif;margin:0}
.ruang-jumlah{font:700 14px/1 Inter,system-ui,sans-serif;color:var(--ink-soft)}
.ruang-daftar{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px}
.ruang-daftar li{display:flex;align-items:center;justify-content:space-between;gap:8px;background:#FFFDF3;border:var(--bd);border-radius:14px;padding:12px 14px;font:600 14px/1.35 Inter,system-ui,sans-serif}
.ruang-daftar li>div{min-width:0}
.ruang-daftar li>div>span:first-child{overflow-wrap:anywhere}
.ruang-daftar .kelas{font:600 12px/1 Inter,system-ui,sans-serif;color:#8a8272;display:block;margin-top:2px}
.chip{font:800 11px/1 Inter,system-ui,sans-serif;letter-spacing:.06em;text-transform:uppercase;border:2px solid var(--line);border-radius:999px;padding:5px 9px;background:var(--yellow);white-space:nowrap}
.chip.is-selesai{background:#DDF5E6;color:#0F7A3D}
.chip.is-mengerjakan{background:#FFF0CC;color:#B45309}
.ruang-kosong{font:500 14px/1.5 Inter,system-ui,sans-serif;color:var(--ink-soft);background:#FFFDF3;border:2px dashed #c9c2ae;border-radius:14px;padding:16px}
.ruang-aksi{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}
.ruang-hint{font:500 14px/1.55 Inter,system-ui,sans-serif;color:var(--ink-soft);margin:10px 0 0;max-width:56ch}
@media (max-width:600px){.ruang-aksi .ruang-btn{flex:1 1 100%;justify-content:center}}
@media (prefers-reduced-motion: reduce){.ruang-btn:hover,.btn-back:hover{transform:none}}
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
<?php $gtop_sorot = 'jadwal'; include __DIR__ . '/topbar-guru.php'; ?>
<main class="ruang-page">
  <div class="ruang-in">
    <header class="ruang-head">
      <div>
        <p class="eyebrow">Ruang Kelas</p>
        <h1 id="ruangNama">Memuat ruang&hellip;</h1>
        <p id="ruangSub">Semua kendali ada di halaman ini.</p>
      </div>
      <a class="btn-back" href="jadwal_ulangan.php?ulanganid=<?php echo $ulanganid; ?>">&larr; Kembali ke Jadwal</a>
    </header>

    <section class="ruang-kartu" aria-live="polite">
      <span class="ruang-status" id="ruangStatus">Memeriksa</span>

      <div id="areaKode" hidden>
        <p class="ruang-kode-label">PIN Ruang</p>
        <p class="ruang-kode" id="ruangKode">&mdash;</p>
        <p class="ruang-hint">Bagikan PIN atau link ini ke siswa. Siswa masuk lobby dan menunggu di sini sampai kamu menekan <strong>Mulai</strong>.</p>
        <div class="ruang-share">
          <button class="ruang-btn" id="btnSalinPin" type="button">Salin PIN</button>
          <button class="ruang-btn" id="btnSalinLink" type="button">Salin Link</button>
        </div>
        <p class="ruang-link" id="ruangLink" hidden></p>
      </div>

      <div id="areaBerjalan" hidden>
        <p class="ruang-kode-label">Sisa Waktu</p>
        <p class="ruang-timer" id="ruangTimer">&mdash;</p>
        <p class="ruang-hint" id="ruangBerjalanHint">Ujian berjalan untuk semua peserta. Timer berhenti otomatis saat waktu habis.</p>
      </div>

      <div class="ruang-kosong ruang-kosong--buka" id="areaBuka">
        <svg class="ruang-kosong__ilusi" viewBox="0 0 132 86" fill="none" aria-hidden="true">
          <rect x="10" y="14" width="56" height="58" rx="10" fill="#EFEBFF" stroke="#BEAEFF" stroke-width="2"/>
          <rect x="20" y="24" width="36" height="16" rx="5" fill="#fff" stroke="#BEAEFF" stroke-width="2"/>
          <path d="M20 50h36M20 59h24" stroke="#6C4CF1" stroke-width="3.5" stroke-linecap="round"/>
          <rect x="74" y="6" width="48" height="48" rx="14" fill="#FFD84D"/>
          <path d="M89 30v-6a9 9 0 0 1 18 0v6" stroke="#231C55" stroke-width="3.4" stroke-linecap="round"/>
          <rect x="85" y="30" width="26" height="16" rx="6" fill="#fff" stroke="#231C55" stroke-width="3"/>
          <rect x="74" y="62" width="48" height="16" rx="8" fill="#FFE3F1" stroke="#FF5D9E" stroke-width="2"/>
        </svg>
        <p class="ruang-kosong__judul">Ruangan belum dibuka</p>
        <p class="ruang-kosong__teks">Tekan <strong>Buka Ruang</strong> untuk membuat PIN dan link masuk siswa, lalu bagikan ke kelas.</p>
      </div>

      <div class="ruang-peserta-head" id="areaPesertaHead" hidden>
        <h2>Peserta</h2>
        <span class="ruang-jumlah" id="ruangJumlah" role="status">0 siswa</span>
      </div>
      <ul class="ruang-daftar" id="ruangDaftar" hidden></ul>
      <div class="ruang-kosong" id="ruangKosong" hidden>
        <svg class="ruang-kosong__ilusi" viewBox="0 0 132 86" fill="none" aria-hidden="true">
          <rect x="8" y="6" width="80" height="50" rx="10" fill="#EFEBFF" stroke="#BEAEFF" stroke-width="2"/>
          <path d="M20 22h30M20 32h22M20 42h14" stroke="#6C4CF1" stroke-width="3.5" stroke-linecap="round"/>
          <circle cx="70" cy="37" r="13" fill="#FFD84D"/>
          <path d="M65.4 37.3l3.3 3.3 6.4-6.5" stroke="#231C55" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
          <rect x="20" y="62" width="32" height="18" rx="6" fill="#fff" stroke="#BEAEFF" stroke-width="2"/>
          <rect x="62" y="62" width="32" height="18" rx="6" fill="#fff" stroke="#BEAEFF" stroke-width="2"/>
          <circle cx="36" cy="56" r="6.5" fill="#FF5D9E"/>
          <circle cx="78" cy="56" r="6.5" fill="#12C9A6"/>
          <rect x="100" y="20" width="24" height="24" rx="8" fill="#FFD84D"/>
          <path d="M106 32h12M112 26v12" stroke="#231C55" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <p class="ruang-kosong__judul">Belum ada siswa di ruang ini</p>
        <p class="ruang-kosong__teks">Salin PIN atau link lalu bagikan ke kelas. Nama siswa langsung muncul di sini begitu mereka masuk.</p>
      </div>

      <div class="ruang-aksi">
        <button class="ruang-btn ruang-btn--utama" id="btnBuka" type="button" hidden>Buka Ruang</button>
        <button class="ruang-btn ruang-btn--utama" id="btnMulai" type="button" hidden>Mulai</button>
        <button class="ruang-btn" id="btnGantiPin" type="button" hidden>Ganti PIN</button>
        <button class="ruang-btn ruang-btn--bahaya" id="btnTutup" type="button" hidden>Tutup Ruang</button>
        <button class="ruang-btn ruang-btn--bahaya" id="btnAkhiri" type="button" hidden>Akhiri Ruang</button>
        <a class="ruang-btn" id="btnHasil" href="hasil_ulangan.php?ulanganid=<?php echo (int) $ulanganid; ?>" hidden>Lihat Hasil</a>
        <button class="ruang-btn ruang-btn--utama" id="btnBukaBaru" type="button" hidden>Buka Ruang Baru</button>
      </div>
    </section>
  </div>
</main>
<script src="assets/js/notifikasi.js"></script>
<script>
(function () {
  var ULANGANID = <?php echo json_encode($ulanganid); ?>;
  var state = { sesi: null, peserta: [], ulangan: null };
  var timerId = null;
  var sisaLokal = null;
  var sedangAksi = false;

  var elNama = document.getElementById("ruangNama");
  var elSub = document.getElementById("ruangSub");
  var elStatus = document.getElementById("ruangStatus");
  var elAreaKode = document.getElementById("areaKode");
  var elKode = document.getElementById("ruangKode");
  var elLink = document.getElementById("ruangLink");
  var elAreaBerjalan = document.getElementById("areaBerjalan");
  var elTimer = document.getElementById("ruangTimer");
  var elPesertaHead = document.getElementById("areaPesertaHead");
  var elDaftar = document.getElementById("ruangDaftar");
  var elJumlah = document.getElementById("ruangJumlah");
  var elKosong = document.getElementById("ruangKosong");
  var elAreaBuka = document.getElementById("areaBuka");
  var btnBuka = document.getElementById("btnBuka");
  var btnMulai = document.getElementById("btnMulai");
  var btnGantiPin = document.getElementById("btnGantiPin");
  var btnTutup = document.getElementById("btnTutup");
  var btnAkhiri = document.getElementById("btnAkhiri");
  var btnBukaBaru = document.getElementById("btnBukaBaru");

  function linkShare(kode) {
    return window.location.origin + "/ruang_siswa.php?ulanganid=" +
      encodeURIComponent(ULANGANID) + "&kode=" + encodeURIComponent(kode);
  }

  function fmtTimer(detik) {
    detik = Math.max(0, detik | 0);
    var m = Math.floor(detik / 60);
    var s = detik % 60;
    return (m < 10 ? "0" : "") + m + ":" + (s < 10 ? "0" : "") + s;
  }

  function setChip(li, teks, kelas) {
    var c = document.createElement("span");
    c.className = "chip" + (kelas ? " " + kelas : "");
    c.textContent = teks;
    li.appendChild(c);
  }

  function renderPeserta() {
    var daftar = state.peserta || [];
    elJumlah.textContent = daftar.length + " siswa";
    elDaftar.textContent = "";
    var adaSesi = !!state.sesi;
    var terbuka = adaSesi && state.sesi.status === "terbuka";
    var berjalan = adaSesi && (state.sesi.status === "berjalan" || state.sesi.status === "selesai" || state.sesi.status === "ditutup");
    var tampil = terbuka || berjalan;
    elPesertaHead.hidden = !tampil;
    elDaftar.hidden = !tampil;
    elKosong.hidden = !(tampil && daftar.length === 0);
    daftar.forEach(function (p) {
      var li = document.createElement("li");
      var kiri = document.createElement("div");
      var nama = document.createElement("span");
      nama.textContent = p.nama || ("Siswa #" + p.userid);
      kiri.appendChild(nama);
      if (p.kelas) {
        var kelas = document.createElement("span");
        kelas.className = "kelas";
        kelas.textContent = p.kelas;
        kiri.appendChild(kelas);
      }
      li.appendChild(kiri);
      if (berjalan) {
        if (p.pengerjaan === "selesai") setChip(li, "Selesai", "is-selesai");
        else if (p.pengerjaan === "berlangsung") setChip(li, "Mengerjakan", "is-mengerjakan");
        else setChip(li, "Belum masuk", "");
      }
      elDaftar.appendChild(li);
    });
  }

  function render() {
    var sesi = state.sesi;
    var status = sesi ? sesi.status : "belum";
    elNama.textContent = (state.ulangan && state.ulangan.nama_ujian) || "Ruang Ujian";
    elStatus.className = "ruang-status";
    if (status === "terbuka") {
      elStatus.textContent = "Menunggu Peserta";
      elSub.textContent = "Sebarkan PIN ke siswa, lalu tekan Mulai saat sudah siap.";
    } else if (status === "berjalan") {
      elStatus.textContent = "Sedang Berlangsung";
      elStatus.classList.add("is-berjalan");
      elSub.textContent = "Ujian berjalan serentak untuk semua peserta.";
    } else if (status === "selesai") {
      elStatus.textContent = "Semua Selesai";
      elStatus.classList.add("is-mati");
      elSub.textContent = "Semua peserta sudah menyelesaikan ujian.";
    } else if (status === "ditutup" || status === "diganti") {
      elStatus.textContent = "Ruangan Ditutup";
      elStatus.classList.add("is-mati");
      elSub.textContent = "PIN lama sudah tidak berlaku.";
    } else {
      elStatus.textContent = "Belum Dibuka";
      elSub.textContent = "Buka ruang untuk membuat PIN dan link masuk siswa.";
    }

    elAreaKode.hidden = status !== "terbuka";
    if (elAreaBuka) elAreaBuka.hidden = status === "terbuka" || status === "berjalan" || status === "selesai" || status === "ditutup" || status === "diganti";
    if (status === "terbuka") {
      elKode.textContent = sesi.kode || "\u2014";
      elLink.textContent = linkShare(sesi.kode || "");
    }

    elAreaBerjalan.hidden = status !== "berjalan";
    if (status === "berjalan") {
      if (sisaLokal === null && sesi.sisa_detik !== null && sesi.sisa_detik !== undefined) {
        sisaLokal = sesi.sisa_detik;
      }
      elTimer.textContent = fmtTimer(sisaLokal === null ? 0 : sisaLokal);
    } else {
      sisaLokal = null;
    }

    btnBuka.hidden = status !== "belum";
    btnBukaBaru.hidden = !(status === "selesai" || status === "ditutup" || status === "diganti");
    btnMulai.hidden = status !== "terbuka";
    btnGantiPin.hidden = status !== "terbuka";
    btnTutup.hidden = status !== "terbuka";
    btnAkhiri.hidden = status !== "berjalan";
    btnHasil.hidden = status !== "selesai";
    renderPeserta();
  }

  async function muat() {
    try {
      var res = await fetch("api/ruang.php?aksi=status&ulanganid=" + encodeURIComponent(ULANGANID));
      var hasil = await res.json();
      if (!hasil.ok) {
        elNama.textContent = "Gagal memuat";
        elSub.textContent = hasil.pesan || "Coba muat ulang halaman.";
        return;
      }
      var barusaja = state.sesi && state.sesi.status === "berjalan";
      state.sesi = hasil.sesi;
      state.peserta = hasil.peserta || [];
      state.ulangan = hasil.ulangan;
      if (barusaja && (!state.sesi || state.sesi.status !== "berjalan")) {
        Notifikasi.info("Ruangan berakhir \u2014 semua peserta sudah selesai.");
      }
      render();
    } catch (err) {
      // jaringan goyah: biarkan interval lanjut.
    }
  }

  async function aksi(nama, body) {
    if (sedangAksi) { Notifikasi.peringatan("Tunggu sebentar, aksi sebelumnya masih diproses."); return null; }
    sedangAksi = true;
    try {
      var res = await fetch("api/ruang.php?aksi=" + nama, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body || { ulanganid: ULANGANID })
      });
      var hasil = await res.json();
      // terapkan hasil aksi langsung supaya UI tidak menunggu polling berikutnya.
      if (hasil && hasil.ok) {
        if (hasil.sesi) { state.sesi = hasil.sesi; state.peserta = []; }
        if (hasil.kode && state.sesi) state.sesi.kode = hasil.kode;
        if (nama === "mulai" && state.sesi) { state.sesi.status = "berjalan"; sisaLokal = null; }
        if (nama === "tutup" && state.sesi) { state.sesi.status = "ditutup"; }
        render();
      }
      return hasil;
    } catch (err) {
      Notifikasi.gagal("Jaringan bermasalah. Coba lagi.");
      return null;
    } finally {
      sedangAksi = false;
    }
  }

  btnBuka.addEventListener("click", async function () {
    var h = await aksi("buka");
    if (h && h.ok) Notifikasi.sukses("Ruangan terbuka. Sebarkan PIN ke siswa.");
    else if (h) Notifikasi.gagal(h.pesan || "Gagal membuka ruang.");
  });

  btnMulai.addEventListener("click", async function () {
    var yakin = await Notifikasi.konfirmasi("Mulai sekarang? Semua siswa di lobby langsung masuk ujian dan timer berjalan serentak.", { judul: "Mulai Ujian?" });
    if (!yakin) return;
    var h = await aksi("mulai");
    if (h && h.ok) Notifikasi.sukses("Ujian dimulai untuk semua peserta.");
    else if (h) Notifikasi.gagal(h.pesan || "Gagal memulai.");
  });

  btnGantiPin.addEventListener("click", async function () {
    var yakin = await Notifikasi.konfirmasi("Ganti PIN? PIN lama langsung tidak berlaku. Siswa yang sudah masuk lobby tetap di tempat.", { judul: "Ganti PIN?" });
    if (!yakin) return;
    var h = await aksi("ganti_pin");
    if (h && h.ok) Notifikasi.sukses("PIN baru: " + h.kode);
    else if (h) Notifikasi.gagal(h.pesan || "Gagal mengganti PIN.");
  });

  btnTutup.addEventListener("click", async function () {
    var yakin = await Notifikasi.konfirmasi("Tutup ruang sebelum dimulai? Siswa di lobby akan keluar dan PIN tidak berlaku lagi.", { judul: "Tutup Ruang?" });
    if (!yakin) return;
    var h = await aksi("tutup");
    if (h && h.ok) Notifikasi.sukses("Ruangan ditutup.");
    else if (h) Notifikasi.gagal(h.pesan || "Gagal menutup ruang.");
  });

  btnAkhiri.addEventListener("click", async function () {
    var yakin = await Notifikasi.konfirmasi("Akhiri ruang sekarang? Jawaban tersimpan siswa yang sedang mengerjakan tetap dinilai dan masuk rekap hasil.", { judul: "Akhiri Ruang?" });
    if (!yakin) return;
    var h = await aksi("tutup");
    if (h && h.ok) Notifikasi.sukses("Ruangan diakhiri. " + (h.disubmit || 0) + " peserta dinilai otomatis.");
    else if (h) Notifikasi.gagal(h.pesan || "Gagal mengakhiri ruang.");
  });

  btnBukaBaru.addEventListener("click", async function () {
    var h = await aksi("buka");
    if (h && h.ok) Notifikasi.sukses("Sesi baru terbuka dengan PIN baru.");
    else if (h) Notifikasi.gagal(h.pesan || "Gagal membuka ruang.");
  });

  document.getElementById("btnSalinPin").addEventListener("click", async function () {
    if (!state.sesi) return;
    try {
      await navigator.clipboard.writeText(state.sesi.kode || "");
      Notifikasi.sukses("PIN disalin.");
    } catch (err) {
      Notifikasi.peringatan("Salin manual: " + (state.sesi.kode || ""));
    }
  });

  document.getElementById("btnSalinLink").addEventListener("click", async function () {
    if (!state.sesi) return;
    try {
      await navigator.clipboard.writeText(linkShare(state.sesi.kode || ""));
      Notifikasi.sukses("Link disalin.");
    } catch (err) {
      elLink.hidden = false;
      Notifikasi.peringatan("Salin manual dari kotak link.");
    }
  });

  setInterval(function () {
    if (state.sesi && state.sesi.status === "berjalan" && sisaLokal !== null && sisaLokal > 0) {
      sisaLokal -= 1;
      elTimer.textContent = fmtTimer(sisaLokal);
    }
  }, 1000);

  muat();
  timerId = setInterval(muat, 3000);
})();
</script>
</body>
</html>
