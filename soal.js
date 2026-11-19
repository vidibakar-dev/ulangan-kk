document.addEventListener("DOMContentLoaded", async () => {

    const tombolSimpan = document.querySelector(".save-btn");

    if (tombolSimpan) {
        tombolSimpan.addEventListener("click", simpanSoal);
    }

    pasangFotoSoal();

    const tombolMatchingTambah =
        document.getElementById("matchingTambah");
    if (tombolMatchingTambah) {
        tombolMatchingTambah.addEventListener("click", () => tambahBarisMatching());
    }

    const tombolUrutkanTambah =
        document.getElementById("urutkanTambah");
    if (tombolUrutkanTambah) {
        tombolUrutkanTambah.addEventListener("click", () => tambahBarisUrutkan());
    }

    // Cek apakah halaman sedang membuka mode edit
    const soalid = getSoalId();

    if (soalid) {
        await muatSoalUntukEdit(soalid);
    }
});


let sedangUploadFoto = false;


async function unggahFoto(file) {

    if (file.size > 5 * 1024 * 1024) {
        throw new Error("Ukuran foto maksimal 5 MB.");
    }

    const inputFoto = document.getElementById("fotoSoal");

    sedangUploadFoto = true;
    if (inputFoto) inputFoto.disabled = true;

    try {

        const formData = new FormData();
        formData.append("file", file);

        const res = await fetch("api/upload.php", {
            method: "POST",
            body: formData
        });

        const hasil = await res.json();

        if (!hasil.ok) {
            throw new Error(hasil.pesan);
        }

        tampilkanFoto(hasil.url);

    } finally {
        sedangUploadFoto = false;
        if (inputFoto) inputFoto.disabled = false;
    }
}


function pasangFotoSoal() {

    const inputFoto = document.getElementById("fotoSoal");

    if (inputFoto) {

        inputFoto.addEventListener("change", async () => {

            const file = inputFoto.files && inputFoto.files[0];

            if (!file) {
                return;
            }

            try {
                await unggahFoto(file);
            } catch (error) {
                Notifikasi.gagal("Gagal mengunggah foto:\n" + error.message);
                inputFoto.value = "";
            }
        });
    }

    const tombolHapusFoto = document.getElementById("fotoHapus");

    if (tombolHapusFoto) {
        tombolHapusFoto.addEventListener("click", () => {
            document.getElementById("fotoSoal").value = "";
            tampilkanFoto("");
        });
    }

    // Ctrl+V: tempel gambar langsung dari clipboard (screenshot / copy gambar).
    document.addEventListener("paste", async (event) => {

        const itemFoto = event.clipboardData && Array.from(
            event.clipboardData.items || []
        ).find(item => item.type && item.type.indexOf("image/") === 0);

        if (!itemFoto) {
            return;
        }

        const file = itemFoto.getAsFile();

        if (!file || sedangUploadFoto) {
            return;
        }

        event.preventDefault();

        try {
            await unggahFoto(file);
        } catch (error) {
            Notifikasi.gagal("Gagal menempel foto:\n" + error.message);
        }
    });
}


function tampilkanFoto(url) {

    const inputGambar = document.getElementById("gambarSoal");
    const preview = document.getElementById("fotoPreview");
    const gambar = document.getElementById("fotoPreviewImg");

    if (!inputGambar || !preview || !gambar) {
        return;
    }

    inputGambar.value = url || "";

    if (url) {
        gambar.src = url;
        preview.hidden = false;
    } else {
        gambar.removeAttribute("src");
        preview.hidden = true;
    }
}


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
    const formIsian = document.getElementById("formIsian");
    const formBS = document.getElementById("formBS");
    const formMatching = document.getElementById("formMatching");
    const formUrutkan = document.getElementById("formUrutkan");

    const semuaTombol =
        document.querySelectorAll(".jenis-btn");

    semuaTombol.forEach(btn => {
        btn.classList.remove("active");
    });

    if (tombol) {
        tombol.classList.add("active");
    }

    [formPG, formEssay, formIsian, formBS, formMatching, formUrutkan].forEach(f => {
        if (f) f.classList.add("hidden");
    });

    if (jenis === "pg" || jenis === "kompleks") {

        formPG.classList.remove("hidden");
        aturKunciGanda(jenis === "kompleks");

    } else if (jenis === "isian") {

        formIsian.classList.remove("hidden");

    } else if (jenis === "bs") {

        formBS.classList.remove("hidden");

    } else if (jenis === "matching") {

        formMatching.classList.remove("hidden");

        const daftar = document.getElementById("matchingDaftar");
        if (daftar && !daftar.children.length) {
            tambahBarisMatching();
            tambahBarisMatching();
        }

    } else if (jenis === "urutkan") {

        formUrutkan.classList.remove("hidden");

        const daftar = document.getElementById("urutkanDaftar");
        if (daftar && !daftar.children.length) {
            tambahBarisUrutkan();
            tambahBarisUrutkan();
        }

    } else {

        formEssay.classList.remove("hidden");
    }

    window.JENIS_SOAL = jenis;
}


