document.addEventListener("DOMContentLoaded", async () => {

    const tombolSimpan = document.querySelector(".save-btn");

    if (tombolSimpan) {
        tombolSimpan.addEventListener("click", simpanSoal);
    }

    // Cek apakah halaman sedang membuka mode edit
    const soalid = getSoalId();

    if (soalid) {
        await muatSoalUntukEdit(soalid);
    }
});


function getUlanganId() {
    const params = new URLSearchParams(window.location.search);
    return params.get("ulanganid");
}



function getSoalId() {
    const params = new URLSearchParams(window.location.search);
    return params.get("soalid");
}


function pilihJenis(jenis, tombol) {

    const formPG = document.getElementById("formPG");
    const formEssay = document.getElementById("formEssay");

    const semuaTombol =
        document.querySelectorAll(".jenis-btn");

    semuaTombol.forEach(btn => {
        btn.classList.remove("active");
    });

    if (tombol) {
        tombol.classList.add("active");
    }

    if (jenis === "pg") {

        formPG.classList.remove("hidden");
        formEssay.classList.add("hidden");

    } else {

        formPG.classList.add("hidden");
        formEssay.classList.remove("hidden");
    }
}


async function muatSoalUntukEdit(soalid) {

    try {

        const resAmbil = await fetch(`api/soal.php?aksi=ambil&soalid=${soalid}`);
        const hasilAmbil = await resAmbil.json();

        if (!hasilAmbil.ok) {
            throw new Error(hasilAmbil.pesan);
        }

        const soal = hasilAmbil.soal;
        const jawaban = hasilAmbil.jawaban;

        if (!soal) {
            alert("Soal tidak ditemukan.");
            return;
        }

        const tombolPG =
            document.querySelector(
                ".jenis-btn[onclick*=\"'pg'\"]"
            );

        const tombolEssay =
            document.querySelector(
                ".jenis-btn[onclick*=\"'essay'\"]"
            );


        if (soal.tipe_soal === "essay") {

            pilihJenis("essay", tombolEssay);

            document.getElementById(
                "pertanyaanEssay"
            ).value = soal.pertanyaan;

        } else {

            pilihJenis("pg", tombolPG);

            document.getElementById(
                "pertanyaanPG"
            ).value = soal.pertanyaan;


            const inputPilihan =
                document.querySelectorAll(
                    ".answer-input input[type='text']"
                );

            const radioJawaban =
                document.querySelectorAll(
                    "input[name='jawaban-benar']"
                );


            jawaban.forEach(j => {

                const index =
                    j.pilihan.charCodeAt(0) - 65;

                if (inputPilihan[index]) {
                    inputPilihan[index].value =
                        j.isi_jawaban;
                }

                if (j.benar && radioJawaban[index]) {
                    radioJawaban[index].checked = true;
                }
            });
        }



        const tombolSimpan =
            document.querySelector(".save-btn");

        if (tombolSimpan) {
            tombolSimpan.textContent =
                "Simpan Perubahan →";
        }



        const judul =
            document.querySelector(".form-header h1");

        if (judul) {
            judul.textContent = "Edit Soal";
        }


    } catch (error) {

        console.error(
            "Gagal memuat soal untuk edit:",
            error
        );

        alert(
            "Gagal memuat soal:\n" +
            error.message
        );
    }
}


