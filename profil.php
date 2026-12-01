<?php
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
require __DIR__ . '/koneksi.php';
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'siswa') {
  header('Location: login-siswa.php');
  exit;
}
$nama = $_SESSION['nama'] ?? 'Siswa';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFD60A">
<title>Profilku &middot; Ujianku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="login.css?v=7">
<link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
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

.kepala{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-block-end:24px}
.kepala__nama{font-family:var(--display);font-weight:800;font-size:clamp(1.75rem,4.5vw,2.3rem);line-height:1.02;letter-spacing:-.03em;margin:0;text-wrap:balance}
.kepala__aksi{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end}
.kepala__sub{margin:9px 0 0;color:var(--ink-soft);font-size:.95rem;line-height:1.5;max-width:46ch;text-wrap:pretty}
.kembali-inline{
  display:inline-flex;align-items:center;gap:7px;min-block-size:42px;
  margin-block-end:12px;padding:8px 15px;
  border:var(--bd);border-radius:999px;background:var(--paper);
  font-family:var(--display);font-weight:700;font-size:.86rem;
  color:var(--ink);text-decoration:none;box-shadow:2px 2px 0 var(--ink-shade,var(--ink));
  touch-action:manipulation;
}
.kembali-inline svg{width:15px;height:15px;flex:none}
.kembali-inline:active{transform:translate(2px,2px);box-shadow:none}

.profil-inti{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:18px;align-items:start}
.pratinjau{background:var(--cream);border:var(--bd);border-radius:16px;padding:22px 16px;text-align:center;box-shadow:5px 5px 0 var(--ink-shade,var(--ink))}
.pratinjau svg{width:min(100%,190px);height:auto}
.pratinjau__nama{font-family:var(--display);font-weight:800;font-size:1.2rem;margin:12px 0 2px;overflow-wrap:anywhere}
.pratinjau__kelas{color:var(--ink-soft);font-size:.88rem;font-weight:600}

.statistik{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:16px}
.stat{background:var(--paper);border:var(--bd);border-radius:14px;padding:14px 12px;text-align:center;min-width:0}
.stat span{display:block;font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-soft);margin-bottom:6px}
.stat strong{font-family:var(--display);font-weight:800;font-size:1.6rem;line-height:1;font-variant-numeric:tabular-nums}

fieldset.pilih{border:0;margin:0 0 20px;padding:0;min-width:0}
fieldset.pilih legend{font-family:var(--display);font-weight:800;font-size:1.05rem;letter-spacing:-.015em;padding:0;margin-bottom:12px}
.contoh{display:flex;gap:10px;flex-wrap:wrap}

.pilihan{position:relative;display:inline-flex;align-items:center;gap:9px;min-block-size:44px;padding:8px 14px 8px 10px;border:var(--bd);border-radius:12px;background:var(--paper);cursor:pointer;font-weight:700;font-size:.9rem;touch-action:manipulation}
.pilihan input{position:absolute;opacity:0;inline-size:1px;block-size:1px}
.pilihan:hover{background:var(--cream)}
.pilihan:has(input:checked){background:var(--yellow);box-shadow:3px 3px 0 var(--ink-shade,var(--ink))}
.pilihan:has(input:focus-visible){outline:3px solid var(--ink-line,var(--ink));outline-offset:2px}
.titik{flex:none;width:26px;height:26px;border-radius:999px;border:2px solid var(--ink-line,var(--ink))}
.mini{flex:none;width:44px;line-height:0}
.mini svg{width:100%;height:auto}

.aksi{display:flex;gap:12px;flex-wrap:wrap;margin-top:6px}
.chip-koin{
  flex:none;display:inline-flex;align-items:center;gap:8px;
  font-family:var(--display);font-weight:800;font-size:1rem;
  background:var(--paper);border:var(--bd);border-radius:999px;padding:8px 16px;white-space:nowrap;
  box-shadow:3px 3px 0 var(--ink-shade,var(--ink));font-variant-numeric:tabular-nums;
}

