<?php
// daftar ulangan kalau halaman dibuka tanpa id.
// dipakai kelola_soal, jadwal_ulangan, hasil_ulangan.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require __DIR__ . '/koneksi.php';
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  header('Location: login-guru.php');
  exit;
}
$boleh = ['kelola_soal' => 'Kelola Soal', 'jadwal_ulangan' => 'Atur Jadwal', 'hasil_ulangan' => 'Hasil Ulangan'];
if (!isset($boleh[$tujuan ?? ''])) {
  header('Location: guru.php');
  exit;
}
$judul = $boleh[$tujuan];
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
<link rel="stylesheet" href="login.css">
<style>
.daftar{display:grid;gap:14px;margin-top:22px}
.item{border:2px solid #0e0e0e;border-radius:12px;background:#fffdf3;padding:16px 18px;display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.item b{font-size:1.05rem;display:block}
.item small{color:#4a463c}
.badge{display:inline-block;font-size:.75rem;font-weight:700;border:2px solid #0e0e0e;border-radius:8px;padding:2px 10px;margin-top:6px}
.badge.on{background:#ffd60a}
.badge.off{background:#eee}
.kosong{border:2px dashed #0e0e0e;border-radius:12px;padding:22px;text-align:center;color:#4a463c;margin-top:22px}
</style>
</head>
<body>

<div class="bg-dots" aria-hidden="true"></div>
<div class="bg-spot" aria-hidden="true"></div>
<div class="grain" aria-hidden="true"></div>

<main class="stage">

  <section class="panel" aria-label="<?php echo htmlspecialchars($judul); ?>">
    <div class="panel__head">
      <h2><?php echo htmlspecialchars($judul); ?></h2>
      <span class="panel__no"><a href="guru.php" style="color:inherit">Kembali</a></span>
    </div>

    <p style="margin:0;color:#4a463c">Pilih dulu ulangannya.</p>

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
            <a class="btn" href="<?php echo $tujuan; ?>.php?ulanganid=<?php echo (int) $u['ulanganid']; ?>">Pilih</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </section>

</main>

</body>
</html>
