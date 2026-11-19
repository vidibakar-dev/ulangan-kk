document.addEventListener("DOMContentLoaded", async () => {
    await tampilkanDataUlangan();
    await tampilkanSoal();
    pasangImporCSV();
});

function getUlanganId() {
    const params = new URLSearchParams(window.location.search);
    return params.get("ulanganid");
}


async function tampilkanDataUlangan() {
    try {
        const ulanganid = getUlanganId();

        if (!ulanganid) {
            Notifikasi.gagal("ID ulangan tidak ditemukan.");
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

            const fotoHTML = item.gambar
                ? `<img class="soal-foto" src="${escapeHTML(String(item.gambar)).replace(/"/g, "&quot;")}" alt="Foto soal" loading="lazy">`
                : "";


            /* =========================================
               PILIHAN (ganda / kompleks / benar-salah)
            ========================================= */

            if (tipe === "pilihan ganda" || tipe === "kompleks" || tipe === "bs") {

                const labelTipe = tipe === "kompleks" ? "Kompleks"
                    : tipe === "bs" ? "Benar-Salah" : "Pilihan Ganda";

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
                            ${labelTipe}
                        </span>

                    </div>


                    <h3>
                        ${escapeHTML(item.pertanyaan)}
                    </h3>

                    ${fotoHTML}


                    <div class="options">
                        ${pilihanHTML}
                    </div>


                    <div class="soal-footer">

                        <button
                            class="edit-btn"
                            onclick="editSoal(${item.soalid})">

                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="width:14px;height:14px;vertical-align:-2px">
                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                            </svg>
                            Edit

                        </button>


                        <button
                            class="delete-btn"
                            onclick="hapusSoal(${item.soalid})">

                            Hapus

                        </button>

                    </div>

                `;
            }

            else if (tipe === "isian") {

                const diterima = semuaJawaban.filter(
                    jawaban => jawaban.soalid === item.soalid && jawaban.benar
                );

                card.innerHTML = `

                    <div class="soal-top">

                        <div class="soal-number">
                            ${nomor}
                        </div>

                        <span class="soal-type">
                            Isian
                        </span>

                    </div>


                    <h3>
                        ${escapeHTML(item.pertanyaan)}
                    </h3>

                    ${fotoHTML}


                    <div class="options">
                        ${diterima.map(j => `
                            <div class="option correct">
                                <span>=</span>
                                ${escapeHTML(j.isi_jawaban)}
                                <b>✓</b>
                            </div>
                        `).join("")}
                    </div>


                    <div class="soal-footer">

                        <button
                            class="edit-btn"
                            onclick="editSoal(${item.soalid})">

                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="width:14px;height:14px;vertical-align:-2px">
                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                            </svg>
                            Edit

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

                    ${fotoHTML}


                    <div class="essay-answer">

                        Jawaban essay akan diperiksa oleh guru.

                    </div>


                    <div class="soal-footer">

                        <button
                            class="edit-btn"
                            onclick="editSoal(${item.soalid})">

                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="width:14px;height:14px;vertical-align:-2px">
                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                            </svg>
                            Edit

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
        Notifikasi.gagal("ID ulangan tidak ditemukan.");
        return;
    }

    window.location.href =
        `soal_pgesy.php?ulanganid=${ulanganid}`;
}

async function hapusSoal(soalid) {

    const yakin = window.Notifikasi
        ? await Notifikasi.konfirmasi(
            "Yakin ingin menghapus soal ini?",
            { judul: "Hapus soal?", teksYa: "Ya, hapus" }
          )
        : confirm("Yakin ingin menghapus soal ini?");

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


        Notifikasi.sukses("Soal berhasil dihapus.");

        await tampilkanSoal();

    }

    catch (error) {

        console.error(
            "Gagal menghapus soal:",
            error
        );

        Notifikasi.gagal(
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
        Notifikasi.gagal("ID ulangan tidak ditemukan.");
        return;
    }

    window.location.href =
        `jadwal_ulangan.php?ulanganid=${ulanganid}`;
}
function hitungDurasi() {
    const tanggalMulai =
        document.getElementById("tanggalMulai")?.value ?? "";

    const jamMulai =
        document.getElementById("jamMulai")?.value ?? "";

    const tanggalSelesai =
        document.getElementById("tanggalSelesai")?.value ?? "";

    const jamSelesai =
        document.getElementById("jamSelesai")?.value ?? "";

    const inputDurasi = document.getElementById("durasi");

    if (!inputDurasi) return;

    if (!tanggalMulai || !jamMulai ||
        !tanggalSelesai || !jamSelesai) {
        inputDurasi.value = "";
        return;
    }

    const mulai = new Date(`${tanggalMulai}T${jamMulai}`);
    const selesai = new Date(`${tanggalSelesai}T${jamSelesai}`);

    const menit = (selesai.getTime() - mulai.getTime()) / 60000;

    inputDurasi.value =
        Number.isFinite(menit) && menit > 0 && Number.isInteger(menit)
            ? menit
            : "";
}

["tanggalMulai", "jamMulai", "tanggalSelesai", "jamSelesai"]
    .forEach((id) => {
        const elemen = document.getElementById(id);

        if (elemen) {
            elemen.addEventListener("input", hitungDurasi);
            elemen.addEventListener("change", hitungDurasi);
        }
    });

document.addEventListener("DOMContentLoaded", hitungDurasi);

// ==========================================
// IMPOR SOAL DARI CSV
// ==========================================

// ======================================================
// PEMBACA WORD (.docx) → CSV SOAL
// Docx adalah arsip zip; dibaca langsung di browser
// memakai DecompressionStream bawaan, tanpa pustaka.
// ======================================================

async function bacaDocxXml(berkas) {
    const buf = new Uint8Array(await berkas.arrayBuffer());
    const dv = new DataView(buf.buffer);

    // cari End Of Central Directory (EOCD) dari belakang
    let eocd = -1;
    for (let i = buf.length - 22; i >= 0; i--) {
        if (dv.getUint32(i, true) === 0x06054b50) { eocd = i; break; }
    }
    if (eocd < 0) throw new Error("bukan arsip zip");

    const jumlah = dv.getUint16(eocd + 10, true);
    const ofsCd = dv.getUint32(eocd + 16, true);
    const td = new TextDecoder();

    // telusuri central directory, cari word/document.xml
    let p = ofsCd;
    for (let n = 0; n < jumlah; n++) {
        if (dv.getUint32(p, true) !== 0x02014b50) break;
        const metode = dv.getUint16(p + 10, true);
        const ukuranTerkompres = dv.getUint32(p + 20, true);
        const panjangNama = dv.getUint16(p + 28, true);
        const panjangExtra = dv.getUint16(p + 30, true);
        const panjangKomen = dv.getUint16(p + 32, true);
        const ofsLokal = dv.getUint32(p + 42, true);
        const nama = td.decode(buf.slice(p + 46, p + 46 + panjangNama));

        if (nama === "word/document.xml") {
            const panjangNamaLokal = dv.getUint16(ofsLokal + 26, true);
            const panjangExtraLokal = dv.getUint16(ofsLokal + 28, true);
            const mulai = ofsLokal + 30 + panjangNamaLokal + panjangExtraLokal;
            const terkompres = buf.slice(mulai, mulai + ukuranTerkompres);
            if (metode === 0) return td.decode(terkompres);
            if (metode !== 8) throw new Error("kompresi tak dikenal");
            // Uint8Array tidak punya .stream(): bungkus jadi Blob dulu.
            const aliran = new Blob([terkompres]).stream()
                .pipeThrough(new DecompressionStream("deflate-raw"));
            return await new Response(aliran).text();
        }
        p += 46 + panjangNama + panjangExtra + panjangKomen;
    }
    throw new Error("word/document.xml tidak ditemukan");
}

// ambil teks per paragraf dari XML dokumen
function paragrafDocx(xml) {
    return xml
        .replace(/<w:tab\b[^>]*\/>/g, " ")
        .replace(/<\/w:p>/g, "\n")
        .replace(/<[^>]+>/g, "")
        .split("\n")
        .map(s => s
            .replace(/&lt;/g, "<").replace(/&gt;/g, ">")
            .replace(/&amp;/g, "&").replace(/&quot;/g, '"').replace(/&apos;/g, "'")
            .trim())
        .filter(Boolean);
}

function kutipCsv(s) {
    return /[",;\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
}

// ubah paragraf format soal Word → teks CSV siap dikirim ke api/soal.php
function docxKeCsv(paragraf) {
    const soal = [];
    let sekarang = null;

    for (const baris of paragraf) {
        let m;

        // baris kunci: "Kunci: B" / "Kunci: A,C" / "Kunci: 96" / "Kunci: Benar"
        if ((m = baris.match(/^kunci\s*[:.]\s*(.+)$/i))) {
            if (sekarang) sekarang.kunci = m[1].trim();
            continue;
        }

        // pilihan jawaban: "A. Bandung" atau "A) Bandung"
        if (sekarang && (m = baris.match(/^([A-Da-d])\s*[).]\s+(.+)$/))) {
            sekarang.opsi[m[1].toUpperCase()] = m[2].trim();
            continue;
        }

        // soal baru ditandai nomor: "1. Ibu kota ..." (baris lain sebelum
        // soal pertama dianggap judul/petunjuk dan diabaikan)
        if (/^\d+\s*[).]\s+/.test(baris)) {
            sekarang = { tanya: "", opsi: {}, kunci: "" };
            soal.push(sekarang);
            sekarang.tanya = baris.replace(/^\d+\s*[).]\s+/, "").trim();
            continue;
        }

        // lanjutan teks pertanyaan
        if (sekarang) sekarang.tanya = (sekarang.tanya ? sekarang.tanya + " " : "") + baris.trim();
    }

    const barisCsv = ["pertanyaan,tipe,jawaban_a,jawaban_b,jawaban_c,jawaban_d,kunci"];
    for (const s of soal) {
        if (!s.tanya) continue;
        const huruf = ["A", "B", "C", "D"].filter(h => s.opsi[h]);
        const kunci = /^[-–—]$/.test(s.kunci) ? "" : s.kunci;
        let tipe;

        if (huruf.length >= 2) {
            const kunciHuruf = kunci.split(/[;,]/)
                .map(k => k.trim().toUpperCase()).filter(Boolean);
            tipe = kunciHuruf.length > 1 ? "kompleks" : "pilihan ganda";
            barisCsv.push([s.tanya, tipe, s.opsi.A || "", s.opsi.B || "",
                s.opsi.C || "", s.opsi.D || "", kunciHuruf.join(",")].map(kutipCsv).join(","));
        } else if (/^(benar|salah)$/i.test(kunci)) {
            barisCsv.push([s.tanya, "bs", "", "", "", "", kunci].map(kutipCsv).join(","));
        } else if (kunci) {
            barisCsv.push([s.tanya, "isian", "", "", "", "", kunci].map(kutipCsv).join(","));
        } else {
            barisCsv.push([s.tanya, "essay", "", "", "", "", ""].map(kutipCsv).join(","));
        }
    }
    return barisCsv.join("\n");
}