// ---- baris form matching / urutkan ----

function tambahBarisMatching(kiri, kanan) {

    const daftar = document.getElementById("matchingDaftar");
    if (!daftar) return null;

    if (daftar.children.length >= 6) {
        Notifikasi.peringatan("Matching maksimal 6 pasangan.");
        return null;
    }

    const baris = document.createElement("div");
    baris.className = "pasangan-baris";

    const label = document.createElement("span");
    label.textContent = String(daftar.children.length + 1);

    const inputKiri = document.createElement("input");
    inputKiri.type = "text";
    inputKiri.className = "pasangan-kiri";
    inputKiri.placeholder = "Kiri";
    inputKiri.maxLength = 300;
    inputKiri.value = kiri || "";

    const inputKanan = document.createElement("input");
    inputKanan.type = "text";
    inputKanan.className = "pasangan-kanan";
    inputKanan.placeholder = "Kanan";
    inputKanan.maxLength = 300;
    inputKanan.value = kanan || "";

    const hapus = document.createElement("button");
    hapus.type = "button";
    hapus.className = "pasangan-hapus";
    hapus.textContent = "✕";
    hapus.setAttribute("aria-label", "Hapus pasangan");
    hapus.addEventListener("click", () => {
        if (daftar.children.length <= 2) {
            Notifikasi.peringatan("Matching butuh minimal 2 pasangan.");
            return;
        }
        baris.remove();
        [...daftar.children].forEach((b, i) => {
            const s = b.querySelector("span");
            if (s) s.textContent = String(i + 1);
        });
    });

    baris.append(label, inputKiri, inputKanan, hapus);
    daftar.appendChild(baris);
    return baris;
}


function tambahBarisUrutkan(teks) {

    const daftar = document.getElementById("urutkanDaftar");
    if (!daftar) return null;

    if (daftar.children.length >= 8) {
        Notifikasi.peringatan("Urutkan maksimal 8 item.");
        return null;
    }

    const baris = document.createElement("div");
    baris.className = "pasangan-baris";

    const label = document.createElement("span");
    label.textContent = String(daftar.children.length + 1);

    const input = document.createElement("input");
    input.type = "text";
    input.className = "urutkan-item";
    input.placeholder = "Item urutan";
    input.maxLength = 300;
    input.value = teks || "";

    const hapus = document.createElement("button");
    hapus.type = "button";
    hapus.className = "pasangan-hapus";
    hapus.textContent = "✕";
    hapus.setAttribute("aria-label", "Hapus item");
    hapus.addEventListener("click", () => {
        if (daftar.children.length <= 2) {
            Notifikasi.peringatan("Urutkan butuh minimal 2 item.");
            return;
        }
        baris.remove();
        [...daftar.children].forEach((b, i) => {
            const s = b.querySelector("span");
            if (s) s.textContent = String(i + 1);
        });
    });

    baris.append(label, input, hapus);
    daftar.appendChild(baris);
    return baris;
}


// baca isi form matching -> { pertanyaan, jawaban:[{kiri,kanan}] } atau null.
function bacaMatching() {

    const pertanyaan =
        document.getElementById("pertanyaanMatching").value.trim();

    if (!pertanyaan) {
        Notifikasi.peringatan("Pertanyaan matching belum diisi.");
        document.getElementById("pertanyaanMatching").focus();
        return null;
    }

    const baris =
        [...document.querySelectorAll("#matchingDaftar .pasangan-baris")];

    const jawaban = [];

    for (const b of baris) {
        const kiri = b.querySelector(".pasangan-kiri").value.trim();
        const kanan = b.querySelector(".pasangan-kanan").value.trim();
        if (kiri === "" && kanan === "") continue;
        if (kiri === "" || kanan === "") {
            Notifikasi.peringatan("Setiap pasangan harus terisi kiri dan kanan.");
            return null;
        }
        jawaban.push({ kiri, kanan });
    }

    if (jawaban.length < 2) {
        Notifikasi.peringatan("Matching butuh minimal 2 pasangan terisi.");
        return null;
    }

    return { pertanyaan, jawaban };
}


