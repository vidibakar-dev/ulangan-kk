<?php
require_once __DIR__ . '/sesi.php';
// session hanya dibaca di halaman ini: tutup kunci file agar request lain tidak antre.
session_write_close();
if (empty($_SESSION['userid']) || (($_SESSION['peran'] ?? '')) !== 'guru') {
  header('Location: login-guru.php');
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
.buat-ulangan {
    width: 100%;
    max-width: 1400px;
    box-sizing: border-box;
    margin: 0 auto;
    padding: 40px var(--pad-x) 70px;
    font-family: var(--ui);
}
.ulangan-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 30px;
    margin-bottom: 35px;
}
.ulangan-header h1 {
    font-family: var(--display);
    color: var(--ink);
    font-size: clamp(42px, 6vw, 70px);
    line-height: .95;
    letter-spacing: -3px;
    margin: 0 0 15px;
}
.ulangan-header p {
    color: var(--ink-soft);
    font-size: 18px;
    line-height: 1.6;
    max-width: 650px;
}
.ulangan-header .eyebrow {
    color: var(--ink-soft);
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 8px;
}
.ulangan-form-card {
    background: var(--paper);
    border: var(--bd);
    border-radius: var(--radius);
    padding: 35px;
    box-shadow: 7px 8px 0 var(--line);
    overflow-x: hidden;
    overflow-x: clip;
}
.ulangan-form-card .form-card-top {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 35px;
}

