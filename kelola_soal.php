<?php
if (empty($_GET['ulanganid'])) {
  $tujuan = 'kelola_soal';
  include __DIR__ . '/pilih_ulangan.php';
  exit;
}
?>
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

    max-width: 650px;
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
}
.soal-actions button {
    border: var(--bd);
    border-radius: 12px;

    padding: 12px 17px;

    font-family: var(--ui);
    font-size: 14px;
    font-weight: 700;

    cursor: pointer;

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
.soal-actions button:hover {
    transform: translate(2px, 2px);
    box-shadow: 2px 2px 0 var(--line);
}
.soal-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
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
@media (max-width: 850px) {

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

    .soal-actions button {
        width: 100%;
    }
}

</style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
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

        
            <button class="btn-primary">
                <a href="buat_ulangan.php" style="text-decoration: none; color: inherit;">
                    + Buat ulangan baru
                </a>
            </button>

            <button type="button" class="jadwal-btn" onclick="aturJadwal()">
    Atur Jadwal →
</button>

        </div>

    </section>

    <section class="soal-list" id="soal-List">
        <!--soal dari supabase akan muncul di sini-->

    </section>

</main>
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
<script src="login.js"></script>
<script src="kelola.js"></script>
</body>
</html>