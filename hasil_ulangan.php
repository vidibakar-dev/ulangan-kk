<?php
if (empty($_GET['ulanganid'])) {
  $tujuan = 'hasil_ulangan';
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


.hasil-ulangan {
    width: 100%;
    max-width: 1400px;
    box-sizing: border-box;
    margin: 0 auto;
    padding: 40px var(--pad-x) 70px;
    font-family: var(--ui);
}


/* HEADER */

.hasil-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 30px;
    margin-bottom: 30px;
}

.hasil-header .eyebrow {
    color: var(--ink-soft);
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 8px;
}

.hasil-header h1 {
    font-family: var(--display);
    color: var(--ink);
    font-size: clamp(42px, 6vw, 70px);
    line-height: .95;
    letter-spacing: -3px;
    margin: 0 0 15px;
}

.hasil-header p {
    color: var(--ink-soft);
    font-size: 18px;
    line-height: 1.6;
    max-width: 650px;
}


/* =========================
   INFO
========================= */

.hasil-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 35px;
}

.hasil-info-item {
    background: var(--yellow);
    border: var(--bd);
    border-radius: 15px;
    padding: 20px;
}

.hasil-info-item span {
    display: block;
    color: var(--ink-soft);
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 6px;
}

.hasil-info-item strong {
    color: var(--ink);
    font-family: var(--display);
    font-size: 20px;
}


/* =========================
   TOOLBAR
========================= */

.hasil-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 25px;
    margin-bottom: 20px;
}

.hasil-toolbar h2 {
    font-family: var(--display);
    color: var(--ink);
    font-size: 30px;
    margin: 0 0 5px;
}

.hasil-toolbar p {
    color: var(--ink-soft);
    margin: 0;
    font-size: 15px;
}


/* FILTER */

.hasil-filter {
    display: flex;
    align-items: center;
    gap: 10px;
}

.hasil-filter label {
    color: var(--ink);
    font-size: 14px;
    font-weight: 700;
}

.hasil-filter select {
    height: 45px;
    padding: 0 35px 0 14px;

    border: var(--bd);
    border-radius: 10px;

    background: var(--paper);
    color: var(--ink);

    font-family: var(--ui);
    font-size: 14px;
    font-weight: 600;

    cursor: pointer;
}


/* =========================
   TABLE
========================= */

.hasil-table-wrapper {
    width: 100%;
    overflow-x: auto;

    border: var(--bd);
    border-radius: var(--radius);

    background: var(--paper);

    box-shadow: 7px 8px 0 var(--line);
}

.hasil-table {
    width: 100%;
    min-width: 800px;
    border-collapse: collapse;
}


/* HEADER TABLE */

.hasil-table thead {
    background: var(--ink);
    color: var(--paper);
}

.hasil-table th {
    padding: 18px 16px;

    text-align: left;

    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}


/* BODY */

.hasil-table td {
    padding: 18px 16px;

    border-bottom: 1px solid #ddd;

    color: var(--ink-soft);
    font-size: 14px;
}

.hasil-table tbody tr:last-child td {
    border-bottom: none;
}

.hasil-table tbody tr:hover {
    background: var(--cream);
}


/* NAMA */

.hasil-table .nama-siswa {
    color: var(--ink);
    font-weight: 700;
}


/* BENAR */

.hasil-table .benar {
    color: var(--green);
    font-weight: 800;
}


/* SALAH */

.hasil-table .salah {
    color: #C62828;
    font-weight: 800;
}


/* NILAI */

.hasil-table .nilai {
    color: var(--ink);
    font-family: var(--display);
    font-size: 20px;
    font-weight: 800;
}


/* =========================
   STATUS
========================= */

.status {
    display: inline-flex;
    align-items: center;

    padding: 7px 11px;

    border-radius: 20px;

    font-size: 12px;
    font-weight: 800;
}

.status.selesai {
    background: #DDF5E6;
    color: var(--green);
}

.status.belum {
    background: #eee;
    color: var(--ink-soft);
}


/* =========================
   SUMMARY
========================= */

.hasil-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;

    margin-top: 30px;
}

.summary-card {
    background: var(--ink);

    border: var(--bd);
    border-radius: 15px;

    padding: 22px 25px;

    box-shadow: 5px 6px 0 var(--line);
}

