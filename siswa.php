<?php
require_once __DIR__ . '/sesi.php';
require __DIR__ . '/koneksi.php';
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'siswa') {
  header('Location: login-siswa.php');
  exit;
}
$nama = $_SESSION['nama'] ?? 'Siswa';
$kelas = $_SESSION['kelas'] ?? '-';
// session tidak ditulis lagi setelah titik ini: tutup agar request lain
// (css/js/api) tidak antre nunggu kunci session file.
session_write_close();
$daftar = sb_rpc_semua('daftar_ulangan_aktif', []);
// hanya pengerjaan 'selesai' yang dihitung — baris 'berlangsung' (sedang ujian) tidak menandai selesai.
$sudah = sb_ambil('pengerjaan', 'userid=eq.' . (int) $_SESSION['userid'] . '&status=eq.selesai&select=ulanganid,nilai');
// bedakan "gagal memuat" dari "memang kosong": null = request error.
$gagal_muat = ($daftar === null || $sudah === null);
if ($daftar === null) $daftar = [];
if ($sudah === null) $sudah = [];
$nilai_sudah = [];
foreach ($sudah as $p) {
  $nilai_sudah[(int) $p['ulanganid']] = (int) $p['nilai'];
}
// pengumuman dari guru: hanya yang untuk semua kelas / kelas siswa ini.
// gagal memuat tidak masalah — panel pengumuman saja yang disembunyikan.
$pengumuman = sb_ambil('pengumuman', 'select=pengumumanid,judul,isi,kelas_target,dibuat&order=dibuat.desc&limit=10');
if (is_array($pengumuman)) {
  $pengumuman = array_values(array_filter($pengumuman, function ($p) use ($kelas) {
    $target = trim((string) ($p['kelas_target'] ?? ''));
    return $target === '' || strcasecmp($target, $kelas) === 0;
  }));
} else {
  $pengumuman = [];
}
// data grafik progres: nilai tiap ulangan selesai, urut waktu.
$progres = sb_ambil('pengerjaan', 'userid=eq.' . (int) $_SESSION['userid'] .
  '&status=eq.selesai&select=ulanganid,nilai,waktu_selesai&order=waktu_selesai.asc&limit=12');