// baca isi form urutkan -> { pertanyaan, jawaban:[teks...] } atau null.
function bacaUrutkan() {

    const pertanyaan =
        document.getElementById("pertanyaanUrutkan").value.trim();

    if (!pertanyaan) {
        Notifikasi.peringatan("Pertanyaan urutkan belum diisi.");
        document.getElementById("pertanyaanUrutkan").focus();
        return null;
    }

    const baris =
        [...document.querySelectorAll("#urutkanDaftar .pasangan-baris")];

    const jawaban = [];

    for (const b of baris) {
        const teks = b.querySelector(".urutkan-item").value.trim();
        if (teks === "") continue;
        jawaban.push(teks);
    }

    if (jawaban.length < 2) {
        Notifikasi.peringatan("Urutkan butuh minimal 2 item terisi.");
        return null;
    }

    return { pertanyaan, jawaban };
}


// Kompleks memakai form PG yang sama, tapi kunci bisa banyak (checkbox).
function aturKunciGanda(ganda) {

    const badge = document.getElementById("badgePG");
    const judul = document.getElementById("judulPG");
    const hint = document.getElementById("hintPG");

    if (badge) badge.textContent = ganda ? "KM" : "PG";
    if (judul) judul.textContent = ganda ? "Pilihan Ganda Kompleks" : "Pilihan Ganda";
    if (hint) hint.textContent = ganda
        ? "Centang minimal 2 jawaban yang benar. Nilai penuh hanya jika pilihan persis sama."
        : "Pilih lingkaran di sebelah kanan untuk menentukan jawaban yang benar.";

    document.querySelectorAll("#formPG .answer-input input[name='jawaban-benar'], #formPG .answer-input input[name='jawaban-benar-km']").forEach(input => {
        input.type = ganda ? "checkbox" : "radio";
        input.name = ganda ? "jawaban-benar-km" : "jawaban-benar";
        input.checked = false;
    });
}


// isi 4 opsi A-D + centang kunci yang tersimpan (radio/checkbox aktif).
function isiOpsiPG(jawaban) {

    const inputPilihan =
        document.querySelectorAll(
            "#formPG .answer-input input[type='text']"
        );

    (jawaban || []).forEach(j => {

        const index =
            String(j.pilihan || "").charCodeAt(0) - 65;

        if (index < 0 || index > 3) return;

        if (inputPilihan[index]) {
            inputPilihan[index].value =
                j.isi_jawaban || "";
        }

        if (j.benar) {
            const kunci = document.querySelector(
                `#formPG .answer-input input[name='jawaban-benar'][value='${j.pilihan}'],` +
                ` #formPG .answer-input input[name='jawaban-benar-km'][value='${j.pilihan}']`
            );
            if (kunci) kunci.checked = true;
        }
    });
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
            Notifikasi.gagal("Soal tidak ditemukan.");
            return;
        }

        const tombolPG =
            document.querySelector(
                ".jenis-btn[onclick*=\"'pg'\"]"
            );

        const tombolKompleks =
            document.querySelector(
                ".jenis-btn[onclick*=\"'kompleks'\"]"
            );

        const tombolIsian =
            document.querySelector(
                ".jenis-btn[onclick*=\"'isian'\"]"
            );

        const tombolBS =
            document.querySelector(
                ".jenis-btn[onclick*=\"'bs'\"]"
            );

        const tombolEssay =
            document.querySelector(
                ".jenis-btn[onclick*=\"'essay'\"]"
            );

        const tombolMatching =
            document.querySelector(
                ".jenis-btn[onclick*=\"'matching'\"]"
            );

        const tombolUrutkan =
            document.querySelector(
                ".jenis-btn[onclick*=\"'urutkan'\"]"
            );


        if (soal.tipe_soal === "kompleks") {

            pilihJenis("kompleks", tombolKompleks);

            document.getElementById(
                "pertanyaanPG"
            ).value = soal.pertanyaan;

            isiOpsiPG(jawaban);

        } else if (soal.tipe_soal === "isian") {

            pilihJenis("isian", tombolIsian);

            document.getElementById(
                "pertanyaanIsian"
            ).value = soal.pertanyaan;

            document.getElementById(
                "jawabanIsian"
            ).value = jawaban
                .filter(j => j.benar)
                .map(j => j.isi_jawaban)
                .join("\n");

        } else if (soal.tipe_soal === "bs") {

            pilihJenis("bs", tombolBS);

            document.getElementById(
                "pertanyaanBS"
            ).value = soal.pertanyaan;

            const kunci = jawaban.find(j => j.benar);

            if (kunci) {
                const radio = document.querySelector(
                    `input[name='kunci-bs'][value='${kunci.pilihan}']`
                );
                if (radio) radio.checked = true;
            }

        } else if (soal.tipe_soal === "essay") {

            pilihJenis("essay", tombolEssay);

            document.getElementById(
                "pertanyaanEssay"
            ).value = soal.pertanyaan;

        } else if (soal.tipe_soal === "matching") {

            pilihJenis("matching", tombolMatching);

            document.getElementById(
                "pertanyaanMatching"
            ).value = soal.pertanyaan;

            const daftarM =
                document.getElementById("matchingDaftar");
            daftarM.innerHTML = "";

            (jawaban || []).forEach(j => {
                let d = null;
                try { d = JSON.parse(j.isi_jawaban || ""); } catch (e) { d = null; }
                tambahBarisMatching(
                    d && d.k != null ? String(d.k) : "",
                    d && d.b != null ? String(d.b) : ""
                );
            });

        } else if (soal.tipe_soal === "urutkan") {

            pilihJenis("urutkan", tombolUrutkan);

            document.getElementById(
                "pertanyaanUrutkan"
            ).value = soal.pertanyaan;

            const daftarU =
                document.getElementById("urutkanDaftar");
            daftarU.innerHTML = "";

            const urut = [...(jawaban || [])].sort(
                (a, b) => (Number(a.pilihan) || 0) - (Number(b.pilihan) || 0)
            );

            urut.forEach(j => tambahBarisUrutkan(j.isi_jawaban || ""));

        } else {

            pilihJenis("pg", tombolPG);

            document.getElementById(
                "pertanyaanPG"
            ).value = soal.pertanyaan;

            isiOpsiPG(jawaban);
        }

            tampilkanFoto(soal.gambar || "");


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

        Notifikasi.gagal(
            "Gagal memuat soal:\n" +
            error.message
        );
    }
}


