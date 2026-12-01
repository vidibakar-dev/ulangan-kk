<?php
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  header('Location: login-guru.php');
  exit;
}
if (empty($_GET['ulanganid'])) {
  $tujuan = 'jadwal_ulangan';
  include __DIR__ . '/pilih_ulangan.php';
  exit;
}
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
.jadwal-ulangan {
    width: 100%;
    max-width: 1400px;
    box-sizing: border-box;
    margin: 0 auto;
    padding: 40px var(--pad-x) 70px;
    font-family: var(--ui);
}
.jadwal-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 30px;
    margin-bottom: 30px;
}
.jadwal-header h1 {
    font-family: var(--display);
    color: var(--ink);
    font-size: clamp(42px, 6vw, 70px);
    line-height: .95;
    letter-spacing: -3px;
    margin: 0 0 15px;
}
.jadwal-header .eyebrow {
    color: var(--ink-soft);
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 8px;
}
.jadwal-header p {
    color: var(--ink-soft);
    font-size: 18px;
    line-height: 1.6;
    max-width:600px;
}
.jadwal-header-aksi {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
    flex-wrap: wrap;
}
.jadwal-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}
.info-item {
    background: var(--yellow);
    border: var(--bd);
    border-radius: 15px;
    padding: 20px;
}
.info-item span {
    display: block;
    color: var(--ink-soft);
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 6px;
}
.info-item strong {
    color: var(--ink);
    font-family: var(--display);
    font-size: 20px;
}
.jadwal-form-card {
    background: var(--paper);
    border: var(--bd);
    border-radius: var(--radius);
    padding: 35px;
    box-shadow: 7px 8px 0 var(--line);
    overflow-x: hidden;
    overflow-x: clip;
}
.jadwal-form-card .form-card-top {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 35px;
}
.jadwal-form-card .form-card-top span {
    color: var(--ink-soft);
    font-size: 14px;
    font-weight: 600;
}
.jadwal-form-card .form-card-top h2 {
    color: var(--ink);
    font-family: var(--display);
    font-size: 28px;
    margin: 4px 0 0;
}
.jadwal-form-card .question-badge {
    width: 56px;
    height: 56px;

    flex-shrink: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--yellow);
    color: var(--ink);

    border: var(--bd);
    border-radius: 14px;
}
.jadwal-form-card .question-badge svg {
    width: 26px;
    height: 26px;
}
.time-section {
    padding: 25px 0;
    border-top: 1px solid #ddd;
}
.time-title h3 {
    color: var(--ink);
    font-family: var(--display);
    font-size: 22px;
    margin: 0 0 5px;
}
.time-title p {
    color: var(--ink-soft);
    font-size: 14px;
    margin: 0 0 20px;
}
.time-inputs {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 20px;
}
.time-inputs .form-group {
    min-width: 0;
}
.jadwal-ulangan .form-group {
    margin-bottom: 20px;
}