// ======================================================

function pasangImporCSV() {

    const tombol = document.getElementById("tombolImpor");
    const panel = document.getElementById("panelImpor");
    const berkas = document.getElementById("berkasImpor");
    const kirim = document.getElementById("kirimImpor");

    if (!tombol || !panel || !berkas || !kirim) return;

    tombol.addEventListener("click", () => {
        const terbuka = !panel.hidden;
        panel.hidden = terbuka;
        tombol.setAttribute("aria-expanded", String(!terbuka));
        if (!terbuka) berkas.focus();
    });

    kirim.addEventListener("click", async () => {

        const ulanganid = getUlanganId();

        if (!ulanganid) {
            Notifikasi.gagal("ID ulangan tidak ditemukan.");
            return;
        }

        if (!berkas.files.length) {
            Notifikasi.gagal("Pilih dulu berkas CSV atau Word-nya.");
            return;
        }

        // berkas Word dikonversi ke CSV dulu di browser
        let berkasKirim = berkas.files[0];
        if (berkasKirim.name.toLowerCase().endsWith(".docx")) {
            try {
                const xml = await bacaDocxXml(berkasKirim);
                const csv = docxKeCsv(paragrafDocx(xml));
                if (csv.split("\n").length < 2) {
                    Notifikasi.gagal(
                        "Tidak ada soal terbaca dari berkas Word. " +
                        "Ikuti format template-nya (nomor soal, pilihan A-D, baris Kunci:)."
                    );
                    return;
                }
                berkasKirim = new File([csv], "soal-dari-word.csv", { type: "text/csv" });
            } catch (e) {
                Notifikasi.gagal(
                    "Berkas Word tidak bisa dibaca. Pastikan formatnya .docx (bukan .doc)."
                );
                return;
            }
        }

        const isi = new FormData();
        isi.append("berkas", berkasKirim);

        kirim.disabled = true;
        kirim.textContent = "Mengimpor...";

        try {

            const res = await fetch(
                `api/soal.php?aksi=impor&ulanganid=${ulanganid}`,
                { method: "POST", body: isi }
            );

            const data = await res.json();

            if (!data.ok) {
                Notifikasi.gagal(data.pesan || "Impor gagal.");
                return;
            }

            const rincian = (data.gagal && data.gagal.length)
                ? ` (${data.gagal.length} baris dilewati)`
                : "";

            Notifikasi.sukses(
                `${data.masuk} soal berhasil diimpor${rincian}.`
            );

            berkas.value = "";
            panel.hidden = true;
            tombol.setAttribute("aria-expanded", "false");

            await tampilkanSoal();

        } catch (e) {
            Notifikasi.gagal("Impor gagal, coba lagi.");
        } finally {
            kirim.disabled = false;
            kirim.textContent = "Impor Sekarang";
        }
    });
}