.summary-card span {
    display: block;

    color: var(--paper);

    font-size: 14px;
    margin-bottom: 8px;
}

.summary-card strong {
    color: var(--yellow);

    font-family: var(--display);

    font-size: 38px;
    line-height: 1;
}


/* =========================
   RESPONSIVE
========================= */

@media (max-width: 800px) {

    .hasil-header {
        flex-direction: column;
    }

    .hasil-info {
        grid-template-columns: 1fr;
    }

    .hasil-toolbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .hasil-summary {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 600px) {

    .hasil-ulangan {
        padding-top: 30px;
    }

    .hasil-header h1 {
        font-size: 45px;
        letter-spacing: -2px;
    }

    .hasil-filter {
        width: 100%;
    }

    .hasil-filter select {
        flex: 1;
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
    <section class="hasil-ulangan">

    <!-- HEADER -->
    <div class="hasil-header">

        <div>
            <p class="eyebrow">Fitur Guru</p>

            <h1>Hasil Ulangan</h1>

            <p>
                Lihat hasil pengerjaan dan nilai siswa
                berdasarkan kelas.
            </p>
        </div>

        <a href="#" class="btn-back">
            ← Kembali
        </a>

    </div>


    <!-- INFO ULANGAN -->
    <div class="hasil-info">

        <div class="hasil-info-item">
            <span>Nama Ulangan</span>
            <strong id="namaUlangan">-</strong>
        </div>

        <div class="hasil-info-item">
            <span>Mata Pelajaran</span>
            <strong id="namaMapel">-</strong>
        </div>

    </div>

    <div class="hasil-toolbar">

        <div>
            <h2>Daftar Siswa</h2>

            <p>
                Hasil pengerjaan siswa pada ulangan ini.
            </p>
        </div>


        <div class="hasil-filter">

        </div>

    </div>

    <div class="hasil-table-wrapper">

        <table class="hasil-table">

            <thead>

                <tr>
                    <th>No</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Benar</th>
                    <th>Salah</th>
                    <th>Nilai</th>
                    <th>Status</th>
                </tr>

            </thead>


            <tbody id="hasil-List">

                <tr>

                    <td>01</td>

                    <td class="nama-siswa">
                        Andi Pratama
                    </td>

                    <td>XI RPL</td>

                    <td class="benar">
                        18
                    </td>

                    <td class="salah">
                        2
                    </td>

                    <td class="nilai">
                        90
                    </td>

                    <td>
                        <span class="status selesai">
                            Selesai
                        </span>
                    </td>

                </tr>


                <tr>

                    <td>02</td>

                    <td class="nama-siswa">
                        Siti Aulia
                    </td>

                    <td>XI RPL</td>

                    <td class="benar">
                        16
                    </td>

                    <td class="salah">
                        4
                    </td>

                    <td class="nilai">
                        80
                    </td>

                    <td>
                        <span class="status selesai">
                            Selesai
                        </span>
                    </td>

                </tr>


                <tr>

                    <td>03</td>

                    <td class="nama-siswa">
                        Rizky Ramadhan
                    </td>

                    <td>XI RPL</td>

                    <td class="benar">
                        14
                    </td>

                    <td class="salah">
                        6
                    </td>

                    <td class="nilai">
                        70
                    </td>

                    <td>
                        <span class="status selesai">
                            Selesai
                        </span>
                    </td>

                </tr>


                <tr>

                    <td>04</td>

                    <td class="nama-siswa">
                        Fajar Maulana
                    </td>

                    <td>XI RPL</td>

                    <td>—</td>

                    <td>—</td>

                    <td class="nilai">
                        —
                    </td>

                    <td>
                        <span class="status belum">
                            Belum Mengerjakan
                        </span>
                    </td>

                </tr>

            </tbody>

        </table>

    </div>

    <div class="hasil-summary">

        <div class="summary-card">

            <span>Total Siswa</span>

            <strong id="totalSiswa">0</strong>

        </div>

        <div class="summary-card">

            <span>Sudah Mengerjakan</span>

            <strong id="sudahMengerjakan">0</strong>

        </div>

        <div class="summary-card">

            <span>Belum Mengerjakan</span>

            <strong id="belumMengerjakan">0</strong>

        </div>

    </div>

    
</section>
</body>
</html>