async function simpanSoal() {

    try {

        const ulanganid =
            getUlanganId();

        const soalid =
            getSoalId();


        if (!ulanganid) {

            alert("ID ulangan tidak ditemukan.");
            return;
        }


        const formPG =
            document.getElementById("formPG");

        const tipeSoal =
            formPG.classList.contains("hidden")
                ? "essay"
                : "pilihan ganda";


        if (soalid) {

            await updateSoal(
                soalid,
                tipeSoal
            );

            return;
        }


        if (tipeSoal === "pilihan ganda") {

            const pertanyaanElement =
                document.getElementById(
                    "pertanyaanPG"
                );

            const pertanyaan =
                pertanyaanElement.value.trim();


            if (!pertanyaan) {

                alert(
                    "Pertanyaan belum diisi."
                );

                pertanyaanElement.focus();

                return;
            }


            const inputPilihan =
                document.querySelectorAll(
                    ".answer-input input[type='text']"
                );


            const pilihan =
                ["A", "B", "C", "D"];

            const daftarJawaban = [];


            for (
                let i = 0;
                i < inputPilihan.length;
                i++
            ) {

                const isi =
                    inputPilihan[i].value.trim();


                if (!isi) {

                    alert(
                        `Pilihan ${pilihan[i]} belum diisi.`
                    );

                    inputPilihan[i].focus();

                    return;
                }


                daftarJawaban.push({
                    pilihan: pilihan[i],
                    isi_jawaban: isi
                });
            }


            const radioBenar =
                document.querySelector(
                    "input[name='jawaban-benar']:checked"
                );


            if (!radioBenar) {

                alert(
                    "Pilih jawaban yang benar terlebih dahulu."
                );

                return;
            }


            const jawabanBenar =
                radioBenar.value;


            await kirimSoal({
                ulanganid: Number(ulanganid),
                tipe_soal: "pilihan ganda",
                pertanyaan: pertanyaan,
                jawaban: daftarJawaban.map(item => ({
                    pilihan: item.pilihan,
                    isi_jawaban: item.isi_jawaban,
                    benar: item.pilihan === jawabanBenar
                }))
            });


            alert(
                "Soal pilihan ganda berhasil disimpan!"
            );


            window.location.href =
                `kelola_soal.php?ulanganid=${ulanganid}`;

            return;
        }


        if (tipeSoal === "essay") {

            const pertanyaanElement =
                document.getElementById(
                    "pertanyaanEssay"
                );


            const pertanyaan =
                pertanyaanElement.value.trim();


            if (!pertanyaan) {

                alert(
                    "Pertanyaan essay belum diisi."
                );

                pertanyaanElement.focus();

                return;
            }


            await kirimSoal({
                ulanganid: Number(ulanganid),
                tipe_soal: "essay",
                pertanyaan: pertanyaan,
                jawaban: []
            });


            alert(
                "Soal essay berhasil disimpan!"
            );


            window.location.href =
                `kelola_soal.php?ulanganid=${ulanganid}`;

            return;
        }


    } catch (error) {

        console.error(
            "Terjadi kesalahan:",
            error
        );

        alert(
            "Gagal menyimpan soal:\n" +
            (error.message ||
                "Terjadi kesalahan.")
        );
    }
}



async function updateSoal(
    soalid,
    tipeSoal
) {


    if (tipeSoal === "essay") {

        const pertanyaan =
            document
                .getElementById("pertanyaanEssay")
                .value
                .trim();


        if (!pertanyaan) {

            alert(
                "Pertanyaan essay belum diisi."
            );

            return;
        }


        await kirimSoal({
            soalid: Number(soalid),
            ulanganid: Number(getUlanganId()),
            tipe_soal: "essay",
            pertanyaan: pertanyaan,
            jawaban: []
        });


        alert(
            "Soal essay berhasil diperbarui!"
        );


        const ulanganid =
            getUlanganId();

        window.location.href =
            `kelola_soal.php?ulanganid=${ulanganid}`;

        return;
    }



    const pertanyaan =
        document
            .getElementById("pertanyaanPG")
            .value
            .trim();


    if (!pertanyaan) {

        alert(
            "Pertanyaan belum diisi."
        );

        return;
    }


    const inputPilihan =
        document.querySelectorAll(
            ".answer-input input[type='text']"
        );


    const radioBenar =
        document.querySelector(
            "input[name='jawaban-benar']:checked"
        );


    if (!radioBenar) {

        alert(
            "Pilih jawaban yang benar terlebih dahulu."
        );

        return;
    }


    const pilihan =
        ["A", "B", "C", "D"];


    const dataJawaban = [];


    for (
        let i = 0;
        i < inputPilihan.length;
        i++
    ) {

        const isi =
            inputPilihan[i].value.trim();


        if (!isi) {

            alert(
                `Pilihan ${pilihan[i]} belum diisi.`
            );

            inputPilihan[i].focus();

            return;
        }


        dataJawaban.push({
            pilihan:
                pilihan[i],

            isi_jawaban:
                isi,

            benar:
                pilihan[i] ===
                radioBenar.value
        });
    }




    await kirimSoal({
        soalid: Number(soalid),
        ulanganid: Number(getUlanganId()),
        tipe_soal: "pilihan ganda",
        pertanyaan: pertanyaan,
        jawaban: dataJawaban
    });


    alert(
        "Soal pilihan ganda berhasil diperbarui!"
    );


    const ulanganid =
        getUlanganId();

    window.location.href =
        `kelola_soal.php?ulanganid=${ulanganid}`;
}

async function kirimSoal(beban) {
    const res = await fetch("api/soal.php?aksi=simpan", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(beban),
    });
    const hasil = await res.json();
    if (!hasil.ok) {
        throw new Error(hasil.pesan);
    }
    return hasil;
}