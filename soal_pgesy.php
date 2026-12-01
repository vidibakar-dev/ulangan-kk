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
.form-soal {
    width: 100%;
    max-width: 1000px;
    box-sizing: border-box;

    margin: 0 auto;

    padding: 40px var(--pad-x) 70px;

    font-family: var(--ui);
}
.form-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;

    gap: 25px;

    margin-bottom: 35px;
}
.form-header .eyebrow {
    color: var(--ink-soft);

    font-size: 16px;
    font-weight: 600;

    margin: 0 0 8px;
}
.form-header h1 {
    font-family: var(--display);

    color: var(--ink);

    font-size: clamp(45px, 6vw, 65px);
    line-height: .95;

    letter-spacing: -3px;

    margin: 0 0 15px;
}
.form-header p:last-child {
    color: var(--ink-soft);

    font-size: 17px;

    margin: 0;
}
.form-card {
    background: var(--paper);

    border: var(--bd);
    border-radius: var(--radius);

    padding: 32px;

    box-shadow: 7px 8px 0 var(--line);
}
.form-card-top {
    display: flex;
    align-items: center;

    gap: 15px;

    padding-bottom: 25px;

    margin-bottom: 28px;

    border-bottom: 2px solid var(--line);
}
.question-badge {
    width: 55px;
    height: 55px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--yellow);

    border: var(--bd);
    border-radius: 13px;

    color: var(--ink);

    font-family: var(--display);

    font-size: 18px;
    font-weight: 800;
}
.form-card-top span {
    display: block;

    color: var(--ink-soft);

    font-size: 13px;
    font-weight: 600;

    margin-bottom: 4px;
}
.form-card-top h2 {
    font-family: var(--display);

    color: var(--ink);

    font-size: 24px;

    margin: 0;
}
.form-group {
    margin-bottom: 25px;
}
.form-group label {
    display: block;

    color: var(--ink);

    font-size: 15px;
    font-weight: 800;

    margin-bottom: 9px;
}
.form-group textarea,
.form-group input[type="text"],
.form-group input[type="number"] {

    width: 100%;

    box-sizing: border-box;

    background: var(--cream);

    color: var(--ink);

    border: 2px solid var(--line);
    border-radius: 11px;

    padding: 14px 16px;

    font-family: var(--ui);
    font-size: 15px;

    outline: none;

    transition: .2s ease;
}
.form-group textarea {
    resize: vertical;

    min-height: 130px;
}
.form-group textarea:focus,
.form-group input[type="text"]:focus,
.form-group input[type="number"]:focus {

    background: var(--paper);

    box-shadow: 4px 4px 0 var(--yellow);
}
.answer-list {
    display: flex;

    flex-direction: column;

    gap: 12px;
}
.answer-input {
    display: flex;

    align-items: center;

    gap: 10px;
}
.answer-input > span {

    width: 42px;
    height: 42px;

    flex-shrink: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    background: var(--ink);

    color: var(--yellow);

    border-radius: 9px;

    font-family: var(--display);

    font-weight: 800;
}
.answer-input input[type="text"] {
    flex: 1;
}
.answer-input input[type="radio"],
.answer-input input[type="checkbox"] {

    width: 20px;
    height: 20px;

    accent-color: var(--ink);

    cursor: pointer;
}
.form-group small {

    display: block;

    color: var(--ink-soft);

    font-size: 12px;

    margin-top: 9px;
}
.form-group input[type="file"] {
    display: block;

    width: 100%;

    font-family: var(--ui);
    font-size: 14px;

    color: var(--ink-soft);
}
.form-group input[type="file"]::file-selector-button {
    border: var(--bd);

    border-radius: 10px;

    background: var(--yellow);

    color: var(--ink);

    font-family: var(--ui);
    font-weight: 700;
    font-size: 13px;

    padding: 8px 14px;

    margin-right: 12px;

    cursor: pointer;
}
.foto-preview {
    display: flex;

    align-items: center;

    gap: 14px;

    margin-top: 12px;
}
.foto-preview[hidden] {
    display: none;
}
.foto-preview img {
    max-width: min(320px, 100%);

    max-height: 200px;

    border: var(--bd);

    border-radius: 12px;

    display: block;
}
.foto-hapus {
    border: var(--bd);

    border-radius: 10px;

    background: var(--paper);

    color: #B3261E;

    font-family: var(--ui);
    font-weight: 700;
    font-size: 13px;

    padding: 8px 14px;

    cursor: pointer;
}
.foto-hapus:hover {
    background: #FDECEA;
}
.form-row {
    display: grid;

    grid-template-columns: 180px;

    gap: 20px;
}
.form-footer {

    display: flex;

    justify-content: flex-end;

    align-items: center;

    gap: 12px;

    padding-top: 25px;

    margin-top: 5px;

    border-top: 1px solid #D5D5D5;
}
.cancel-btn,
.save-btn {

    border: var(--bd);
    border-radius: 11px;

    padding: 12px 18px;

    font-family: var(--ui);

    font-size: 14px;
    font-weight: 800;

    cursor: pointer;

    text-decoration: none;

    transition: transform .2s ease, box-shadow .2s ease;
}
.cancel-btn {

    background: var(--paper);

    color: var(--ink);
}
.save-btn {

    background: var(--ink);

    color: var(--yellow);

    box-shadow: 4px 4px 0 var(--line);
}
.cancel-btn:hover,
.save-btn:hover {

    transform: translate(2px, 2px);
}
.save-btn:hover {

    box-shadow: 2px 2px 0 var(--line);
}
.save-btn:disabled,
.save-btn:disabled:hover {

    opacity: .65;
    cursor: progress;
    transform: none;
    box-shadow: 4px 4px 0 var(--line);
}
@media (max-width:600px) {

    .form-soal {
        padding-top: 30px;
    }

    .form-header {
        align-items: flex-start;

        flex-direction: column;
    }

    .form-header h1 {
        font-size: 45px;

        letter-spacing: -2px;
    }

    .form-card {
        padding: 22px;
    }

    .answer-input > span {
        width: 36px;
        height: 36px;
    }

    .form-footer {
        flex-direction: column-reverse;

        align-items: stretch;
    }

    .cancel-btn,
    .save-btn {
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
.jenis-soal {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 10px;
}
.jenis-btn {
    padding: 13px 22px;
    border: var(--bd);
    border-radius: 12px;
    background: var(--paper);
    color: var(--ink);
    font-family: var(--ui);
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}
.jenis-btn:hover {
    transform: translateY(-2px);
}
.jenis-btn.active {
    background: var(--yellow);
    color: var(--ink);
    box-shadow: 4px 4px 0 var(--line);
}
.hidden {
    display: none;
}
#formEssay {
    margin-top: 25px;
}
#formPG {
    margin-top: 25px;
}
#formIsian {
    margin-top: 25px;
}
#formBS {
    margin-top: 25px;
}
#formMatching {
    margin-top: 25px;
}
#formUrutkan {
    margin-top: 25px;
}
.pasangan-daftar {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 12px;
}
.pasangan-baris {
    display: flex;
    align-items: center;
    gap: 10px;
}
.pasangan-baris > span {
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: var(--bd, 2px solid var(--ink, #141414));
    border-radius: 8px;
    font-weight: 800;
    background: var(--yellow, #FFD60A);
    color: var(--ink, #141414);
}
.pasangan-baris input {
    flex: 1;
    min-width: 0;
}
.pasangan-baris .pasangan-hapus {
    flex-shrink: 0;
    border: var(--bd, 2px solid var(--ink, #141414));
    background: #FDE2E1;
    color: #C0392B;
    border-radius: 8px;
    font-weight: 800;
    padding: 6px 10px;
    cursor: pointer;
}
.mini-btn {
    border: var(--bd, 2px solid var(--ink, #141414));
    background: var(--paper, #fff);
    color: var(--ink, #141414);
    border-radius: 8px;
    font-weight: 800;
    padding: 8px 14px;
    cursor: pointer;
}
.mini-btn:hover {
    background: var(--yellow, #FFD60A);
}
.hidden {
    display: none;
}
</style>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Soal · Ujianku</title>
    <link rel="stylesheet" href="assets/css/notifikasi.css?v=3">
    <link rel="stylesheet" href="assets/css/topbar-guru.css?v=2">
    <style>.form-soal{padding-top:28px;min-height:calc(100dvh - 60px);box-sizing:border-box}</style>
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
  <?php $gtop_sorot = 'soal'; include __DIR__ . '/topbar-guru.php'; ?>
  <section class="form-soal">

    <div class="form-header">
        <div>
            <p class="eyebrow">Susun Soal</p>
            <h1>Tambah Soal</h1>
            <p>Buat soal pilihan ganda atau essay untuk ulangan siswa.</p>
        </div>

        <?php $uid_back = (int) ($_GET['ulanganid'] ?? 0); ?>
        <a href="kelola_soal.php<?php echo $uid_back ? '?ulanganid=' . $uid_back : ''; ?>" class="btn-back">&larr; Kembali</a>
    </div>

    <div class="form-card">

        <div class="form-group">
            <label>Jenis Soal</label>

            <div class="jenis-soal">
                <button
                    type="button"
                    class="jenis-btn active"
                    onclick="pilihJenis('pg', this)">
                    Pilihan Ganda
                </button>

                <button
                    type="button"
                    class="jenis-btn"
                    onclick="pilihJenis('kompleks', this)">
                    Kompleks
                </button>

                <button
                    type="button"
                    class="jenis-btn"
                    onclick="pilihJenis('isian', this)">
                    Isian
                </button>

                <button
                    type="button"
                    class="jenis-btn"
                    onclick="pilihJenis('bs', this)">
                    Benar-Salah
                </button>

                <button
                    type="button"
                    class="jenis-btn"
                    onclick="pilihJenis('essay', this)">
                    Essay
                </button>

                <button
                    type="button"
                    class="jenis-btn"
                    onclick="pilihJenis('matching', this)">
                    Matching
                </button>

                <button
                    type="button"
                    class="jenis-btn"
                    onclick="pilihJenis('urutkan', this)">
                    Urutkan
                </button>
            </div>
        </div>

        <div class="form-group">
            <label for="fotoSoal">Foto Soal (opsional)</label>

            <input
                type="file"
                id="fotoSoal"
                accept="image/jpeg,image/png,image/webp,image/gif">

            <input type="hidden" id="gambarSoal" value="">

            <div class="foto-preview" id="fotoPreview" hidden>
                <img id="fotoPreviewImg" alt="Pratinjau foto soal">
                <button type="button" class="foto-hapus" id="fotoHapus">
                    Hapus Foto
                </button>
            </div>

            <small>
                Pilih file, atau tempel gambar langsung dengan
                Ctrl+V dari clipboard (screenshot / copy gambar).
                Maksimal 5 MB &mdash; format JPG, PNG, WebP, atau GIF.
            </small>
        </div>

        <div id="formPG">

            <div class="form-card-top">
                <div class="question-badge" id="badgePG">PG</div>

                <div>
                    <span>Jenis Soal</span>
                    <h2 id="judulPG">Pilihan Ganda</h2>
                </div>
            </div>

            <div class="form-group">
                <label for="pertanyaanPG">Pertanyaan</label>

                <textarea
                    id="pertanyaanPG"
                    rows="5"
                    placeholder="Tulis pertanyaan soal di sini...">
                </textarea>
            </div>

            <div class="form-group">

                <label>Pilihan Jawaban</label>

                <div class="answer-list">

                    <div class="answer-input">
                        <span>A</span>

                        <input
                            type="text"
                            placeholder="Masukkan pilihan A">

                        <input
                            type="radio"
                            name="jawaban-benar"
                            value="A"
                            title="Jawaban benar">
                    </div>

                    <div class="answer-input">
                        <span>B</span>

                        <input
                            type="text"
                            placeholder="Masukkan pilihan B">

                        <input
                            type="radio"
                            name="jawaban-benar"
                            value="B"
                            title="Jawaban benar">
                    </div>

                    <div class="answer-input">
                        <span>C</span>

                        <input
                            type="text"
                            placeholder="Masukkan pilihan C">

                        <input
                            type="radio"
                            name="jawaban-benar"
                            value="C"
                            title="Jawaban benar">
                    </div>

                    <div class="answer-input">
                        <span>D</span>

                        <input
                            type="text"
                            placeholder="Masukkan pilihan D">

                        <input
                            type="radio"
                            name="jawaban-benar"
                            value="D"
                            title="Jawaban benar">
                    </div>

                </div>

                <small id="hintPG">
                    Pilih lingkaran di sebelah kanan untuk menentukan
                    jawaban yang benar.
                </small>

            </div>

        </div>

        <div id="formIsian" class="hidden">

            <div class="form-card-top">
                <div class="question-badge">IS</div>

                <div>
                    <span>Jenis Soal</span>
                    <h2>Isian Singkat</h2>
                </div>
            </div>

            <div class="form-group">
                <label for="pertanyaanIsian">Pertanyaan</label>

                <textarea
                    id="pertanyaanIsian"
                    rows="5"
                    placeholder="Tulis pertanyaan soal di sini...">
                </textarea>
            </div>

            <div class="form-group">

                <label for="jawabanIsian">Jawaban yang diterima</label>

                <textarea
                    id="jawabanIsian"
                    rows="4"
                    placeholder="Satu jawaban per baris, misal:&#10;jakarta&#10;DKI Jakarta">
                </textarea>

                <small>
                    Satu jawaban benar per baris (maks 10).
                    Perbandingan tidak peka huruf besar/kecil dan spasi berlebih.
                </small>

            </div>

        </div>

        <div id="formBS" class="hidden">

            <div class="form-card-top">
                <div class="question-badge">BS</div>

                <div>
                    <span>Jenis Soal</span>
                    <h2>Benar-Salah</h2>
                </div>
            </div>

            <div class="form-group">
                <label for="pertanyaanBS">Pernyataan</label>

                <textarea
                    id="pertanyaanBS"
                    rows="5"
                    placeholder="Tulis pernyataan yang dinilai benar atau salah...">
                </textarea>
            </div>

            <div class="form-group">

                <label>Kunci jawaban</label>

                <div class="answer-list">

                    <div class="answer-input">
                        <span>B</span>

                        <input
                            type="text"
                            value="Benar"
                            disabled>

                        <input
                            type="radio"
                            name="kunci-bs"
                            value="B"
                            title="Jawaban benar">
                    </div>

                    <div class="answer-input">
                        <span>S</span>

                        <input
                            type="text"
                            value="Salah"
                            disabled>

                        <input
                            type="radio"
                            name="kunci-bs"
                            value="S"
                            title="Jawaban benar">
                    </div>

                </div>

            </div>

        </div>

        <div id="formEssay" class="hidden">

            <div class="form-card-top">
                <div class="question-badge">ES</div>

                <div>
                    <span>Jenis Soal</span>
                    <h2>Essay</h2>
                </div>
            </div>

            <div class="form-group">

                <label for="pertanyaanEssay">
                    Pertanyaan
                </label>

                <textarea
                    id="pertanyaanEssay"
                    rows="6"
                    placeholder="Tulis pertanyaan essay di sini...">
                </textarea>

            </div>

            <div class="form-group">

                <label for="petunjukEssay">
                    Petunjuk Jawaban
                </label>

                <textarea
                    id="petunjukEssay"
                    rows="4"
                    placeholder="Masukkan kunci atau poin-poin jawaban yang diharapkan...">
                </textarea>

                <small>
                    Petunjuk ini membantu guru saat memeriksa jawaban siswa.
                </small>

            </div>

        </div>

        <div id="formMatching" class="hidden">

            <div class="form-card-top">
                <div class="question-badge">MT</div>

                <div>
                    <span>Jenis Soal</span>
                    <h2>Matching</h2>
                </div>
            </div>

            <div class="form-group">
                <label for="pertanyaanMatching">Pertanyaan</label>

                <textarea
                    id="pertanyaanMatching"
                    rows="4"
                    placeholder="Tulis instruksi, misal: Cocokkan ibu kota dengan provinsinya...">
                </textarea>
            </div>

            <div class="form-group">

                <label>Pasangan (kiri dicocokkan dengan kanan)</label>

                <div id="matchingDaftar" class="pasangan-daftar"></div>

                <button type="button" class="mini-btn" id="matchingTambah">
                    + Tambah Pasangan
                </button>

                <small>
                    Minimal 2, maksimal 6 pasangan.
                    Urutan kolom kanan akan diacak otomatis untuk siswa.
                </small>

            </div>

        </div>

        <div id="formUrutkan" class="hidden">

            <div class="form-card-top">
                <div class="question-badge">UR</div>

                <div>
                    <span>Jenis Soal</span>
                    <h2>Urutkan</h2>
                </div>
            </div>

            <div class="form-group">
                <label for="pertanyaanUrutkan">Pertanyaan</label>

                <textarea
                    id="pertanyaanUrutkan"
                    rows="4"
                    placeholder="Tulis instruksi, misal: Urutkan tahapan berikut dari awal sampai akhir...">
                </textarea>
            </div>

            <div class="form-group">

                <label>Item (urutan ini = jawaban benar)</label>

                <div id="urutkanDaftar" class="pasangan-daftar"></div>

                <button type="button" class="mini-btn" id="urutkanTambah">
                    + Tambah Item
                </button>

                <small>
                    Minimal 2, maksimal 8 item.
                    Tampilan urutan untuk siswa diacak otomatis.
                </small>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label for="nilai">
                    Nilai Soal
                </label>

                <input
                    type="number"
                    id="nilai"
                    placeholder="Contoh: 5"
                    min="1">

            </div>

        </div>

        <div class="form-footer">

            <a href="kelola_soal.php<?php echo $uid_back ? '?ulanganid=' . $uid_back : ''; ?>" class="cancel-btn">
                Batal
            </a>

            <button
                type="button"
                class="save-btn">
                Simpan Soal →
            </button>

        </div>

    </div>

</section>  
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
<script src="login.js"></script>
<script src="assets/js/notifikasi.js"></script>
<script src="soal.js"></script>
</body>
</html>