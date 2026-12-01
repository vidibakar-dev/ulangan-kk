<?php
// ruang_siswa.php: layar tunggu siswa sebelum ujian ruang dimulai guru.
// Dibuka dari form "Masuk dengan Kode" (sudah dicek api/kode.php) atau link share.
// Polling api/ruang.php status_siswa; saat guru klik Mulai -> masuk ujian.
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
$ulanganid = (int) ($_GET['ulanganid'] ?? 0);
$kode = trim((string) ($_GET['kode'] ?? ''));
if (!$ulanganid || $kode === '' || !preg_match('/^\d{4,8}$/', $kode)) {
  header('Location: siswa.php');
  exit;
}
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'siswa') {
  // Siswa membuka link share tapi belum login: bawa tujuan ruangnya melewati
  // halaman login. Dulu redirect-nya polos, jadi PIN + ulanganid hilang dan
  // siswa mendarat di daftar ulangan tanpa tahu harus ke mana.
  $kembali = 'ruang_siswa.php?ulanganid=' . $ulanganid . '&kode=' . $kode;
  header('Location: login-siswa.php?next=' . rawurlencode($kembali));
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<title>Ruang Ujian &middot; Ujianku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="login.css?v=7">
<link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
<style>
.tunggu-wadah{min-height:100dvh;display:grid;place-items:center;padding:24px;box-sizing:border-box;background:radial-gradient(circle at 18% 14%, #FFF1A8 0, transparent 34%),radial-gradient(circle at 84% 82%, #FFF1A8 0, transparent 30%),#FFD60A}
.tunggu-kartu{width:min(460px,100%);background:var(--paper,#fff);color:var(--ink,#0E0E0E);border:2px solid var(--line,#141414);border-radius:24px;box-shadow:8px 8px 0 #141414;padding:34px 28px;text-align:center}
.tunggu-pin{display:inline-block;font:800 34px/1 'Bricolage Grotesque',system-ui,sans-serif;letter-spacing:.12em;background:#FFD60A;border:2px solid #141414;border-radius:14px;box-shadow:4px 4px 0 #141414;padding:10px 18px;margin:14px 0 4px}
.tunggu-judul{font:800 22px/1.25 'Bricolage Grotesque',system-ui,sans-serif;margin:10px 0 6px;color:#0E0E0E}
.tunggu-teks{font:500 15px/1.55 Inter,system-ui,sans-serif;color:var(--ink-2,#4A463C);margin:0 0 6px;word-break:break-word}
.tunggu-titik{display:inline-flex;gap:8px;margin-top:16px}
.tunggu-titik span{width:12px;height:12px;border-radius:50%;border:2px solid #141414;background:#FFD60A;animation:titik 1.2s ease-in-out infinite}
.tunggu-titik span:nth-child(2){animation-delay:.18s}
.tunggu-titik span:nth-child(3){animation-delay:.36s}
@keyframes titik{0%,100%{transform:translateY(0);opacity:.55}50%{transform:translateY(-7px);opacity:1}}
.tunggu-kembali{display:inline-block;margin-top:20px;font:700 14px/1 Inter,system-ui,sans-serif;color:#0E0E0E;background:#fff;border:2px solid #141414;border-radius:12px;box-shadow:4px 4px 0 #141414;padding:12px 20px;cursor:pointer;text-decoration:none}
.tunggu-kembali:hover{transform:translate(2px,2px);box-shadow:2px 2px 0 #141414}
.tunggu-keluar{display:block;width:max-content;margin:16px auto 0;font:700 13px/1 Inter,system-ui,sans-serif;color:#8A4A4E;text-decoration:underline;text-underline-offset:3px}
.tunggu-keluar:hover{color:#B42318}
.tunggu-label{font:700 12px/1 Inter,system-ui,sans-serif;letter-spacing:.14em;text-transform:uppercase;color:var(--ink-2,#8a8272);margin:0}
@media (prefers-reduced-motion: reduce){.tunggu-titik span{animation:none}}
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
<main class="tunggu-wadah">
  <section class="tunggu-kartu" aria-live="polite">
    <p class="tunggu-label" id="tungguLabel">Ruang Ujian</p>
    <h1 class="tunggu-judul" id="tungguJudul">Memeriksa ruang&hellip;</h1>
    <p class="tunggu-teks" id="tungguTeks">Mohon tunggu, halaman ini memeriksa ruang secara otomatis.</p>
    <div class="tunggu-pin" id="tungguPin"><?php echo htmlspecialchars($kode); ?></div>
    <div class="tunggu-titik" id="tungguTitik" aria-hidden="true"><span></span><span></span><span></span></div>
    <br>
    <a class="tunggu-kembali" id="tungguKembali" href="siswa.php" hidden>Kembali ke daftar ulangan</a>
    <a class="tunggu-keluar" href="logout.php">Keluar akun</a>
  </section>
</main>
<script src="assets/js/notifikasi.js"></script>
<script>
(function () {
  var ULANGANID = <?php echo json_encode($ulanganid); ?>;
  var KODE = <?php echo json_encode($kode); ?>;
  var elJudul = document.getElementById("tungguJudul");
  var elTeks = document.getElementById("tungguTeks");
  var elLabel = document.getElementById("tungguLabel");
  var elTitik = document.getElementById("tungguTitik");
  var elKembali = document.getElementById("tungguKembali");
  var timer = null;
  var masuk = false;

  function keUjian() {
    if (masuk) return;
    masuk = true;
    if (timer) clearInterval(timer);
    elLabel.textContent = "Ruangan Dimulai";
    elJudul.textContent = "Masuk ujian\u2026";
    elTeks.textContent = "Guru sudah menekan Mulai. Kamu akan masuk sebentar lagi.";
    elTitik.hidden = true;
    window.location.href =
      "ulangan.php?ulanganid=" + encodeURIComponent(ULANGANID) +
      "&kode=" + encodeURIComponent(KODE);
  }

  function berhenti(pesan, judul) {
    if (timer) clearInterval(timer);
    timer = null;
    elLabel.textContent = "Ruangan Tidak Aktif";
    elJudul.textContent = judul || "Ruangan ditutup";
    elTeks.textContent = pesan || "Tanya PIN baru atau jadwal terbaru ke gurumu.";
    elTitik.hidden = true;
    elKembali.hidden = false;
  }

  function siapkanTunggu() {
    elLabel.textContent = "Menunggu Guru";
    elJudul.textContent = "Ruangan sudah terbuka";
    elTeks.textContent = "Tunggu gurumu menekan Mulai. Halaman ini terus memeriksa otomatis \u2014 tidak perlu refresh.";
  }

  async function poll() {
    try {
      var res = await fetch("api/ruang.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ aksi: "status_siswa", kode: KODE })
      });
      var hasil = await res.json();
      if (hasil.status === "berjalan") { keUjian(); return; }
      if (hasil.status === "terbuka") { siapkanTunggu(); return; }
      berhenti(hasil.pesan, hasil.status === "tidak_dikenal" ? "PIN tidak berlaku" : "Ruangan ditutup");
    } catch (err) {
      // jaringan goyah: biarkan timer lanjut mencoba.
    }
  }

  async function mulai() {
    try {
      var res = await fetch("api/kode.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ aksi: "cek", kode: KODE })
      });
      var hasil = await res.json();
      if (!hasil.ok) { berhenti(hasil.pesan, "Tidak bisa masuk"); return; }
      if (hasil.sudah_selesai) {
        berhenti("Nilai kamu sudah tersimpan. Ulangan ini tidak bisa dikerjakan lagi.", "Sudah selesai");
        return;
      }
      if (hasil.nama_ujian) {
        document.title = hasil.nama_ujian + " \u00b7 Ujianku";
      }
      if (hasil.ruang_status === "berjalan") { keUjian(); return; }
      siapkanTunggu();
      timer = setInterval(poll, 3000);
    } catch (err) {
      berhenti("Gagal memeriksa ruang. Coba lagi dari halaman siswa.", "Gagal memeriksa");
    }
  }

  mulai();
})();
</script>
</body>
</html>
