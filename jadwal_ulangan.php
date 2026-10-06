<?php
if (empty($_GET['ulanganid'])) {
  $tujuan = 'jadwal_ulangan';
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
    max-width: 650px;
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
    grid-template-columns: 1fr 1fr;
    gap: 20px;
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
@media (max-width: 750px) {

    .jadwal-header {
        flex-direction: column;
    }

    .jadwal-info {
        grid-template-columns: 1fr;
    }

    .time-inputs {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .jadwal-form-card {
        padding: 25px;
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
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

        <a href="guru.php" class="btn-back">
            ← Kembali
        </a>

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
                ⏰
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

            <label for="durasi">
                Durasi Pengerjaan
            </label>

            <div class="duration-input">

                <input
                    type="number"
                    id="durasi"
                    placeholder="Contoh: 60"
                    min="1"
                >

                <span>Menit</span>

            </div>

            <small>
                Durasi dihitung sejak siswa mulai mengerjakan ulangan.
            </small>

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
<script src="jaadwal_ulangan.js"></script>
</body>
</html>