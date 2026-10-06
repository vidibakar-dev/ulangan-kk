<!DOCTYPE html>
<html lang="en">
<head>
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
.answer-input input[type="radio"] {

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

    transition: .2s ease;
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
@media (max-width: 650px) {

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
</style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
  <section class="form-soal">

    <div class="form-header">
        <div>
            <p class="eyebrow">Susun Soal</p>
            <h1>Tambah Soal</h1>
            <p>Buat soal pilihan ganda atau essay untuk ulangan siswa.</p>
        </div>

        <a href="#" class="btn-back" id="btnKembali">← Kembali</a>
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
                    onclick="pilihJenis('essay', this)">
                    Essay
                </button>
            </div>
        </div>

        <div id="formPG">

            <div class="form-card-top">
                <div class="question-badge">PG</div>

                <div>
                    <span>Jenis Soal</span>
                    <h2>Pilihan Ganda</h2>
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

                <small>
                    Pilih lingkaran di sebelah kanan untuk menentukan
                    jawaban yang benar.
                </small>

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

            <a href="#" class="cancel-btn">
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
<script src="soal.js"></script>
</body>
</html>