if (!is_array($progres)) $progres = [];
if ($progres) {
  $ids_pro = [];
  foreach ($progres as $pr) { $ids_pro[] = (int) $pr['ulanganid']; }
  $judul_pro = [];
  $baris_judul = sb_ambil('ulangan', 'ulanganid=in.(' . implode(',', array_unique($ids_pro)) . ')&select=ulanganid,judul');
  if (is_array($baris_judul)) {
    foreach ($baris_judul as $bj) { $judul_pro[(int) $bj['ulanganid']] = (string) $bj['judul']; }
  }
  foreach ($progres as &$pr) {
    $pr['judul'] = $judul_pro[(int) $pr['ulanganid']] ?? ('Ulangan #' . $pr['ulanganid']);
  }
  unset($pr);
}
// penanda mode game per ulangan (kolom game_aktif, muncul setelah migrasi).
// sekaligus kode_ruang: bila terisi, ulangan hanya bisa dibuka lewat kode (tidak muncul di daftar sampai selesai).
$flags_game = [];
$kode_ruang_set = [];
if ($daftar) {
  $ids_flag = [];
  foreach ($daftar as $u) { $ids_flag[] = (int) $u['ulanganid']; }
  $id_flag_sql = 'ulanganid=in.(' . implode(',', $ids_flag) . ')';
  $baris_game = sb_ambil('ulangan', $id_flag_sql . '&select=ulanganid,game_aktif,kode_ruang');
  if (!is_array($baris_game)) {
    // migrasi kolom kode_ruang belum jalan: ulangi tanpa kolom itu.
    $baris_game = sb_ambil('ulangan', $id_flag_sql . '&select=ulanganid,game_aktif');
  }
  if (is_array($baris_game)) {
    foreach ($baris_game as $b) {
      $flags_game[(int) $b['ulanganid']] = !empty($b['game_aktif']);
      $kode_ruang_set[(int) $b['ulanganid']] = !empty($b['kode_ruang']);
    }
  }
}
$tersedia = [];
$selesai = [];
foreach ($daftar as $u) {
  $id_u = (int) $u['ulanganid'];
  if (isset($nilai_sudah[$id_u])) {
    $selesai[] = $u;
  } elseif (!empty($kode_ruang_set[$id_u])) {
    // berkode & belum selesai: hanya bisa masuk lewat kolom kode ruang.
    continue;
  } else {
    $tersedia[] = $u;
  }
}
// satu daftar: yang belum dikerjakan dulu, baru yang sudah.
$urut = [];
foreach ($tersedia as $u) { $urut[] = ['u' => $u, 'sudah' => false]; }
foreach ($selesai as $u) { $urut[] = ['u' => $u, 'sudah' => true]; }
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
<link rel="stylesheet" href="login.css?v=7">
<style>
.lewati{
  position:absolute;inset-block-start:-64px;inset-inline-start:16px;z-index:40;
  background:var(--solid-bg,#161616);color:var(--on-solid,var(--yellow));font-family:var(--display);font-weight:700;font-size:.9rem;
  padding:11px 17px;border:var(--bd);border-radius:10px;text-decoration:none;
}
.lewati:focus-visible{inset-block-start:12px;outline:3px solid var(--ink-line,var(--ink));outline-offset:3px}

.stage--lebar{max-inline-size:min(100%,760px);align-content:start;padding-block-start:clamp(72px,9vw,104px)}
.panel--datar{transform:none;width:100%;margin-block-start:0}
.panel--datar:hover,.panel--datar:focus-within{transform:none;box-shadow:var(--shadow)}

.kepala{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-block-end:28px}
.kepala__aksi{display:flex;align-items:center;gap:10px;flex:none;flex-wrap:wrap;justify-content:flex-end}
.btn--profil{min-block-size:38px;padding:0 16px;font-size:.82rem;box-shadow:3px 3px 0 var(--ink-shade,var(--ink))}
.kepala__nama{font-family:var(--display);font-weight:800;font-size:clamp(1.75rem,4.5vw,2.3rem);line-height:1.02;letter-spacing:-.03em;margin:0;text-wrap:balance}
.kepala__sub{margin:9px 0 0;color:var(--ink-soft);font-size:.95rem;line-height:1.5;max-width:46ch;text-wrap:pretty}
.chip-kelas{
  flex:none;font-family:var(--display);font-weight:700;font-size:.72rem;letter-spacing:.1em;text-transform:uppercase;
  background:var(--yellow);border:var(--bd);border-radius:999px;padding:8px 15px;white-space:nowrap;
  box-shadow:3px 3px 0 var(--ink-shade,var(--ink));
}

.bagian__kepala{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-block-end:14px}
.bagian__judul{font-family:var(--display);font-weight:800;font-size:1.15rem;letter-spacing:-.02em;margin:0}
.bagian__jumlah{
  font-family:var(--display);font-weight:700;font-size:.8rem;line-height:1;
  background:var(--yellow);border:var(--bd);border-radius:999px;padding:7px 13px;
  box-shadow:3px 3px 0 var(--ink-shade,var(--ink));font-variant-numeric:tabular-nums;
}

.daftar{list-style:none;margin:0;padding:0;display:grid;gap:13px}
.kartu{
  display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;
  border:var(--bd);border-radius:14px;padding:17px 19px;background:var(--cream);
}
.kartu--aktif{background:var(--paper);box-shadow:5px 5px 0 var(--ink-shade,var(--ink))}
.kartu__teks{flex:1 1 230px;min-inline-size:0}
.kartu__nama{
  font-family:var(--display);font-weight:700;font-size:1.05rem;line-height:1.3;letter-spacing:-.015em;
  margin:0;text-wrap:balance;overflow-wrap:anywhere;
}
.kartu__meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:8px 0 0;font-size:.87rem}
.kartu__mapel{font-weight:600;color:var(--ink)}
.kartu__durasi{display:inline-flex;align-items:center;gap:5px;color:var(--ink-soft)}
.kartu__durasi svg{flex:none}

