<?php
// daftar ulangan kalau halaman dibuka tanpa id.
// dipakai kelola_soal, jadwal_ulangan, hasil_ulangan.
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
require __DIR__ . '/koneksi.php';
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  header('Location: login-guru.php');
  exit;
}
$boleh = ['kelola_soal' => 'Kelola Soal', 'jadwal_ulangan' => 'Atur Jadwal', 'hasil_ulangan' => 'Hasil Ulangan'];
// $tujuan bisa datang dari 2 jalur:
//   1. halaman lain yang meng-include file ini (kelola_soal/jadwal/hasil menyetel
//      $tujuan dulu) — jangan ditimpa;
//   2. URL langsung: ?tujuan=kelola_soal dst.
if (!isset($tujuan)) $tujuan = $_GET['tujuan'] ?? '';
if (!isset($boleh[$tujuan])) {
  header('Location: guru.php');
  exit;
}
$judul = $boleh[$tujuan];
$gtop_sorot = ['kelola_soal' => 'soal', 'jadwal_ulangan' => 'jadwal', 'hasil_ulangan' => 'hasil'][$tujuan];
$daftar = sb_ambil('ulangan', 'select=ulanganid,nama_ujian,status,mapel(nama_mapel)&order=tanggal_dimulai') ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<title><?php echo htmlspecialchars($judul); ?> &middot; Ujianku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="login.css?v=7">
<link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
<link rel="stylesheet" href="assets/css/topbar-guru.css?v=2">
<style>
.stage{padding-block:28px 90px;min-height:calc(100dvh - 60px);}
.daftar{display:grid;gap:14px;margin-top:22px}
.item{border:2px solid var(--line,#0e0e0e);border-radius:12px;background:var(--paper,#fffdf3);padding:16px 18px;display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.item b{font-size:1.05rem;display:block}
.item small{color:var(--ink-2,#4a463c)}
.badge{display:inline-block;font-size:.75rem;font-weight:700;border:2px solid var(--line,#0e0e0e);border-radius:8px;padding:2px 10px;margin-top:6px}
.badge.on{background:var(--y,#ffd60a);color:var(--on-y,#161616)}
.badge.off{background:var(--paper-2,#eee);color:var(--ink-2,#4a463c)}
.kosong{border:2px dashed var(--line,#0e0e0e);border-radius:12px;padding:22px;text-align:center;color:var(--ink-2,#4a463c);margin-top:22px}
.btn{
  display:inline-flex;align-items:center;justify-content:center;gap:9px;
  min-block-size:44px;padding:0 20px;
  border:2px solid #141414;border-radius:12px;
  font-family:var(--display);font-weight:700;font-size:.95rem;letter-spacing:-.01em;
  background:var(--solid-bg,#0E0E0E);color:var(--on-solid,#FFD60A);
  text-decoration:none;cursor:pointer;touch-action:manipulation;white-space:nowrap;
  transition:translate .18s cubic-bezier(.2,.8,.2,1), box-shadow .18s ease;
}
.btn:hover{translate:-2px -2px;box-shadow:6px 6px 0 #0E0E0E}
.btn:active{translate:0 0;box-shadow:none}
.btn:focus-visible{outline:3px solid #0E0E0E;outline-offset:3px}
.item__aksi{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.btn--duplikat{
  min-block-size:40px;padding:0 16px;font-size:.85rem;
  background:#FFF8E7;color:#0E0E0E;box-shadow:3px 3px 0 #0E0E0E;
}
.btn:disabled{opacity:.7;cursor:default;translate:0 0;box-shadow:3px 3px 0 #0E0E0E}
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

<?php include __DIR__ . '/topbar-guru.php'; ?>

<div class="bg-dots" aria-hidden="true"></div>
<div class="bg-spot" aria-hidden="true"></div>
<div class="grain" aria-hidden="true"></div>

<main class="stage">

  <section class="panel" aria-label="<?php echo htmlspecialchars($judul); ?>">
    <div class="panel__head">
      <h2><?php echo htmlspecialchars($judul); ?></h2>
      <span class="panel__no"><a href="guru.php" style="color:inherit">Kembali</a></span>
    </div>

    <p style="margin:0;color:var(--ink-2,#52525B)">Pilih dulu ulangannya.</p>

    <?php if (!$daftar): ?>
      <div class="kosong">Belum ada ulangan. <a href="buat_ulangan.php">Buat dulu di sini</a>.</div>
    <?php else: ?>
      <div class="daftar">
        <?php foreach ($daftar as $u): ?>
          <div class="item">
            <div>
              <b><?php echo htmlspecialchars($u['nama_ujian']); ?></b>
              <small><?php echo htmlspecialchars($u['mapel']['nama_mapel'] ?? ''); ?></small><br>
              <span class="badge <?php echo ($u['status'] ?? '') === 'aktif' ? 'on' : 'off'; ?>"><?php echo htmlspecialchars($u['status'] ?? '-'); ?></span>
            </div>
            <div class="item__aksi">
              <button type="button" class="btn btn--duplikat" data-duplikat data-ulanganid="<?php echo (int) $u['ulanganid']; ?>">Duplikat</button>
              <a class="btn" href="<?php echo $tujuan; ?>.php?ulanganid=<?php echo (int) $u['ulanganid']; ?>">Pilih</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </section>

</main>

<script src="assets/js/notifikasi.js"></script>
<script>window.SESI_URL_LOGIN = "login-guru.php";</script>
<script src="assets/js/sesi.js"></script>
<script>
(function () {
  async function duplikat(btn) {
    const ulanganid = Number(btn.getAttribute("data-ulanganid"));
    const yakin = window.Notifikasi && Notifikasi.konfirmasi
      ? await Notifikasi.konfirmasi("Salin ulangan beserta semua soalnya?")
      : confirm("Salin ulangan beserta semua soalnya?");
    if (!yakin) return;
    btn.disabled = true;
    try {
      const res = await fetch("api/ulangan.php?aksi=duplikat", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ ulanganid: ulanganid })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.pesan || "Gagal mengduplikat ulangan.");
      Notifikasi.sukses("Salinan dibuat (" + data.jumlah_soal + " soal)");
      setTimeout(function () { window.location.reload(); }, 1100);
    } catch (err) {
      Notifikasi.gagal(err.message || "Gagal mengduplikat ulangan.");
      btn.disabled = false;
    }
  }

  document.querySelectorAll("[data-duplikat]").forEach(function (btn) {
    btn.addEventListener("click", function () { duplikat(btn); });
  });
})();
</script>

</body>
</html>
