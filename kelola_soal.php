<?php
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  header('Location: login-guru.php');
  exit;
}
if (empty($_GET['ulanganid'])) {
  $tujuan = 'kelola_soal';
  include __DIR__ . '/pilih_ulangan.php';
  exit;
}
$gtop_sorot = 'soal';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
 :root{
  --yellow:#FFD60A;
  --yellow-deep:#F2C200;
  --yellow-soft:#FFF1A8;
  --ink:#0E0E0E;
  --ink-soft:#4A463C;
  --paper:#FFFFFF;
  --cream:#FFFDF3;
  --line:#141414;
  --green:#1F9D55;
  --display:'Bricolage Grotesque',system-ui,sans-serif;
  --ui:'Inter',system-ui,sans-serif;
  --bd:2px solid var(--line);
  --radius:20px;
  --pad-x:clamp(20px,5vw,64px);
}
 *,*::before,*::after{box-sizing:border-box;}
.susun-soal {
    width: 100%;
    max-width: 1400px;
    box-sizing: border-box;
    margin: 0 auto;
    padding: 40px var(--pad-x) 70px;
    font-family: var(--ui);
}
.soal-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 30px;
    margin-bottom: 35px;
}
.soal-header .eyebrow {
    color: var(--ink-soft);
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 8px;
}
.soal-header h1 {
    font-family: var(--display);
    color: var(--ink);

    font-size: clamp(45px, 6vw, 70px);
    line-height: .95;
    letter-spacing: -3px;

    margin: 0 0 15px;
}
.soal-header > div > p:last-child {
    color: var(--ink-soft);

    font-size: 18px;
    line-height: 1.6;

    max-width:600px;
    margin: 0;
}
.btn-back {
    color: var(--ink);

    font-size: 15px;
    font-weight: 700;

    text-decoration: none;

    border: var(--bd);
    border-radius: 12px;

    padding: 12px 18px;

    background: var(--paper);

    box-shadow: 4px 4px 0 var(--line);

    white-space: nowrap;

    transition: .2s ease;
}
.btn-back:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.ujian-info {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;

    margin-bottom: 35px;
}
.ujian-info  > div:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.ujian-info > div {
    background: var(--yellow);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 22px 25px;

    box-shadow: 5px 6px 0 var(--line);
}
.ujian-info span {
    display: block;

    color: var(--ink-soft);

    font-size: 14px;
    font-weight: 600;

    margin-bottom: 7px;
}
.ujian-info h2 {
    color: var(--ink);

    font-family: var(--display);

    font-size: 23px;
    line-height: 1.1;

    margin: 0;
}
.soal-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 25px;

    margin-bottom: 20px;
}
.panel-impor {
    background: var(--cream);
    border: var(--bd);
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 22px;
}
.panel-impor p {
    color: var(--ink-soft);
    font-size: 14px;
    line-height: 1.55;
    margin: 0 0 14px;
}
.panel-impor a {
    color: var(--ink);
    font-weight: 700;
}
.panel-impor-baris {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: center;
}
.panel-impor-baris input[type="file"] {
    font-family: var(--ui);
    font-size: 14px;
    max-width: 100%;
}
.panel-impor-baris button {
    border: var(--bd);
    border-radius: 12px;
    padding: 12px 17px;
    font-family: var(--ui);
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    background: var(--ink);
    color: var(--paper);
    box-shadow: 4px 4px 0 var(--line);
    transition: .2s ease;
}
.panel-impor-baris button:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.panel-impor-baris button:disabled {
    opacity: .6;
    cursor: progress;
}
.panel-salin {
    background: var(--cream);
    border: var(--bd);
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 22px;
}
.panel-salin h3 {
    color: var(--ink);
    font-family: var(--display);
    font-size: 20px;
    letter-spacing: -.5px;
    margin: 0 0 6px;
}
.panel-salin > p {
    color: var(--ink-soft);
    font-size: 14px;
    line-height: 1.55;
    margin: 0 0 16px;
}
.salin-baris {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-end;
    margin-bottom: 16px;
}
.salin-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 220px;
    flex: 1 1 220px;
}
.salin-field label {
    font-size: 13px;
    font-weight: 700;
    color: var(--ink);
}
.salin-field select {
    font-family: var(--ui);
    font-size: 14px;
    color: var(--ink);
    background: var(--paper);
    border: var(--bd);
    border-radius: 12px;
    padding: 11px 13px;
    cursor: pointer;
}
.salin-field select:focus-visible {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 3px;
}
.salin-tujuan {
    background: var(--yellow);
    border: var(--bd);
    border-radius: 12px;
    padding: 11px 15px;
    font-size: 14px;
    font-weight: 700;
    color: var(--ink);
    flex: 0 1 auto;
    align-self: flex-end;
}
.salin-daftar-kepala {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 10px;
}
.salin-daftar-kepala p {
    margin: 0;
    font-size: 13px;
    font-weight: 700;
    color: var(--ink-soft);
}
.salin-tombol-kecil {
    border: var(--bd);
    border-radius: 10px;
    padding: 8px 14px;
    font-family: var(--ui);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    background: var(--paper);
    color: var(--ink);
    box-shadow: 3px 3px 0 var(--line);
    transition: .2s ease;
}
.salin-tombol-kecil:hover {
    transform: translate(2px, 2px);
    box-shadow: 1px 1px 0 var(--line);
}
.salin-tombol-kecil:focus-visible {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 3px;
}
.salin-daftar {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 320px;
    overflow-y: auto;
    padding-right: 4px;
}
.salin-item {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    background: var(--paper);
    border: 2px solid #D5D5D5;
    border-radius: 12px;
    padding: 11px 13px;
    cursor: pointer;
    font-size: 14px;
    color: var(--ink);
    line-height: 1.4;
    transition: border-color .15s ease, background .15s ease;
}
.salin-item:hover {
    border-color: var(--line);
}
.salin-item:focus-within {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 2px;
}
.salin-item input[type="checkbox"] {
    margin: 2px 0 0;
    width: 17px;
    height: 17px;
    flex-shrink: 0;
    accent-color: var(--ink);
    cursor: pointer;
}
.salin-item .salin-nomor {
    flex-shrink: 0;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.salin-item .salin-tipe {
    flex-shrink: 0;
    background: var(--yellow);
    border: 1px solid var(--line);
    border-radius: 20px;
    padding: 2px 9px;
    font-size: 11px;
    font-weight: 700;
    align-self: center;
}
.salin-item .salin-tipe.essay {
    background: var(--cream);
}
.salin-item .salin-teks {
    flex: 1;
    min-width: 0;
    color: var(--ink-soft);
}
.salin-kosong {
    color: var(--ink-soft);
    font-size: 14px;
    margin: 0;
    padding: 14px;
    background: var(--paper);
    border: 2px dashed #BDBDBD;
    border-radius: 12px;
}
.panel-salin-aksi {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #D5D5D5;
}
.panel-salin-aksi button {
    border: var(--bd);
    border-radius: 12px;
    padding: 12px 17px;
    font-family: var(--ui);
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}
.panel-salin-aksi button:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.panel-salin-aksi button:focus-visible {
    outline: 3px solid var(--ink-line,var(--ink));
    outline-offset: 3px;
}
.panel-salin-aksi button:disabled {
    opacity: .6;
    cursor: progress;
}
@media (max-width: 600px) {
    .salin-tombol-kecil,
    .panel-salin-aksi button {
        width: 100%;
    }
}
.soal-toolbar h2 {
    color: var(--ink);

    font-family: var(--display);

    font-size: 32px;
    letter-spacing: -1px;

    margin: 0 0 5px;
}
.soal-toolbar p {
    color: var(--ink-soft);

    font-size: 15px;

    margin: 0;
}
.soal-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.soal-actions button,
.soal-actions a {
    border: var(--bd);
    border-radius: 12px;

    padding: 12px 17px;

    font-family: var(--ui);
    font-size: 14px;
    font-weight: 700;

    cursor: pointer;

    text-decoration: none;
    text-align: center;

    transition: .2s ease;
}
.btn-primary {
    background: var(--ink);
    color: var(--paper);

    box-shadow: 4px 4px 0 var(--line);
}
.btn-secondary {
    background: var(--yellow);
    color: var(--ink);

    box-shadow: 4px 4px 0 var(--line);
}
.soal-actions .jadwal-btn {
    background: var(--paper);
    color: var(--ink);
}
.soal-actions button:hover,
.soal-actions a:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.soal-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.soal-foto {
    display: block;

    max-width: min(420px, 100%);

    margin-top: 12px;

    border: var(--bd);
    border-radius: 12px;
}
.soal-card {
    background: var(--paper);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 25px 28px;

    box-shadow: 6px 7px 0 var(--line);
}
.soal-top {
    display: flex;
    align-items: center;
    gap: 12px;

    margin-bottom: 18px;
}
.soal-number {
    width: 45px;
    height: 45px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--ink);
    color: var(--yellow);

    border-radius: 10px;

    font-family: var(--display);
    font-size: 18px;
    font-weight: 800;
}
.soal-type {
    background: var(--yellow);

    color: var(--ink);

    border: 1px solid var(--line);
    border-radius: 20px;

    padding: 7px 12px;

    font-size: 12px;
    font-weight: 700;
}
.soal-type.essay {
    background: var(--cream);
}
.soal-card h3 {
    color: var(--ink);

    font-family: var(--display);

    font-size: 22px;
    line-height: 1.35;

    margin: 0 0 20px;

    max-width: 900px;
}
.options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.option {
    display: flex;
    align-items: center;
    gap: 12px;

    padding: 13px 15px;

    background: var(--cream);

    border: 1px solid #BDBDBD;
    border-radius: 10px;

    color: var(--ink-soft);

    font-size: 14px;
}
.option span {
    width: 28px;
    height: 28px;

    flex-shrink: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--paper);

    border: 1px solid var(--line);
    border-radius: 7px;

    color: var(--ink);
    font-weight: 800;
}
.option.correct {
    background: var(--yellow);

    border-color: var(--line);

    color: var(--ink);
}
.option.correct b {
    margin-left: auto;

    font-size: 18px;
}
.essay-answer {
    background: var(--cream);

    border: 1px dashed #888;
    border-radius: 10px;

    padding: 18px;

    color: var(--ink-soft);

    font-size: 14px;

    margin-bottom: 5px;
}
.soal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;

    margin-top: 22px;

    padding-top: 17px;

    border-top: 1px solid #D5D5D5;
}
.soal-footer button {
    border: none;
    background: transparent;

    font-family: var(--ui);
    font-size: 14px;
    font-weight: 700;

    cursor: pointer;
}
.edit-btn {
    color: var(--ink);
}
.delete-btn {
    color: #B42318;
}
.soal-footer button:hover {
    text-decoration: underline;
}
@media (max-width:900px) {

    .soal-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .ujian-info {
        grid-template-columns: 1fr;
    }

    .soal-toolbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .soal-actions {
        width: 100%;
        flex-wrap: wrap;
    }

    .options {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 600px) {

    .susun-soal {
        padding-top: 30px;
    }

    .soal-header h1 {
        font-size: 44px;
        letter-spacing: -2px;
    }

    .soal-header > div > p:last-child {
        font-size: 16px;
    }

    .soal-card {
        padding: 20px;
    }

    .soal-actions {
        flex-direction: column;
    }

    .soal-actions button,
    .soal-actions a {
        width: 100%;
    }
}

</style>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Susun Soal · Ujianku</title>
    <link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
    <link rel="stylesheet" href="assets/css/skeleton.css?v=2">
    <link rel="stylesheet" href="assets/css/topbar-guru.css?v=2">
    <style>.susun-soal{padding-top:28px;min-height:calc(100dvh - 60px);box-sizing:border-box}</style>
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
    <main class="susun-soal">

    <section class="soal-header">

        <div>
            <p class="eyebrow">Fitur Guru</p>

            <h1>Susun Soal</h1>

            <p>
                Buat dan kelola soal pilihan ganda maupun essay
                untuk ulangan siswa.
            </p>
        </div>

        <a href="guru.php" class="btn-back">
            ← Kembali
        </a>

    </section>

    <section class="ujian-info">

        <div>
            <span>Nama Ulangan</span>
            <h2>Ulangan Sejarah</h2>
        </div>

        <div>
            <span>Mata Pelajaran</span>
            <h2>Sejarah Indonesia</h2>
        </div>

        <div>
            <span>Jumlah Soal</span>
            <h2>20 Soal</h2>
        </div>

    </section>

    <section class="soal-toolbar">

        <div>
            <h2>Daftar Soal</h2>
            <p>Kelola pertanyaan dan jawaban ulangan.</p>
        </div>

        <div class="soal-actions">

            <a class="btn-primary" href="soal_pgesy.php?ulanganid=<?php echo (int) $_GET['ulanganid']; ?>">
                + Tambah Soal
            </a>

            <button type="button" class="jadwal-btn" id="tombolImpor" aria-expanded="false" aria-controls="panelImpor">
                Impor CSV / Word
            </button>

            <button type="button" class="jadwal-btn" id="tombolSalin" aria-expanded="false" aria-controls="panelSalin">
                Salin dari Ulangan…
            </button>

            <a class="btn-secondary" href="buat_ulangan.php">
                + Buat ulangan baru
            </a>

            <a class="jadwal-btn" href="jadwal_ulangan.php?ulanganid=<?php echo (int) $_GET['ulanganid']; ?>">
                Atur Jadwal &rarr;
            </a>

        </div>

    </section>

    <section class="panel-impor" id="panelImpor" hidden>
        <p>
            Masukkan soal banyak sekaligus lewat berkas <strong>Word (.docx)</strong> atau CSV.
            <a href="template-import-soal.docx" download>Unduh template Word</a>
            atau
            <a href="api/soal.php?aksi=template-csv">template CSV</a>
            — isi sesuai formatnya, soal langsung masuk otomatis
            (PG, kompleks, isian, benar-salah, atau essay).
        </p>
        <div class="panel-impor-baris">
            <input type="file" id="berkasImpor" accept=".csv,.docx" aria-label="Berkas CSV atau Word soal">
            <button type="button" class="btn-primary" id="kirimImpor">Impor Sekarang</button>
        </div>
    </section>

    <section class="panel-salin" id="panelSalin" hidden>
        <h3>Salin soal dari ulangan lain</h3>
        <p>
            Pilih ulangan asal, lalu centang soal yang ingin disalin.
            Soal baru akan diberi nomor lanjut setelah nomor terakhir di ulangan ini.
        </p>

        <div class="salin-baris">
            <div class="salin-field">
                <label for="salinAsal">Ulangan asal</label>
                <select id="salinAsal">
                    <option value="">Pilih ulangan asal…</option>
                </select>
            </div>
            <div class="salin-tujuan" id="salinTujuan">
                Ulangan tujuan: #<?php echo (int) $_GET['ulanganid']; ?>
            </div>
        </div>

        <div class="salin-daftar-kepala">
            <p id="salinHitung" aria-live="polite">0 soal terpilih</p>
            <button type="button" class="salin-tombol-kecil" id="salinSemua" hidden>Pilih semua</button>
        </div>

        <div class="salin-daftar" id="salinDaftar" role="group" aria-label="Daftar soal ulangan asal">
            <p class="salin-kosong" id="salinKosong">Pilih ulangan asal terlebih dahulu.</p>
        </div>

        <div class="panel-salin-aksi">
            <button type="button" class="btn-primary" id="salinKirim">Salin Soal Terpilih</button>
        </div>
    </section>

    <section class="soal-list" id="soal-List">
        <!--soal dari supabase akan muncul di sini-->

    </section>

</main>
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
<script src="login.js?v=2"></script>
<script>window.SESI_URL_LOGIN = "login-guru.php";</script>
<script src="assets/js/sesi.js"></script>
<script src="assets/js/notifikasi.js"></script>
<script src="kelola.js?v=3"></script>
<script>
(function () {
    var tombolSalin = document.getElementById("tombolSalin");
    var panelSalin = document.getElementById("panelSalin");
    var selectAsal = document.getElementById("salinAsal");
    var daftarSoal = document.getElementById("salinDaftar");
    var tombolSemua = document.getElementById("salinSemua");
    var tombolKirim = document.getElementById("salinKirim");
    var hitung = document.getElementById("salinHitung");
    var tujuanInfo = document.getElementById("salinTujuan");
    var ulanganid = new URLSearchParams(window.location.search).get("ulanganid");
    var daftarUlangan = [];

    tombolSalin.addEventListener("click", function () {
        var terbuka = !panelSalin.hidden;
        panelSalin.hidden = terbuka;
        tombolSalin.setAttribute("aria-expanded", String(!terbuka));
        if (!terbuka && !daftarUlangan.length) muatUlangan();
    });

    function potong(teks, maks) {
        teks = String(teks || "").replace(/\s+/g, " ").trim();
        return teks.length > maks ? teks.slice(0, maks) + "…" : teks;
    }

    function labelTipe(tipe) {
        tipe = String(tipe || "").toLowerCase();
        if (tipe === "pilihan ganda") return "PG";
        if (tipe === "kompleks") return "Kompleks";
        if (tipe === "isian") return "Isian";
        if (tipe === "bs") return "B/S";
        if (tipe === "essay") return "Essay";
        return tipe || "-";
    }

    function muatUlangan() {
        fetch("api/ulangan.php?aksi=daftar")
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.pesan || "gagal");
                daftarUlangan = data.daftar || [];
                var namaTujuan = "";
                selectAsal.innerHTML = '<option value="">Pilih ulangan asal…</option>';
                daftarUlangan.forEach(function (u) {
                    if (String(u.ulanganid) === String(ulanganid)) {
                        namaTujuan = u.nama_ujian || "";
                        return;
                    }
                    var opsi = document.createElement("option");
                    opsi.value = u.ulanganid;
                    opsi.textContent = potong(u.nama_ujian || "Ulangan #" + u.ulanganid, 60);
                    selectAsal.appendChild(opsi);
                });
                if (namaTujuan) {
                    tujuanInfo.textContent = "Ulangan tujuan: " + potong(namaTujuan, 40);
                }
            })
            .catch(function () {
                Notifikasi.gagal("Gagal memuat daftar ulangan.");
            });
    }

    selectAsal.addEventListener("change", function () {
        var asal = selectAsal.value;
        tombolSemua.hidden = true;
        if (!asal) {
            daftarSoal.innerHTML = '<p class="salin-kosong">Pilih ulangan asal terlebih dahulu.</p>';
            perbaruiHitung();
            return;
        }
        daftarSoal.innerHTML = '<div class="sk-baris"><div class="sk-blok"></div><div class="sk-blok"></div><div class="sk-blok"></div><div class="sk-blok"></div></div>';
        perbaruiHitung();
        fetch("api/soal.php?aksi=daftar&ulanganid=" + encodeURIComponent(asal))
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.pesan || "gagal");
                var daftar = data.daftar || [];
                daftarSoal.innerHTML = "";
                if (!daftar.length) {
                    daftarSoal.innerHTML = '<p class="salin-kosong">Ulangan asal ini belum punya soal.</p>';
                    tombolSemua.hidden = true;
                    perbaruiHitung();
                    return;
                }
                daftar.forEach(function (s) {
                    var label = document.createElement("label");
                    label.className = "salin-item";

                    var cek = document.createElement("input");
                    cek.type = "checkbox";
                    cek.value = s.soalid;
                    cek.className = "salin-cek";

                    var nomor = document.createElement("span");
                    nomor.className = "salin-nomor";
                    nomor.textContent = "No. " + (s.nomor_soal || "?");

                    var tipe = document.createElement("span");
                    tipe.className = "salin-tipe" + (String(s.tipe_soal).toLowerCase() === "essay" ? " essay" : "");
                    tipe.textContent = labelTipe(s.tipe_soal);

                    var teks = document.createElement("span");
                    teks.className = "salin-teks";
                    teks.textContent = potong(s.pertanyaan, 80);

                    cek.addEventListener("change", perbaruiHitung);
                    label.appendChild(cek);
                    label.appendChild(nomor);
                    label.appendChild(tipe);
                    label.appendChild(teks);
                    daftarSoal.appendChild(label);
                });
                tombolSemua.hidden = false;
                tombolSemua.textContent = "Pilih semua";
                perbaruiHitung();
            })
            .catch(function () {
                daftarSoal.innerHTML = '<p class="salin-kosong">Gagal memuat daftar soal. Coba lagi.</p>';
                tombolSemua.hidden = true;
                Notifikasi.gagal("Gagal memuat daftar soal.");
                perbaruiHitung();
            });
    });

    function semuaCek() {
        return Array.prototype.slice.call(daftarSoal.querySelectorAll(".salin-cek"));
    }

    function terpilih() {
        return semuaCek().filter(function (c) { return c.checked; });
    }

    function perbaruiHitung() {
        var n = terpilih().length;
        hitung.textContent = n + " soal terpilih";
    }

    tombolSemua.addEventListener("click", function () {
        var cek = semuaCek();
        var semuaTercentang = cek.length > 0 && cek.every(function (c) { return c.checked; });
        cek.forEach(function (c) { c.checked = !semuaTercentang; });
        tombolSemua.textContent = semuaTercentang ? "Pilih semua" : "Kosongkan semua";
        perbaruiHitung();
    });

    tombolKirim.addEventListener("click", async function () {
        var asal = selectAsal.value;
        if (!asal) {
            Notifikasi.peringatan("Pilih ulangan asal terlebih dahulu.");
            return;
        }
        var dipilih = terpilih().map(function (c) { return parseInt(c.value, 10); });
        if (!dipilih.length) {
            Notifikasi.peringatan("Belum ada soal yang dipilih.");
            return;
        }
        var yakin = await Notifikasi.konfirmasi(
            "Salin " + dipilih.length + " soal terpilih ke ulangan ini?",
            { judul: "Salin soal?", teksYa: "Ya, salin" }
        );
        if (!yakin) return;

        tombolKirim.disabled = true;
        try {
            var res = await fetch("api/soal.php?aksi=salin", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    dari: parseInt(asal, 10),
                    ke: parseInt(ulanganid, 10),
                    soalids: dipilih
                })
            });
            var data = await res.json();
            if (!data.ok) throw new Error(data.pesan || "gagal");
            Notifikasi.sukses("Berhasil menyalin " + data.jumlah + " soal");
            setTimeout(function () { window.location.reload(); }, 900);
        } catch (err) {
            Notifikasi.gagal("Gagal menyalin soal: " + (err.message || "periksa koneksi"));
        } finally {
            tombolKirim.disabled = false;
        }
    });
})();
</script>
</body>
</html>