let sedangSimpanSoal = false;

// true kalau soal sudah berhasil disimpan (halaman akan pindah ke kelola_soal).
// dipakai supaya tombol tetap terkunci setelah sukses: klik ulang di jeda
// sebelum redirect tidak lagi membuat baris soal baru (soal jadi berulang).
let sudahSimpanSukses = false;


async function simpanSoal() {

    // anti klik ganda: tiap klik bikin baris soal baru -> soal terduplikat
    // (bug: satu soal muncul berkali-kali saat dikerjakan siswa).
    if (sedangSimpanSoal || sudahSimpanSukses) {
        return;
    }

    // jangan simpan saat foto masih diunggah: nilai gambar belum terisi,
    // kalau diteruskan soal tersimpan tanpa gambar.
    if (sedangUploadFoto) {
        Notifikasi.peringatan("Tunggu foto selesai diunggah dulu, ya.");
        return;
    }

    const tombolSimpanSoal = document.querySelector(".save-btn");
    const teksTombolSimpan = tombolSimpanSoal ? tombolSimpanSoal.textContent : "";

    sedangSimpanSoal = true;
    sudahSimpanSukses = false;

    if (tombolSimpanSoal) {
        tombolSimpanSoal.disabled = true;
        tombolSimpanSoal.textContent = "Menyimpan...";
    }

    try {

        const ulanganid =
            getUlanganId();

        const soalid =
            getSoalId();


        if (!ulanganid) {

            Notifikasi.gagal("ID ulangan tidak ditemukan.");
            return;
        }


        const formPG =
            document.getElementById("formPG");

        const tipeSoal =
            window.JENIS_SOAL ||
            (formPG.classList.contains("hidden")
                ? "essay"
                : "pilihan ganda");


        if (soalid) {

            await updateSoal(
                soalid,
                tipeSoal
            );

            return;
        }


        if (tipeSoal === "isian") {

            await simpanIsianBaru(
                Number(ulanganid),
                null
            );

            return;
        }


        if (tipeSoal === "bs") {

            await simpanBSBaru(
                Number(ulanganid),
                null
            );

            return;
        }


        if (tipeSoal === "kompleks") {

            await simpanPGBaru(
                Number(ulanganid),
                null,
                true
            );

            return;
        }


        if (tipeSoal === "matching") {

            const isi = bacaMatching();
            if (!isi) return;

            await kirimSoal({
                ulanganid: Number(ulanganid),
                tipe_soal: "matching",
                pertanyaan: isi.pertanyaan,
                jawaban: isi.jawaban
            });

            selesaiSimpanSoal("Soal matching berhasil disimpan!");
            return;
        }


        if (tipeSoal === "urutkan") {

            const isi = bacaUrutkan();
            if (!isi) return;

            await kirimSoal({
                ulanganid: Number(ulanganid),
                tipe_soal: "urutkan",
                pertanyaan: isi.pertanyaan,
                jawaban: isi.jawaban
            });

            selesaiSimpanSoal("Soal urutkan berhasil disimpan!");
            return;
        }


        if (tipeSoal === "pilihan ganda") {

            await simpanPGBaru(
                Number(ulanganid),
                null,
                false
            );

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

                Notifikasi.peringatan(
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


            sudahSimpanSukses = true;

            Notifikasi.sukses(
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

        Notifikasi.gagal(
            "Gagal menyimpan soal:\n" +
            (error.message ||
                "Terjadi kesalahan.")
        );
    } finally {

        // kalau simpan sukses, biarkan tombol terkunci (halaman segera pindah).
        // kalau gagal / batal karena validasi, buka kunci supaya bisa coba lagi.
        if (!sudahSimpanSukses) {
            sedangSimpanSoal = false;

            if (tombolSimpanSoal) {
                tombolSimpanSoal.disabled = false;
                tombolSimpanSoal.textContent = teksTombolSimpan;
            }
        }
    }
}



async function updateSoal(
    soalid,
    tipeSoal
) {


    if (tipeSoal === "kompleks") {

        await simpanPGBaru(
            getUlanganId(),
            soalid,
            true
        );

        return;
    }


    if (tipeSoal === "isian") {

        await simpanIsianBaru(
            getUlanganId(),
            soalid
        );

        return;
    }


    if (tipeSoal === "bs") {

        await simpanBSBaru(
            getUlanganId(),
            soalid
        );

        return;
    }


    if (tipeSoal === "matching") {

        const isi = bacaMatching();
        if (!isi) return;

        await kirimSoal({
            soalid: Number(soalid),
            ulanganid: Number(getUlanganId()),
            tipe_soal: "matching",
            pertanyaan: isi.pertanyaan,
            jawaban: isi.jawaban
        });

        selesaiSimpanSoal("Soal matching berhasil diperbarui!");
        return;
    }


    if (tipeSoal === "urutkan") {

        const isi = bacaUrutkan();
        if (!isi) return;

        await kirimSoal({
            soalid: Number(soalid),
            ulanganid: Number(getUlanganId()),
            tipe_soal: "urutkan",
            pertanyaan: isi.pertanyaan,
            jawaban: isi.jawaban
        });

        selesaiSimpanSoal("Soal urutkan berhasil diperbarui!");
        return;
    }


    if (tipeSoal === "essay") {

        const pertanyaan =
            document
                .getElementById("pertanyaanEssay")
                .value
                .trim();


        if (!pertanyaan) {

            Notifikasi.peringatan(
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


        sudahSimpanSukses = true;

        Notifikasi.sukses(
            "Soal essay berhasil diperbarui!"
        );


        const ulanganid =
            getUlanganId();

            window.location.href =
                `kelola_soal.php?ulanganid=${ulanganid}`;

            return;
        }


    // sisa di bawah ini: update PG — serahkan ke simpanPGBaru.

    await simpanPGBaru(
        getUlanganId(),
        soalid,
        false
    );
}

async function kirimSoal(beban) {

    const inputGambar = document.getElementById("gambarSoal");

    if (inputGambar) {
        beban.gambar = inputGambar.value;
    }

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


function selesaiSimpanSoal(pesan) {

    sudahSimpanSukses = true;

    Notifikasi.sukses(pesan);

    const ulanganid = getUlanganId();

    window.location.href =
        `kelola_soal.php?ulanganid=${ulanganid}`;
}


// baca 4 opsi A-D + kunci yang dicentang (radio PG / checkbox kompleks).
function bacaOpsiPG(kompleks) {

    const pertanyaan =
        document.getElementById("pertanyaanPG").value.trim();

    if (!pertanyaan) {
        Notifikasi.peringatan("Pertanyaan belum diisi.");
        document.getElementById("pertanyaanPG").focus();
        return null;
    }

    const inputPilihan =
        document.querySelectorAll("#formPG .answer-input input[type='text']");

    const Huruf = ["A", "B", "C", "D"];

    const daftar = [];

    for (let i = 0; i < inputPilihan.length && i < Huruf.length; i++) {

        const isi = inputPilihan[i].value.trim();

        if (!isi) {
            Notifikasi.peringatan(`Pilihan ${Huruf[i]} belum diisi.`);
            inputPilihan[i].focus();
            return null;
        }

        daftar.push({ pilihan: Huruf[i], isi_jawaban: isi });
    }

    const namaKunci = kompleks ? "jawaban-benar-km" : "jawaban-benar";

    const terpilih = Array.prototype.map.call(
        document.querySelectorAll(`#formPG input[name='${namaKunci}']:checked`),
        el => el.value
    );

    if (!terpilih.length) {
        Notifikasi.peringatan("Pilih jawaban yang benar terlebih dahulu.");
        return null;
    }

    if (kompleks && terpilih.length < 2) {
        Notifikasi.peringatan("Kompleks butuh minimal 2 jawaban benar.");
        return null;
    }

    if (!kompleks && terpilih.length !== 1) {
        Notifikasi.peringatan("Pilihan ganda hanya boleh 1 jawaban benar.");
        return null;
    }

    return {
        pertanyaan,
        jawaban: daftar.map(item => ({
            pilihan: item.pilihan,
            isi_jawaban: item.isi_jawaban,
            benar: terpilih.indexOf(item.pilihan) >= 0
        }))
    };
}


async function simpanPGBaru(ulanganid, soalid, kompleks) {

    const data = bacaOpsiPG(kompleks);

    if (!data) return;

    const tipe = kompleks ? "kompleks" : "pilihan ganda";

    await kirimSoal({
        soalid: soalid ? Number(soalid) : 0,
        ulanganid: Number(ulanganid),
        tipe_soal: tipe,
        pertanyaan: data.pertanyaan,
        jawaban: data.jawaban
    });

    selesaiSimpanSoal(
        soalid
            ? `Soal ${tipe} berhasil diperbarui!`
            : `Soal ${tipe} berhasil disimpan!`
    );
}


async function simpanIsianBaru(ulanganid, soalid) {

    const pertanyaan =
        document.getElementById("pertanyaanIsian").value.trim();

    if (!pertanyaan) {
        Notifikasi.peringatan("Pertanyaan belum diisi.");
        document.getElementById("pertanyaanIsian").focus();
        return;
    }

    const baris =
        document.getElementById("jawabanIsian").value
            .split("\n")
            .map(s => s.trim())
            .filter(s => s !== "")
            .slice(0, 10);

    if (!baris.length) {
        Notifikasi.peringatan("Isi minimal 1 jawaban yang diterima.");
        document.getElementById("jawabanIsian").focus();
        return;
    }

    await kirimSoal({
        soalid: soalid ? Number(soalid) : 0,
        ulanganid: Number(ulanganid),
        tipe_soal: "isian",
        pertanyaan: pertanyaan,
        jawaban: baris.map(isi => ({ isi_jawaban: isi }))
    });

    selesaiSimpanSoal(
        soalid
            ? "Soal isian berhasil diperbarui!"
            : "Soal isian berhasil disimpan!"
    );
}


async function simpanBSBaru(ulanganid, soalid) {

    const pertanyaan =
        document.getElementById("pertanyaanBS").value.trim();

    if (!pertanyaan) {
        Notifikasi.peringatan("Pernyataan belum diisi.");
        document.getElementById("pertanyaanBS").focus();
        return;
    }

    const kunciEl =
        document.querySelector("input[name='kunci-bs']:checked");

    if (!kunciEl || (kunciEl.value !== "B" && kunciEl.value !== "S")) {
        Notifikasi.peringatan("Pilih kunci: Benar atau Salah.");
        return;
    }

    await kirimSoal({
        soalid: soalid ? Number(soalid) : 0,
        ulanganid: Number(ulanganid),
        tipe_soal: "bs",
        pertanyaan: pertanyaan,
        kunci: kunciEl.value === "B" ? "Benar" : "Salah"
    });

    selesaiSimpanSoal(
        soalid
            ? "Soal benar-salah berhasil diperbarui!"
            : "Soal benar-salah berhasil disimpan!"
    );
}