.ulangan-form-card .form-card-top span {
    color: var(--ink-soft);
    font-size: 14px;
    font-weight: 600;
}
.ulangan-form-card .form-card-top h2 {
    color: var(--ink);
    font-family: var(--display);
    font-size: 28px;
    margin: 4px 0 0;
}
.question-badge {
    width: 55px;
    height: 55px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--yellow);
    color: var(--ink);

    border: var(--bd);
    border-radius: 14px;

    font-family: var(--display);
    font-size: 22px;
    font-weight: 800;
}
.buat-ulangan .form-group {
    margin-bottom: 25px;
}
.buat-ulangan .form-group label {
    display: block;
    color: var(--ink);
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 9px;
}
.buat-ulangan input,
.buat-ulangan select,
.buat-ulangan textarea {

    width: 100%;
    box-sizing: border-box;

    border: var(--bd);
    border-radius: 12px;

    background: var(--cream);
    color: var(--ink);

    padding: 14px 16px;

    font-family: var(--ui);
    font-size: 15px;

    outline: none;

    transition: .2s ease;
}
.buat-ulangan input {
    height: 52px;
}
.buat-ulangan input[type="datetime-local"],
.buat-ulangan input[type="date"],
.buat-ulangan input[type="time"] {
    height: auto;
    min-height: 52px;
    min-width: 0;
    max-width: 100%;
}
.buat-ulangan input[type="datetime-local"]::-webkit-datetime-edit,
.buat-ulangan input[type="date"]::-webkit-datetime-edit,
.buat-ulangan input[type="time"]::-webkit-datetime-edit {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
    overflow: hidden;
}
.buat-ulangan select {
    height: 52px;
    cursor: pointer;
}
.buat-ulangan textarea {
    resize: vertical;
    min-height: 110px;
}
.buat-ulangan input:focus,
.buat-ulangan select:focus,
.buat-ulangan textarea:focus {
    border-color: var(--yellow-deep);
    box-shadow: 4px 4px 0 var(--yellow);
}
.buat-ulangan .form-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 15px;

    margin-top: 35px;
    padding-top: 25px;

    border-top: 1px solid #ddd;
}
.buat-ulangan .cancel-btn {
    color: var(--ink);
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;

    padding: 13px 20px;
}
.buat-ulangan .save-btn {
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
.buat-ulangan .save-btn:hover {
    transform: translate(-2px, -2px);
    box-shadow: 6px 6px 0 var(--line);
}
@media (max-width: 700px) {

    .buat-ulangan {
        padding-top: 30px;
    }

    .ulangan-header {
        flex-direction: column;
    }

    .ulangan-header h1 {
        font-size: 45px;
        letter-spacing: -2px;
    }

    .ulangan-form-card {
        padding: 25px;
    }

    .buat-ulangan input[type="datetime-local"],
    .buat-ulangan input[type="date"],
    .buat-ulangan input[type="time"] {
        padding: 12px 8px;
    }

    .buat-ulangan input[type="datetime-local"]::-webkit-calendar-picker-indicator,
    .buat-ulangan input[type="date"]::-webkit-calendar-picker-indicator,
    .buat-ulangan input[type="time"]::-webkit-calendar-picker-indicator {
        display: none;
    }
}

    .buat-ulangan .form-footer {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .buat-ulangan .save-btn,
    .buat-ulangan .cancel-btn {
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
    <title>Buat Ulangan · Ujianku</title>
    <link rel="stylesheet" href="assets/css/notifikasi.css?v=2">
    <link rel="stylesheet" href="assets/css/topbar-guru.css">
    <style>.buat-ulangan{padding-top:28px;min-height:calc(100dvh - 60px);box-sizing:border-box}</style>
<link rel="icon" href="assets/img/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/img/icon-180.png">
<link rel="manifest" href="manifest.json">
<script src="assets/js/tema.js?v=3v=3"></script>
<link rel="stylesheet" href="assets/css/tema.css?v=7v=7">
<link rel="stylesheet" href="assets/css/quiziz.css?v=13">
<link rel="stylesheet" href="assets/css/tema-natural.css?v=15v=15">
<link rel="stylesheet" href="assets/css/tema-gelap.css?v=20">
</head>
<body>
    <?php include __DIR__ . '/topbar-guru.php'; ?>
    <section class="buat-ulangan">

    <div class="ulangan-header">
        <div>
            <p class="eyebrow">Fitur Guru</p>

            <h1>Buat Ulangan</h1>

            <p>
                Buat ulangan baru dan tentukan informasi dasar
                sebelum menyusun soal.
            </p>
        </div>

        <a href="kelola_soal.php" class="btn-back">
            ← Kembali
        </a>
    </div>

    <div class="ulangan-form-card">

        <div class="form-card-top">

            <div class="question-badge">
                U
            </div>

            <div>
                <span>Ulangan Baru</span>
                <h2>Informasi Ulangan</h2>
            </div>

        </div>

        <div class="form-group">

            <label for="namaUlangan">
                Nama Ulangan
            </label>

            <input
                type="text"
                id="namaUlangan"
                placeholder="Contoh: Ulangan Harian Bab 1"
            >

        </div>

        <div class="form-group">

            <label for="mapel">
                Mata Pelajaran
            </label>

            <select id="mapel" required>
                <option value="">Memuat mata pelajaran...</option>
            </select>

        </div>

        <div class="form-group">
    <label for="tanggalMulai">Tanggal Dimulai</label>
    <input type="datetime-local" id="tanggalMulai">
</div>

<div class="form-group">
    <label for="tanggalSelesai">Tanggal Selesai</label>
    <input type="datetime-local" id="tanggalSelesai">
</div>

<div class="form-group">
    <label for="durasi">Durasi Ulangan</label>
    <input
        type="number"
        id="durasi"
        placeholder="Otomatis dihitung"
        min="1"
    >
    <small>
        Otomatis dihitung dari waktu mulai sampai selesai (menit).
        Bisa diubah manual bila perlu, misal jendela ujian 1 jam
        tapi durasi pengerjaan 45 menit.
    </small>
</div>

        <div class="form-group">

            <label for="kelas">
                Kelas
            </label>

            <select id="kelas" name="kelas">

                <option value="">
                    Pilih kelas
                </option>

                <?php
                // 10/11/12 x RPL/TITL/TKJ/DKV/MP/BR — dibuat sekali di sini
                // supaya tidak ada kelas yang kelewat saat menambah jurusan baru.
                $kelasTingkat = ['10' => 'Kelas 10 (X)', '11' => 'Kelas 11 (XI)', '12' => 'Kelas 12 (XII)'];
                $kelasJurusan = ['RPL', 'TITL', 'TKJ', 'DKV', 'MP', 'BR'];
                foreach ($kelasTingkat as $angka => $label) {
                    foreach ($kelasJurusan as $jurusan) {
                        $nilai = $angka . ' ' . $jurusan;
                        echo '<option value="' . htmlspecialchars($nilai, ENT_QUOTES) . '">'
                           . htmlspecialchars($label . ' — ' . $jurusan, ENT_QUOTES)
                           . "</option>\n";
                    }
                }
                ?>

            </select>

        </div>

        <div class="form-group">

            <label for="deskripsi">
                Deskripsi
            </label>

            <textarea
                id="deskripsi"
                rows="4"
                placeholder="Tambahkan deskripsi atau petunjuk untuk ulangan..."
            ></textarea>

        </div>

        <div class="form-footer">

            <a href="kelola_soal.php" class="cancel-btn">
                Batal
            </a>

            <button
                type="button"
                class="save-btn"
            >
                Buat Ulangan →
            </button>

        </div>

    </div>

</section>
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
<script src="login.js"></script>
<script src="assets/js/notifikasi.js"></script>
<script src="buat_ulangan.js?v=2"></script>
</body>
</html>