.chip-status{
  display:inline-flex;align-items:center;
  font-family:var(--display);font-weight:700;font-size:.66rem;letter-spacing:.06em;text-transform:uppercase;
  border:2px solid var(--ink-line,var(--ink));border-radius:999px;padding:4px 10px;white-space:nowrap;
}
.chip-status--siap{background:var(--yellow);color:var(--ink)}
.chip-status--selesai{background:var(--green-bg);border-color:var(--green);color:#0F5A32}
.chip-game{
  display:inline-flex;align-items:center;
  font-family:var(--display);font-weight:700;font-size:.62rem;letter-spacing:.08em;text-transform:uppercase;
  border:2px solid var(--ink-line,var(--ink));border-radius:999px;padding:3px 9px;white-space:nowrap;
  background:var(--paper);color:var(--ink);box-shadow:2px 2px 0 var(--ink-shade,var(--ink));
}

.btn{
  display:inline-flex;align-items:center;justify-content:center;gap:9px;
  min-block-size:44px;padding:0 20px;
  border:var(--bd);border-radius:12px;
  font-family:var(--display);font-weight:700;font-size:.95rem;letter-spacing:-.01em;
  background:var(--solid-bg,#161616);color:var(--on-solid,var(--yellow));
  text-decoration:none;cursor:pointer;touch-action:manipulation;white-space:nowrap;
  transition:translate .18s cubic-bezier(.2,.8,.2,1), box-shadow .18s ease;
}
.btn:hover{translate:-2px -2px;box-shadow:6px 6px 0 var(--ink-shade,var(--ink))}
.btn:active{translate:0 0;box-shadow:none}
.btn:focus-visible{outline:3px solid var(--ink-line,var(--ink));outline-offset:3px}

.skor{display:flex;align-items:baseline;gap:9px;justify-content:flex-end;margin:0;white-space:nowrap}
.skor__label{font-size:.68rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--ink-soft)}
.skor__angka{
  font-family:var(--display);font-weight:800;font-size:clamp(1.7rem,3.2vw,2.1rem);
  line-height:1;letter-spacing:-.03em;font-variant-numeric:tabular-nums;
}

.kartu__aksi{display:flex;align-items:center;justify-content:flex-end;gap:12px;flex-wrap:wrap;flex:1 1 auto;min-inline-size:0}
.kartu__latihan{display:flex;flex-direction:column;align-items:flex-end;gap:7px;min-inline-size:0}
.btn--latihan{
  min-block-size:40px;padding:0 16px;font-size:.85rem;
  background:var(--paper);color:var(--ink);box-shadow:3px 3px 0 var(--ink-shade,var(--ink));
}
.kartu__hint{
  font-size:.75rem;font-weight:600;line-height:1.35;color:var(--ink-soft);
  text-align:right;max-width:30ch;
}

.catatan{
  margin:0 0 14px;padding:15px 17px;border:2px dashed rgba(14,14,14,.35);border-radius:12px;
  color:var(--ink-soft);font-size:.92rem;line-height:1.5;text-align:center;
}
.kosong{border:2px dashed var(--line,#0e0e0e);border-radius:12px;padding:22px;text-align:center;color:var(--ink-2,#4a463c)}

.papan{display:flex;flex-direction:column;gap:8px}
.papan__kosong{margin:0;border:2px dashed rgba(14,14,14,.35);border-radius:12px;padding:18px;text-align:center;color:var(--ink-soft)}
.papan__baris{
  display:flex;align-items:center;gap:12px;
  border:var(--bd);border-radius:12px;padding:11px 14px;background:var(--paper,#fff);
}
.papan__baris--saya{background:var(--y-soft,#FFF8D6)}
.papan__medali{
  flex-shrink:0;width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;
  border:2px solid var(--line,#0e0e0e);border-radius:8px;font-family:var(--display);font-weight:800;font-size:.92rem;
}
.papan__medali--1{background:#FFD60A}
.papan__medali--2{background:#E8E8E8}
.papan__medali--3{background:#F5C48A}
.papan__medali--n{background:#F4F1EA;color:var(--ink-soft)}
.papan__nama{flex:1;min-width:0;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.papan__kelas{flex-shrink:0;color:var(--ink-soft);font-size:.85rem}
.papan__skor{flex-shrink:0;font-family:var(--display);font-weight:800;font-variant-numeric:tabular-nums}
.papan__meta{flex-shrink:0;color:var(--ink-soft);font-size:.8rem;min-width:8ch;text-align:right}

.galat{border:var(--bd);border-color:var(--red);background:var(--red-bg);color:#8F1D1D;border-radius:12px;padding:22px;text-align:center}
.galat p{margin:0 0 15px;font-size:.95rem;line-height:1.55}
.galat p strong{display:block;font-family:var(--display);font-size:1.05rem;margin-block-end:4px}

.kartu-kode{
  display:flex;align-items:center;gap:16px 22px;flex-wrap:wrap;
  border:var(--bd);border-radius:14px;padding:17px 19px;margin-block-end:22px;
  background:var(--yellow-soft);
}
.kartu-kode__teks{flex:1 1 220px;min-inline-size:0}
.kartu-kode__hint{margin:6px 0 0;font-size:.85rem;line-height:1.45;color:var(--ink-soft)}
.form-kode{display:flex;gap:10px;flex:0 1 auto;min-inline-size:0}
.input-kode{
  inline-size:min(200px,48vw);min-block-size:44px;
  border:var(--bd);border-radius:12px;background:var(--paper);
  padding:0 15px;color:var(--ink);
  font-family:var(--display);font-weight:800;font-size:1.15rem;letter-spacing:.14em;
}
.input-kode::placeholder{font-family:var(--ui);font-weight:600;font-size:.85rem;letter-spacing:0;color:var(--ink-soft)}
.input-kode:focus{outline:3px solid var(--ink-line,var(--ink));outline-offset:2px}
.btn--kode{min-block-size:44px;padding:0 22px}
.pesan-kode{
  flex:1 1 100%;margin:0;font-size:.88rem;font-weight:600;line-height:1.45;
  border:2px dashed rgba(14,14,14,.4);border-radius:10px;padding:10px 13px;color:var(--ink);
}
.pesan-kode[hidden]{display:none}

@media (max-width:600px){
  .kepala{flex-direction:column-reverse;gap:14px}
  .chip-kelas{align-self:flex-start}
  .kepala__aksi{align-self:flex-start;justify-content:flex-start}
  .kartu{flex-direction:column;align-items:stretch}
  .kartu__teks{flex:0 0 auto}
  .btn{inline-size:100%}
  .skor{justify-content:space-between;width:100%}
  .kartu__aksi{align-items:stretch;justify-content:space-between}
  .kartu__latihan{align-items:stretch;width:100%}
  .kartu__hint{text-align:center;max-width:none}
  /* form kode ruang: dulu input + tombol dipaksa satu baris padahal
     tombol sudah 100%, jadi tombol keluar layar di HP kecil. */
  .form-kode{flex-wrap:wrap;width:100%}
  .form-kode .input-kode{inline-size:100%}
  /* papan peringkat: nama panjang + jumlah ujian dipaksa satu baris,
     jumlahnya keluar kotak di layar 320px. Biarkan menyusut & membungkus. */
  .papan__baris{flex-wrap:wrap}
  .papan__meta{flex-shrink:1;min-width:0;white-space:normal}
}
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

<div class="bg-dots" aria-hidden="true"></div>
<div class="bg-spot" aria-hidden="true"></div>
<div class="grain" aria-hidden="true"></div>

<a class="lewati" href="#konten">Lewati ke konten</a>

<main class="stage stage--lebar" id="konten">

  <section class="panel panel--datar" aria-label="Daftar ulangan aktif">

    <header class="kepala">
      <div>
        <h1 class="kepala__nama">Halo, <?php echo htmlspecialchars($nama); ?></h1>
        <p class="kepala__sub">Pilih ulangan yang sedang aktif untuk dikerjakan.</p>
      </div>
      <div class="kepala__aksi">
        <span class="chip-kelas"><?php echo htmlspecialchars($kelas); ?></span>
        <a class="btn btn--profil" href="profil.php">Profilku</a>
        <a class="btn btn--keluar" href="logout.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Keluar
        </a>
      </div>
    </header>

    <section class="kartu-kode" aria-label="Masuk dengan kode ruang">
      <div class="kartu-kode__teks">
        <h2 class="bagian__judul">Masuk dengan Kode Ruang</h2>
        <p class="kartu-kode__hint">Ujian tertentu hanya dibuka dengan kode dari guru.</p>
      </div>
      <form class="form-kode" id="formKodeRuang" autocomplete="off">
        <input class="input-kode" id="inputKodeRuang" type="text" inputmode="numeric" maxlength="8" placeholder="6 digit kode" aria-label="Kode ruang">
        <button class="btn btn--kode" type="submit" id="tombolKodeRuang">Masuk</button>
      </form>
      <p class="pesan-kode" id="pesanKodeRuang" role="alert" hidden></p>
    </section>

    <?php if ($pengumuman): ?>
    <section class="bagian" aria-label="Pengumuman guru">
      <div class="bagian__kepala">
        <h2 class="bagian__judul">📢 Pengumuman</h2>
        <span class="bagian__jumlah"><?php echo count($pengumuman); ?></span>
      </div>
      <div class="pgm-daftar">
        <?php foreach ($pengumuman as $pgm): ?>
        <article class="pgm-item">
          <div class="pgm-kepala">
            <strong class="pgm-judul"><?php echo htmlspecialchars($pgm['judul']); ?></strong>
            <?php if (!empty($pgm['kelas_target'])): ?>
              <span class="chip-kelas"><?php echo htmlspecialchars($pgm['kelas_target']); ?></span>
            <?php endif; ?>
          </div>
          <p class="pgm-isi"><?php echo nl2br(htmlspecialchars($pgm['isi'])); ?></p>
          <p class="pgm-meta"><?php
            echo htmlspecialchars(date('d M Y', strtotime($pgm['dibuat'])));
          ?></p>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (count($progres) >= 2):
      // ---- hitung titik grafik (SVG 640x220) ----
      $W = 640; $H = 220; $padX = 34; $padAtas = 18; $padBawah = 46;
      $n = count($progres);
      $stepX = $n > 1 ? ($W - 2 * $padX) / ($n - 1) : 0;
      $titik = [];
      foreach ($progres as $i => $pr) {
        $x = $padX + $stepX * $i;
        $y = $padAtas + (100 - max(0, min(100, (int) $pr['nilai']))) / 100 * ($H - $padAtas - $padBawah);
        $titik[] = ['x' => round($x, 1), 'y' => round($y, 1), 'nilai' => (int) $pr['nilai'], 'judul' => $pr['judul']];
      }
      $garis = implode(' ', array_map(fn($t) => $t['x'] . ',' . $t['y'], $titik));
      $rata = round(array_sum(array_column($titik, 'nilai')) / $n);
    ?>
    <section class="bagian" aria-label="Grafik progres nilai">
      <div class="bagian__kepala">
        <h2 class="bagian__judul">📈 Progres Nilaimu</h2>
        <span class="bagian__jumlah">Rata-rata <?php echo $rata; ?></span>
      </div>
      <div class="grafik-wrap">
        <svg class="grafik-progres" viewBox="0 0 640 220" role="img"
          aria-label="Grafik garis nilai <?php echo $n; ?> ulangan terakhir">
          <line class="gp-garis" x1="<?php echo $padX; ?>" y1="<?php echo $padAtas; ?>" x2="<?php echo $W - $padX; ?>" y2="<?php echo $padAtas; ?>"/>
          <line class="gp-garis" x1="<?php echo $padX; ?>" y1="<?php echo $padAtas + ($H - $padAtas - $padBawah) / 2; ?>" x2="<?php echo $W - $padX; ?>" y2="<?php echo $padAtas + ($H - $padAtas - $padBawah) / 2; ?>"/>
          <line class="gp-garis" x1="<?php echo $padX; ?>" y1="<?php echo $H - $padBawah; ?>" x2="<?php echo $W - $padX; ?>" y2="<?php echo $H - $padBawah; ?>"/>
          <text class="gp-label" x="<?php echo $padX - 8; ?>" y="<?php echo $padAtas + 4; ?>">100</text>
          <text class="gp-label" x="<?php echo $padX - 8; ?>" y="<?php echo $padAtas + ($H - $padAtas - $padBawah) / 2 + 4; ?>">50</text>
          <text class="gp-label" x="<?php echo $padX - 8; ?>" y="<?php echo $H - $padBawah + 4; ?>">0</text>
          <polygon class="gp-area" points="<?php echo htmlspecialchars($padX . ',' . ($H - $padBawah)); ?> <?php echo htmlspecialchars($garis); ?> <?php echo htmlspecialchars($titik[$n-1]['x'] . ',' . ($H - $padBawah)); ?>"/>
          <polyline class="gp-garisnilai" points="<?php echo htmlspecialchars($garis); ?>"/>
          <?php foreach ($titik as $i => $t): ?>
          <g class="gp-titik">
            <circle cx="<?php echo $t['x']; ?>" cy="<?php echo $t['y']; ?>" r="6">
              <title><?php echo htmlspecialchars($t['judul'] . ' — nilai ' . $t['nilai']); ?></title>
            </circle>
            <text class="gp-nilai" x="<?php echo $t['x']; ?>" y="<?php echo $t['y'] - 12; ?>"><?php echo $t['nilai']; ?></text>
            <text class="gp-nama" x="<?php echo $t['x']; ?>" y="<?php echo $H - $padBawah + 20; ?>"><?php
              $nm = mb_strlen($t['judul']) > 14 ? mb_substr($t['judul'], 0, 13) . '…' : $t['judul'];
              echo htmlspecialchars($nm);
            ?></text>
          </g>
          <?php endforeach; ?>
        </svg>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($gagal_muat): ?>
      <div class="galat" role="alert">
        <p><strong>Gagal memuat data ulangan.</strong>Periksa koneksi internet, lalu coba lagi.</p>
        <a class="btn" href="siswa.php">Muat Ulang</a>
      </div>
    <?php elseif (!$daftar): ?>
      <div class="kosong">Belum ada ulangan aktif. Tanya gurumu kalau seharusnya ada.</div>
    <?php elseif (!$urut): ?>
      <div class="kosong">Belum ada ulangan yang bisa langsung dikerjakan — yang lain butuh kode ruang. Punya kode dari guru? Pakai kolom di atas.</div>
    <?php else: ?>

      <section class="bagian">
        <div class="bagian__kepala">
          <h2 class="bagian__judul">Daftar Ulangan</h2>
          <span class="bagian__jumlah"><?php echo count($urut); ?></span>
        </div>

        <?php if (!$tersedia): ?>
          <p class="catatan">Semua ulangan aktif sudah kamu kerjakan. Nilainya ada di tiap kartu.</p>
        <?php endif; ?>

        <ul class="daftar">
          <?php foreach ($urut as $baris): $u = $baris['u']; $sudahkah = $baris['sudah']; ?>
            <li class="kartu <?php echo $sudahkah ? 'kartu--selesai' : 'kartu--aktif'; ?>">
              <div class="kartu__teks">
                <h3 class="kartu__nama"><?php echo htmlspecialchars($u['nama_ujian']); ?></h3>
                <p class="kartu__meta">
                  <span class="chip-status <?php echo $sudahkah ? 'chip-status--selesai' : 'chip-status--siap'; ?>"><?php echo $sudahkah ? 'Sudah Dikerjakan' : 'Siap Dikerjakan'; ?></span>
                  <?php if (!empty($flags_game[(int) $u['ulanganid']])): ?>
                    <span class="chip-game">Mode Game</span>
                  <?php endif; ?>
                  <span class="kartu__mapel"><?php echo htmlspecialchars($u['nama_mapel'] ?? ''); ?></span>
                  <span class="kartu__durasi"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><?php echo (int) $u['durasi']; ?> menit</span>
                </p>
              </div>
              <?php if ($sudahkah): ?>
                <div class="kartu__aksi">
                  <p class="skor">
                    <span class="skor__label">Nilai</span>
                    <span class="skor__angka"><?php echo $nilai_sudah[(int) $u['ulanganid']]; ?></span>
                  </p>
                  <div class="kartu__latihan">
                    <a class="btn btn--latihan" href="ulangan.php?ulanganid=<?php echo (int) $u['ulanganid']; ?>&amp;latihan=1">Latihan Ulang</a>
                    <span class="kartu__hint">Kunci jawaban dibuka, jawaban tidak disimpan</span>
                  </div>
                </div>
              <?php else: ?>
                <a class="btn" href="ulangan.php?ulanganid=<?php echo (int) $u['ulanganid']; ?>">Kerjakan</a>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>

    <?php endif; ?>

    <section class="bagian bagian--papan" aria-label="Papan peringkat sepanjang waktu">
      <div class="bagian__kepala">
        <h2 class="bagian__judul">Papan Peringkat</h2>
        <span class="bagian__jumlah">All-Time</span>
      </div>
      <p class="catatan">Total nilai dari semua ulangan yang sudah kamu selesaikan.</p>
      <div id="papanPeringkat" class="papan" aria-live="polite">
        <p class="papan__kosong">Memuat peringkat…</p>
      </div>
    </section>

  </section>

</main>

<script>
(function () {
  const form = document.getElementById("formKodeRuang");
  const input = document.getElementById("inputKodeRuang");
  const tombol = document.getElementById("tombolKodeRuang");
  const pesan = document.getElementById("pesanKodeRuang");
  if (!form) return;

  function tampilkanPesan(teks) {
    if (!teks) { pesan.hidden = true; pesan.textContent = ""; return; }
    pesan.hidden = false;
    pesan.textContent = teks;
  }

  input.addEventListener("input", function () {
    input.value = input.value.replace(/\D/g, "");
    tampilkanPesan("");
  });

  form.addEventListener("submit", async function (e) {
    e.preventDefault();
    const kode = input.value.trim();
    if (!/^\d{4,8}$/.test(kode)) {
      tampilkanPesan("Isi kode 4-8 digit angka dulu.");
      return;
    }
    tombol.disabled = true;
    tampilkanPesan("Mengecek kode...");
    try {
      const res = await fetch("api/kode.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ aksi: "cek", kode: kode })
      });
      const hasil = await res.json();
      if (!hasil.ok) {
        tampilkanPesan(hasil.pesan || "Kode tidak dikenal.");
        return;
      }
      window.location.href =
        "ruang_siswa.php?ulanganid=" + encodeURIComponent(hasil.ulanganid) +
        "&kode=" + encodeURIComponent(kode);
    } catch (err) {
      tampilkanPesan("Gagal memeriksa kode. Coba lagi.");
    } finally {
      tombol.disabled = false;
    }
  });
})();
</script>

<script>
(function () {
  const box = document.getElementById("papanPeringkat");
  if (!box) return;

  function esc(teks) {
    return String(teks).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  function barisHtml(r, saya) {
    const medali = r.peringkat <= 3
      ? '<span class="papan__medali papan__medali--' + r.peringkat + '">' + r.peringkat + "</span>"
      : '<span class="papan__medali papan__medali--n">' + r.peringkat + "</span>";
    return '<div class="papan__baris' + (saya ? " papan__baris--saya" : "") + '">' +
      medali +
      '<span class="papan__nama">' + esc(r.nama) + (saya ? " (kamu)" : "") + "</span>" +
      '<span class="papan__kelas">' + esc(r.kelas || "-") + "</span>" +
      '<span class="papan__skor">' + r.total + "</span>" +
      '<span class="papan__meta">' + r.jumlah_ujian + " ujian</span>" +
      "</div>";
  }

  fetch("api/leaderboard.php?aksi=total")
    .then(function (res) { return res.json(); })
    .then(function (d) {
      if (!d.ok) throw new Error(d.pesan || "gagal");
      if (!d.atas || !d.atas.length) {
        box.innerHTML = '<p class="papan__kosong">Belum ada nilai. Selesaikan ulangan pertamamu!</p>';
        return;
      }
      let html = "";
      const uidSaya = d.saya ? d.saya.userid : 0;
      d.atas.forEach(function (r) {
        html += barisHtml(r, r.userid === uidSaya);
      });
      if (d.saya && d.saya.peringkat > 50) {
        html += barisHtml(d.saya, true);
      }
      box.innerHTML = html;
    })
    .catch(function () {
      box.innerHTML = '<p class="papan__kosong">Peringkat belum bisa dimuat. Muat ulang halaman untuk coba lagi.</p>';
    });
})();
</script>

</body>
</html>
