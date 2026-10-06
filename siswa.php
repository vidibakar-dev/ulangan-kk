<?php
session_start();
require __DIR__ . '/koneksi.php';
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'siswa') {
  header('Location: login-siswa.php');
  exit;
}
$nama = $_SESSION['nama'] ?? 'Siswa';
$kelas = $_SESSION['kelas'] ?? '-';
$daftar = sb_rpc_semua('daftar_ulangan_aktif', []) ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<title>Ulangan Aktif &middot; Ujianku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="login.css">
<style>
.daftar{display:grid;gap:14px;margin-top:22px}
.item{border:2px solid #0e0e0e;border-radius:12px;background:#fffdf3;padding:16px 18px;display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.item b{font-size:1.05rem;display:block}
.item small{color:#4a463c}
.item .btn{min-block-size:44px}
.kosong{border:2px dashed #0e0e0e;border-radius:12px;padding:22px;text-align:center;color:#4a463c;margin-top:22px}
</style>
</head>
<body>

<div class="bg-dots" aria-hidden="true"></div>
<div class="bg-spot" aria-hidden="true"></div>
<div class="grain" aria-hidden="true"></div>

<main class="stage">

  <section class="panel" aria-label="Ulangan aktif">
    <div class="panel__head">
      <h2>Halo, <?php echo htmlspecialchars($nama); ?></h2>
      <span class="panel__no"><?php echo htmlspecialchars($kelas); ?></span>
    </div>

    <p style="margin:0;color:#4a463c">Pilih ulangan yang sedang aktif untuk dikerjakan.</p>

    <?php if (!$daftar): ?>
      <div class="kosong">Belum ada ulangan aktif. Tanya gurumu kalau seharusnya ada.</div>
    <?php else: ?>
      <div class="daftar">
        <?php foreach ($daftar as $u): ?>
          <div class="item">
            <div>
              <b><?php echo htmlspecialchars($u['nama_ujian']); ?></b>
              <small><?php echo htmlspecialchars($u['nama_mapel'] ?? ''); ?> &middot; <?php echo (int) $u['durasi']; ?> menit</small>
            </div>
            <a class="btn" href="ulangan.php?ulanganid=<?php echo (int) $u['ulanganid']; ?>">Kerjakan</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </section>

</main>

</body>
</html>
