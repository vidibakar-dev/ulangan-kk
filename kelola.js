document.addEventListener("DOMContentLoaded", async () => {
    await tampilkanDataUlangan();
    await tampilkanSoal();
});

function getUlanganId() {
    const params = new URLSearchParams(window.location.search);
    return params.get("ulanganid");
}


async function tampilkanDataUlangan() {
    try {
        const ulanganid = getUlanganId();

        if (!ulanganid) {
            alert("ID ulangan tidak ditemukan.");
            return;
        }

        const res = await fetch(`api/kelola.php?aksi=info&ulanganid=${ulanganid}`);
        const hasil = await res.json();

        if (!hasil.ok) {
            console.error("Gagal mengambil data ulangan:", hasil.pesan);
            throw new Error(hasil.pesan);
        }

        const data = hasil.data;

        const infoNama = document.querySelector(".ujian-info > div:nth-child(1) h2");

        if (infoNama) {
            infoNama.textContent = data.nama_ujian;
        }

        const infoMapel = document.querySelector(".ujian-info > div:nth-child(2) h2");

        if (infoMapel) {
            infoMapel.textContent =
                data.nama_mapel || "-";
        }
    }

    catch (error) {
        console.error("Error:", error);
    }
}

async function tampilkanSoal() {

    const soalList = document.getElementById("soal-List");

    if (!soalList) {
        console.error("Elemen #soalList tidak ditemukan.");
        return;
    }

    try {

        const ulanganid = getUlanganId();

        if (!ulanganid) {
            soalList.innerHTML = `
                <div class="soal-card">
                    <h3>ID ulangan tidak ditemukan.</h3>
                </div>
            `;
            return;
        }

        const resSoal = await fetch(`api/kelola.php?aksi=daftar&ulanganid=${ulanganid}`);
        const hasilSoal = await resSoal.json();

        if (!hasilSoal.ok) {
            console.error("Gagal mengambil soal:", hasilSoal.pesan);
            throw new Error(hasilSoal.pesan);
        }

        const soal = hasilSoal.soal;
        const semuaJawaban = hasilSoal.jawaban;


        /* ---------------------------------------------
           KALAU BELUM ADA SOAL
        --------------------------------------------- */

        if (!soal || soal.length === 0) {

            soalList.innerHTML = `
                <div class="soal-card">
                    <h3>Belum ada soal.</h3>
                    <p>
                        Silakan tambahkan soal terlebih dahulu.
                    </p>
                </div>
            `;

            updateJumlahSoal(0);

            return;
        }

        soalList.innerHTML = "";


        soal.forEach((item) => {

            const nomor = String(item.nomor_soal).padStart(2, "0");

            const tipe = String(item.tipe_soal).toLowerCase();

            const card = document.createElement("div");

            card.className = "soal-card";


            /* =========================================
               PILIHAN GANDA
            ========================================= */

            if (tipe === "pilihan ganda") {

                const jawabanSoal = semuaJawaban.filter(
                    jawaban => jawaban.soalid === item.soalid
                );


                let pilihanHTML = "";

                jawabanSoal.forEach((jawaban) => {

                    const classBenar =
                        jawaban.benar ? "correct" : "";


                    pilihanHTML += `
                        <div class="option ${classBenar}">

                            <span>
                                ${escapeHTML(jawaban.pilihan)}
                            </span>

                            ${escapeHTML(jawaban.isi_jawaban)}

                            ${
                                jawaban.benar
                                ? "<b>✓</b>"
                                : ""
                            }

                        </div>
                    `;
                });


                card.innerHTML = `

                    <div class="soal-top">

                        <div class="soal-number">
                            ${nomor}
                        </div>

                        <span class="soal-type">
                            Pilihan Ganda
                        </span>

                    </div>


                    <h3>
                        ${escapeHTML(item.pertanyaan)}
                    </h3>


                    <div class="options">
                        ${pilihanHTML}
                    </div>


                    <div class="soal-footer">

                        <button
                            class="edit-btn"
                            onclick="editSoal(${item.soalid})">

                            ✎ Edit

                        </button>


                        <button
                            class="delete-btn"
                            onclick="hapusSoal(${item.soalid})">

                            Hapus

                        </button>

                    </div>

                `;
            }

            else if (tipe === "essay") {

                card.innerHTML = `

                    <div class="soal-top">

                        <div class="soal-number">
                            ${nomor}
                        </div>

                        <span class="soal-type essay">
                            Essay
                        </span>

                    </div>


                    <h3>
                        ${escapeHTML(item.pertanyaan)}
                    </h3>


                    <div class="essay-answer">

                        Jawaban essay akan diperiksa oleh guru.

                    </div>


                    <div class="soal-footer">

                        <button
                            class="edit-btn"
                            onclick="editSoal(${item.soalid})">

                            ✎ Edit

                        </button>


                        <button
                            class="delete-btn"
                            onclick="hapusSoal(${item.soalid})">

                            Hapus

                        </button>

                    </div>

                `;
            }


            soalList.appendChild(card);

        });

        updateJumlahSoal(soal.length);

    }

    catch (error) {

        console.error(
            "Gagal menampilkan soal:",
            error
        );

        soalList.innerHTML = `

            <div class="soal-card">

                <h3>
                    Gagal memuat soal.
                </h3>

                <p>
                    ${escapeHTML(error.message)}
                </p>

            </div>

        `;
    }
}

function updateJumlahSoal(jumlah) {

    const jumlahSoal =
        document.querySelector(
            ".ujian-info > div:nth-child(3) h2"
        );

    if (jumlahSoal) {

        jumlahSoal.textContent =
            `${jumlah} Soal`;

    }
}

function tambahSoal() {

    const ulanganid = getUlanganId();

    if (!ulanganid) {
        alert("ID ulangan tidak ditemukan.");
        return;
    }

    window.location.href =
        `soal_pgesy.php?ulanganid=${ulanganid}`;
}

async function hapusSoal(soalid) {

    const yakin = confirm(
        "Yakin ingin menghapus soal ini?"
    );

    if (!yakin) {
        return;
    }


    try {

        const resHapus = await fetch("api/kelola.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `aksi=hapus&soalid=${soalid}`,
        });
        const hasilHapus = await resHapus.json();

        if (!hasilHapus.ok) {
            console.error(
                "Gagal menghapus soal:",
                hasilHapus.pesan
            );

            throw new Error(hasilHapus.pesan);
        }


        alert("Soal berhasil dihapus.");

        await tampilkanSoal();

    }

    catch (error) {

        console.error(
            "Gagal menghapus soal:",
            error
        );

        alert(
            "Gagal menghapus soal:\n" +
            error.message
        );
    }
}

function editSoal(soalid) {

    const ulanganid = getUlanganId();

    window.location.href =
        `soal_pgesy.php?ulanganid=${ulanganid}&soalid=${soalid}`;
}

function escapeHTML(teks) {

    if (teks === null || teks === undefined) {
        return "";
    }

    const div = document.createElement("div");

    div.textContent = String(teks);

    return div.innerHTML;
}

function aturJadwal() {
    const ulanganid = getUlanganId();

    if (!ulanganid) {
        alert("ID ulangan tidak ditemukan.");
        return;
    }

    window.location.href =
        `jadwal_ulangan.php?ulanganid=${ulanganid}`;
}