.jadwal-ulangan .form-group label {
    display: block;
    color: var(--ink);
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 9px;
}
.jadwal-ulangan input {
    width: 100%;
    height: 52px;
    box-sizing: border-box;

    border: var(--bd);
    border-radius: 12px;

    background: var(--cream);
    color: var(--ink);

    padding: 14px 16px;

    font-family: var(--ui);
    font-size: 15px;

    outline: none;
}
.jadwal-ulangan input:focus {
    border-color: var(--yellow-deep);
    box-shadow: 4px 4px 0 var(--yellow);
}
.jadwal-ulangan input[type="date"],
.jadwal-ulangan input[type="time"] {
    height: auto;
    min-height: 52px;
    min-width: 0;
    max-width: 100%;
}
.jadwal-ulangan input[type="date"]::-webkit-datetime-edit,
.jadwal-ulangan input[type="time"]::-webkit-datetime-edit {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
    overflow: hidden;
}
.duration-group {
    padding: 25px 0;
    border-top: 1px solid #ddd;
}
.duration-input {
    display: flex;
    align-items: center;
    max-width: 350px;
}
.duration-input input {
    border-radius: 12px 0 0 12px;
}
.duration-input span {
    height: 52px;
    box-sizing: border-box;

    display: flex;
    align-items: center;

    padding: 0 18px;

    background: var(--ink);
    color: var(--paper);

    border: var(--bd);
    border-left: none;

    border-radius: 0 12px 12px 0;

    font-size: 14px;
    font-weight: 700;
}
.duration-group small {
    display: block;
    margin-top: 8px;
    color: var(--ink-soft);
    font-size: 13px;
}
.status-section {
    display: flex;
    justify-content: space-between;
    align-items: center;

    padding: 25px 0;

    border-top: 1px solid #ddd;
}
.status-section h3 {
    color: var(--ink);
    font-family: var(--display);
    font-size: 22px;
    margin: 0 0 5px;
}
.status-section p {
    color: var(--ink-soft);
    font-size: 14px;
    margin: 0;
}
.switch {
    position: relative;
    width: 58px;
    height: 32px;
    flex-shrink: 0;
}
.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.slider {
    position: absolute;
    inset: 0;

    cursor: pointer;

    background: #ccc;

    border: 2px solid var(--line);
    border-radius: 30px;

    transition: .2s;
}
.slider::before {
    content: "";

    position: absolute;

    width: 24px;
    height: 24px;

    left: 2px;
    top: 2px;

    background: var(--paper);

    border-radius: 50%;

    transition: .2s;
}
.switch input:checked + .slider {
    background: var(--yellow);
}
.switch input:checked + .slider::before {
    transform: translateX(26px);
    background: var(--ink);
}
.kode-ruang-blok {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    flex-shrink: 0;
    min-width: 0;
    max-width: 100%;
}
.kode-ruang-blok input {
    width: 170px;
    max-width: 100%;
    box-sizing: border-box;
    letter-spacing: .14em;
    font-weight: 700;
}
.mini-btn {
    height: 40px;
    padding: 0 14px;
    border: var(--bd);
    border-radius: 10px;
    background: var(--yellow);
    color: var(--ink);
    font-family: var(--display);
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    transition: translate .15s, box-shadow .15s;
}
.mini-btn:hover {
    translate: -1px -1px;
    box-shadow: 3px 3px 0 var(--line);
}
.mini-btn:active {
    translate: 0 0;
    box-shadow: none;
}
.mini-btn--link {
    display: inline-flex;
    align-items: center;
    text-decoration: none;
}
.kkm-blok {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}
.kkm-blok input {
    width: 110px;
}
.kkm-blok span {
    font-size: 13px;
    font-weight: 700;
    color: var(--ink-soft);
    white-space: nowrap;
}
.jadwal-form-card .form-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 15px;

    margin-top: 10px;
    padding-top: 25px;

    border-top: 1px solid #ddd;
}
.jadwal-form-card .cancel-btn {
    color: var(--ink);
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    padding: 13px 20px;
}
.jadwal-form-card .save-btn {
    border: var(--bd);
    border-radius: 12px;

    background: var(--yellow);
    color: var(--ink);

    padding: 14px 22px;

    font-family: var(--ui);
    font-size: 15px;
    font-weight: 800;

    cursor: pointer;

    box-shadow: 4px 4px 0 var(--line);

    transition: .2s ease;
}
.jadwal-form-card .save-btn:hover {
    transform: translate(-2px, -2px);
    box-shadow: 6px 6px 0 var(--line);
}
@media (max-width:900px) {

    .jadwal-header {
        flex-direction: column;
    }

    .jadwal-info {
        grid-template-columns: 1fr;
    }

    .time-inputs {
        grid-template-columns: minmax(0, 1fr);
        gap: 0;
    }

    .jadwal-form-card {
        padding: 25px;
    }

    .jadwal-ulangan input[type="date"],
    .jadwal-ulangan input[type="time"] {
        padding: 12px 8px;
    }

    .jadwal-ulangan input[type="date"]::-webkit-calendar-picker-indicator,
    .jadwal-ulangan input[type="time"]::-webkit-calendar-picker-indicator {
        display: none;
    }
}
@media (max-width: 600px) {

    .jadwal-header h1 {
        font-size: 45px;
        letter-spacing: -2px;
    }

    .jadwal-form-card .form-footer {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .jadwal-form-card .save-btn,
    .jadwal-form-card .cancel-btn {
        text-align: center;
    }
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
</style>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Jadwal · Ujianku</title>
    <link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
    <link rel="stylesheet" href="assets/css/topbar-guru.css?v=2">
    <style>.jadwal-ulangan{padding-top:28px;min-height:calc(100dvh - 60px);box-sizing:border-box}</style>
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
    <?php $gtop_sorot = 'jadwal'; include __DIR__ . '/topbar-guru.php'; ?>
    <section class="jadwal-ulangan">

    <div class="jadwal-header">

        <div>
            <p class="eyebrow">Fitur Guru</p>

            <h1>Atur Jadwal</h1>

            <p>
                Tentukan kapan ulangan dibuka, ditutup,
                dan berapa lama siswa dapat mengerjakannya.
            </p>
        </div>

        <div class="jadwal-header-aksi">

            <a
                href="#"
                id="btnPreviewUjian"
                class="btn-back"
                target="_blank"
                rel="noopener"
                title="Lihat ujian seperti siswa (tanpa menyimpan jawaban)">
                Preview Ujian ↗
            </a>

            <a href="guru.php" class="btn-back">
                ← Kembali
            </a>

        </div>

    </div>

    <div class="jadwal-info">

        <div class="info-item">
            <span>Nama Ulangan</span>
            <strong>Ulangan Harian</strong>
        </div>

        <div class="info-item">
            <span>Mata Pelajaran</span>
            <strong>Sejarah</strong>
        </div>
    </div>

    <div class="jadwal-form-card">

        <div class="form-card-top">

            <div class="question-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
            </div>

            <div>
                <span>Pengaturan Waktu</span>
                <h2>Jadwal Ulangan</h2>
            </div>

        </div>

        <div class="time-section">

            <div class="time-title">
                <h3>Waktu Mulai</h3>

                <p>
                    Ulangan mulai dapat dikerjakan siswa
                    pada waktu yang ditentukan.
                </p>
            </div>

            <div class="time-inputs">

                <div class="form-group">

                    <label for="tanggalMulai">
                        Tanggal Mulai
                    </label>

                    <input
                        type="date"
                        id="tanggalMulai"
                    >

                </div>

                <div class="form-group">

                    <label for="jamMulai">
                        Jam Mulai
                    </label>

                    <input
                        type="time"
                        id="jamMulai"
                    >

                </div>

            </div>

        </div>

        <div class="time-section">

            <div class="time-title">

                <h3>Waktu Selesai</h3>

                <p>
                    Setelah waktu ini, siswa tidak dapat
                    memulai ulangan lagi.
                </p>

            </div>

            <div class="time-inputs">

                <div class="form-group">

                    <label for="tanggalSelesai">
                        Tanggal Selesai
                    </label>

                    <input
                        type="date"
                        id="tanggalSelesai"
                    >

                </div>


                <div class="form-group">

                    <label for="jamSelesai">
                        Jam Selesai
                    </label>

                    <input
                        type="time"
                        id="jamSelesai"
                    >

                </div>

            </div>

        </div>

        <div class="form-group duration-group">
    <label for="durasi">Durasi Pengerjaan</label>

    <div class="duration-input">
        <input
            type="number"
            id="durasi"
            placeholder="Otomatis dihitung"
            min="1"
        >
        <span>Menit</span>
    </div>

    <small>
        Otomatis dihitung dari waktu mulai sampai waktu selesai.
        Bisa diubah manual bila perlu, misal jendela ujian 1 jam
        tapi durasi pengerjaan 45 menit.
    </small>
</div>

        <div class="form-group duration-group">

            <label for="maksPelanggaran">
                Batas Pelanggaran Anti-Curang
            </label>

            <div class="duration-input">

                <input
                    type="number"
                    id="maksPelanggaran"
                    placeholder="Contoh: 5"
                    min="1"
                    max="100"
                >

                <span>Kali</span>

            </div>

            <small>
                Tiap pelanggaran (pindah jendela, salin teks, screenshot, buka DevTools)
                memberi siswa peringatan. Setelah mencapai batas ini, ujian otomatis selesai.
                Isi 1-100, misalnya 5.
            </small>

        </div>

        <div class="status-section">

            <div>

                <h3>KKM Kelulusan</h3>

                <p>
                    Batas nilai minimum kelulusan. Nilai siswa dibandingkan
                    dengan KKM ini untuk menentukan status Lulus / Tidak Lulus.
                </p>

            </div>

            <div class="kkm-blok">

                <input
                    type="number"
                    id="kkm"
                    placeholder="75"
                    min="0"
                    max="100"
                    aria-label="KKM kelulusan"
                >

                <span>0-100</span>

            </div>

        </div>

        <div class="status-section">

            <div>

                <h3>Mode Game (Quizizz)</h3>

                <p>
                    Satu soal per layar dengan timer, poin kecepatan, streak,
                    power-up, dan leaderboard antar siswa.
                    Saat aktif, nilai ujian dihitung dari poin game.
                </p>

            </div>

            <label class="switch">

                <input
                    type="checkbox"
                    id="modeGame"
                >

                <span class="slider"></span>

            </label>

        </div>

        <div class="status-section">

            <div>

                <h3>Buka Pembahasan</h3>

                <p>
                    Siswa bisa membuka cek pembahasan (soal, jawaban
                    mereka, dan kunci) di halaman hasil.
                    Jika mati, siswa hanya melihat nilai tanpa rincian soal.
                </p>

            </div>

            <label class="switch">

                <input
                    type="checkbox"
                    id="bukaPembahasan"
                >

                <span class="slider"></span>

            </label>

        </div>

        <div class="status-section">

            <div>

                <h3>Acak Urutan Soal</h3>

                <p>
                    Urutan soal diacak berbeda tiap siswa (anti-contek).
                    Saat aktif, opsi jawaban ikut teracak juga.
                </p>

            </div>

            <label class="switch">

                <input
                    type="checkbox"
                    id="acakSoal"
                >

                <span class="slider"></span>

            </label>

        </div>

        <div class="status-section">

            <div>

                <h3>Acak Opsi Jawaban</h3>

                <p>
                    Hanya urutan pilihan jawaban (A, B, C, ...) yang diacak
                    per siswa; nomor soal tetap. Bisa aktif tanpa acak soal.
                </p>

            </div>

            <label class="switch">

                <input
                    type="checkbox"
                    id="acakOpsi"
                >

                <span class="slider"></span>

            </label>

        </div>

        <div class="status-section">

            <div>

                <h3>Kode Ruang</h3>

                <p>
                    Isi kode (angka) lalu simpan agar ujian ini masuk mode
                    ruang kelas: siswa hanya bisa masuk lewat PIN sesi yang
                    kamu buka. Kosongkan lalu simpan untuk mematikan.
                </p>

            </div>

            <div class="kode-ruang-blok">

                <input
                    type="text"
                    id="kodeRuang"
                    inputmode="numeric"
                    maxlength="8"
                    autocomplete="off"
                    placeholder="cth: 835192"
                    aria-label="Kode ruang"
                >

                <button
                    type="button"
                    class="mini-btn"
                    id="acakKodeBtn"
                >
                    Acak Kode
                </button>

                <button
                    type="button"
                    class="mini-btn"
                    id="salinKodeBtn"
                >
                    Salin
                </button>

                <a
                    class="mini-btn mini-btn--link"
                    href="ruang.php?ulanganid=<?php echo (int) $_GET['ulanganid']; ?>"
                    target="_blank"
                    rel="noopener"
                >
                    Buka Ruang Kelas &#8599;
                </a>

            </div>

        </div>

        <div class="status-section">

            <div>

                <h3>Status Ulangan</h3>

                <p>
                    Aktifkan ulangan jika jadwal sudah siap.
                </p>

            </div>

            <label class="switch">

                <input
                    type="checkbox"
                    id="statusUlangan"
                >

                <span class="slider"></span>

            </label>

        </div>

        <div class="form-footer">

            <a href="#" class="cancel-btn">
                Batal
            </a>

            <button
                type="button"
                class="save-btn"
            >
                Simpan Jadwal →
            </button>

        </div>

    </div>

</section>
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
<script src="login.js"></script>
<script src="assets/js/notifikasi.js"></script>
<script src="jaadwal_ulangan.js?v=2"></script>
</body>
</html>