.chip-koin span[aria-hidden="true"]{color:#B8860B;font-size:1.1em;line-height:1}

.pratinjau svg{animation:apung 3s ease-in-out infinite}

@keyframes apung{
  0%,100%{transform:translateY(0)}
  50%{transform:translateY(-8px)}
}

.toko{margin-top:26px}

.progres{margin-top:26px}
.progres__kepala{margin-bottom:14px}
.progres__judul{font-family:var(--display);font-weight:800;font-size:1.3rem;letter-spacing:-.02em;margin:0}
.progres__sub{margin:6px 0 0;color:var(--ink-soft);font-size:.92rem}
.progres__isi{
  background:var(--paper);border:var(--bd);border-radius:16px;
  padding:16px 12px 10px;box-shadow:5px 5px 0 var(--ink-shade,var(--ink));
  overflow-x:auto;
}
.progres__isi svg{display:block;min-width:0;width:auto;max-width:none;height:auto}
.progres-garis{stroke:var(--grafik-garis,#D8D2BC);stroke-width:1.5;stroke-dasharray:4 4}
.progres-line{fill:none;stroke:var(--ink,#0E0E0E);stroke-width:2.5;stroke-linejoin:round;stroke-linecap:round}
.progres__kosong{
  color:var(--ink-soft);font-size:.92rem;text-align:center;padding:26px 10px;margin:0;
}
.progres-legenda{display:flex;flex-wrap:wrap;gap:10px 16px;margin-top:12px;padding:0 4px 6px}
.progres-legenda span{display:inline-flex;align-items:center;gap:6px;font-size:.78rem;font-weight:700;color:var(--ink-soft)}
.progres-legenda i{width:11px;height:11px;border-radius:4px;border:1.5px solid var(--ink-line,var(--ink))}
.progres-titik{stroke:var(--ink);stroke-width:2}
.progres-label{font-family:var(--ui);font-size:11px;font-weight:700;fill:var(--ink-soft)}
.progres-skor{font-family:var(--display);font-size:12px;font-weight:800;fill:var(--ink)}
.toko__kepala{margin-bottom:14px}
.toko__judul{font-family:var(--display);font-weight:800;font-size:1.3rem;letter-spacing:-.02em;margin:0}
.toko__sub{margin:6px 0 0;color:var(--ink-soft);font-size:.92rem}
.toko__daftar{display:grid;gap:12px}
.toko-baris{
  display:flex;align-items:center;gap:14px;
  border:var(--bd);border-radius:14px;padding:12px 16px;background:var(--paper);
}
.mini--toko{width:56px}
.toko-nama{flex:1;font-weight:800;font-size:1rem;min-width:0}
.toko-milik{
  font-size:.75rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;
  background:#DDF5E6;color:#0F7A3D;border:2px solid #0F7A3D;border-radius:999px;padding:6px 12px;white-space:nowrap;
}
.toko-beli{
  min-block-size:44px;padding:0 20px;border:var(--bd);border-radius:12px;
  font-family:var(--display);font-weight:700;font-size:.9rem;white-space:nowrap;
  background:var(--yellow);color:var(--ink);cursor:pointer;touch-action:manipulation;
  box-shadow:3px 3px 0 var(--ink-shade,var(--ink));
}
.toko-beli:active{transform:translate(2px,2px);box-shadow:none}
.toko-beli:focus-visible{outline:3px solid var(--ink-line,var(--ink));outline-offset:2px}

.keamanan{margin-top:26px}
.keamanan__kepala{margin-bottom:14px}
.keamanan__judul{font-family:var(--display);font-weight:800;font-size:1.3rem;letter-spacing:-.02em;margin:0}
.keamanan__sub{margin:6px 0 0;color:var(--ink-soft);font-size:.92rem}
.keamanan__form{
  background:var(--paper);border:var(--bd);border-radius:16px;
  padding:20px 18px 6px;box-shadow:5px 5px 0 var(--ink-shade,var(--ink));
}
.keamanan__form .field:last-of-type{margin-block-end:14px}
.keamanan__form .aksi{margin-top:0;margin-block-end:20px}

@media (prefers-reduced-motion:reduce){
  .pratinjau svg{animation:none}
}
.btn{
  display:inline-flex;align-items:center;justify-content:center;gap:9px;
  min-block-size:48px;padding:0 26px;
  border:var(--bd);border-radius:12px;
  font-family:var(--display);font-weight:700;font-size:.95rem;
  background:var(--solid-bg,#161616);color:var(--on-solid,var(--yellow));
  cursor:pointer;touch-action:manipulation;white-space:nowrap;text-decoration:none;
}
.btn--kuning{background:var(--yellow);color:var(--ink);box-shadow:5px 5px 0 var(--ink-shade,var(--ink))}
.btn:active{transform:translate(2px,2px);box-shadow:none}
.btn:focus-visible{outline:3px solid var(--ink-line,var(--ink));outline-offset:3px}

@media (max-width:600px){
  .profil-inti{grid-template-columns:1fr}
  .kepala{flex-direction:column}
  .kepala__aksi{justify-content:flex-start}
  .aksi .btn{inline-size:100%}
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

  <section class="panel panel--datar" aria-label="Profil siswa">

    <header class="kepala">
      <div>
        <a href="siswa.php" class="kembali-inline">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
          Kembali
        </a>
        <h1 class="kepala__nama">Profilku</h1>
        <p class="kepala__sub">Atur maskot yang menemanimu di tiap ulangan mode game.</p>
      </div>
      <div class="kepala__aksi">
      <span class="chip-koin" aria-label="Koin kamu"><span aria-hidden="true">◉</span> <b id="saldoKoin">0</b></span>
        <a class="btn btn--keluar" href="logout.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Keluar
        </a>
      </div>
    </header>

    <div class="profil-inti">

      <div>
        <div class="pratinjau">
          <div id="pratinjauAvatar" role="img" aria-label="Pratinjau maskot"></div>
          <p class="pratinjau__nama"><?php echo htmlspecialchars($nama); ?></p>
          <p class="pratinjau__kelas" id="pratinjauKelas">-</p>
        </div>

        <div class="statistik" aria-label="Statistik belajar">
          <div class="stat"><span>Ikut</span><strong id="statIkut">—</strong></div>
          <div class="stat"><span>Rata-rata</span><strong id="statRata">—</strong></div>
          <div class="stat"><span>Terbaik</span><strong id="statBaik">—</strong></div>
        </div>
      </div>

      <form id="formAvatar">
        <fieldset class="pilih">
          <legend>Warna badan</legend>
          <div class="contoh" id="pilihWarna" role="radiogroup" aria-label="Warna badan"></div>
        </fieldset>

        <fieldset class="pilih">
          <legend>Topi</legend>
          <div class="contoh" id="pilihTopi" role="radiogroup" aria-label="Topi"></div>
        </fieldset>

        <div class="aksi">
          <button type="submit" class="btn btn--kuning" id="btnSimpanAvatar">Simpan Maskot</button>
          <a class="btn" href="siswa.php">Daftar Ulangan</a>
        </div>
      </form>

    </div>

    <section class="keamanan" aria-label="Keamanan akun">
      <div class="keamanan__kepala">
        <h2 class="keamanan__judul">Keamanan</h2>
        <p class="keamanan__sub">Ganti password akunmu. Password baru minimal 6 karakter.</p>
      </div>

      <form id="formPassword" class="keamanan__form" novalidate>
        <div class="field">
          <label for="pwLama">Password lama</label>
          <div class="wrap-in">
            <input type="password" id="pwLama" name="pwLama" placeholder="Password kamu saat ini"
                   autocomplete="current-password" required>
          </div>
          <span class="err">Password lama wajib diisi.</span>
        </div>

        <div class="field">
          <label for="pwBaru">Password baru</label>
          <div class="wrap-in">
            <input type="password" id="pwBaru" name="pwBaru" placeholder="Minimal 6 karakter"
                   data-password-meter minlength="6" autocomplete="new-password" required>
          </div>
          <span class="err">Password baru minimal 6 karakter.</span>
        </div>

        <div class="field">
          <label for="pwUlangi">Ulangi password baru</label>
          <div class="wrap-in">
            <input type="password" id="pwUlangi" name="pwUlangi" placeholder="Ketik ulang password baru"
                   minlength="6" autocomplete="new-password" required>
          </div>
          <span class="err">Konfirmasi password wajib diisi.</span>
        </div>

        <div class="aksi">
          <button type="submit" class="btn btn--kuning" id="btnGantiPassword">Ganti Password</button>
        </div>
      </form>
    </section>

    <section class="progres" aria-label="Progres nilai">
      <div class="progres__kepala">
        <h2 class="progres__judul">Progres Nilai</h2>
        <p class="progres__sub">Nilai tiap ulangan yang sudah kamu selesaikan, berurutan dari yang paling awal.</p>
      </div>
      <div id="progresNilai" class="progres__isi"><p class="progres__kosong">Memuat grafik…</p></div>
    </section>

    <section class="toko" aria-label="Toko aksesori">
      <div class="toko__kepala">
        <h2 class="toko__judul">Toko Aksesori</h2>
        <p class="toko__sub">Selesaikan ulangan untuk dapat koin, lalu belanjakan di sini.</p>
      </div>
      <div id="daftarToko" class="toko__daftar"><p class="progres__kosong">Memuat toko…</p></div>
    </section>

  </section>

</main>

<script src="assets/js/notifikasi.js"></script>
<script src="assets/js/password.js?v=2"></script>
<script src="assets/js/tombol-loading.js"></script>
<script src="assets/js/avatar.js"></script>
<script src="profil.js?v=3"></script>
<script>
(function () {
  const form = document.getElementById("formPassword");
  if (!form) return;
  const btn = document.getElementById("btnGantiPassword");

  form.addEventListener("submit", async function (e) {
    e.preventDefault();
    const lama = document.getElementById("pwLama").value;
    const baru = document.getElementById("pwBaru").value;
    const ulangi = document.getElementById("pwUlangi").value;

    if (!lama || !baru || !ulangi) {
      if (window.TombolLoading) TombolLoading.mati(btn);
      Notifikasi.gagal("Semua kolom password wajib diisi.");
      return;
    }
    if (baru.length < 6) {
      if (window.TombolLoading) TombolLoading.mati(btn);
      Notifikasi.gagal("Password baru minimal 6 karakter.");
      return;
    }
    if (baru !== ulangi) {
      if (window.TombolLoading) TombolLoading.mati(btn);
      Notifikasi.gagal("Konfirmasi password baru tidak sama.");
      return;
    }

    try {
      const res = await fetch("api/profil.php?aksi=ganti_password", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ lama: lama, baru: baru })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.pesan || "gagal mengganti password");
      Notifikasi.sukses(data.pesan || "Password berhasil diganti.");
      form.reset();
    } catch (err) {
      Notifikasi.gagal(err.message || "Gagal mengganti password.");
    } finally {
      if (window.TombolLoading) TombolLoading.mati(btn);
    }
  });
})();
</script>
</body>
</html>
