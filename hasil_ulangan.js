document.addEventListener("DOMContentLoaded", async () => {

    const params = new URLSearchParams(window.location.search);
    const ulanganid = params.get("ulanganid");

    if (!ulanganid) {
        Notifikasi.gagal("ID ulangan tidak ditemukan.");
        return;
    }

    // cabang sudah diputuskan server-side (hasil_ulangan.php):
    // guru → tabel #hasilList, siswa → shell kartu #hasilSiswa
    const hasilList = document.getElementById("hasilList");

    if (hasilList) {
        pasangTombolCetak();
        await tampilkanInfoUlangan(ulanganid);
        await tampilkanHasil(ulanganid);
        await tampilkanAnalitik(ulanganid);
        await tampilkanKoreksiEssay(ulanganid);
        mulaiPantau(ulanganid);
        return;
    }

    const hasilSiswa = document.getElementById("hasilSiswa");

    if (hasilSiswa) {
        await tampilkanHasilSiswa(ulanganid);
    }

});


// ======================================================
// INFO ULANGAN
// ======================================================

async function tampilkanInfoUlangan(ulanganid) {

    try {

        const resInfo = await fetch(`api/hasil.php?aksi=info&ulanganid=${ulanganid}`);
        const hasilInfo = await resInfo.json();

        if (!hasilInfo.ok) {
            throw new Error(hasilInfo.pesan);
        }

        const data = hasilInfo.data;

        const namaUlangan =
            document.getElementById("namaUlangan");

        const namaMapel =
            document.getElementById("namaMapel");

        if (namaUlangan) {
            namaUlangan.textContent =
                data.nama_ujian || "-";
        }

        if (namaMapel) {
            namaMapel.textContent =
                data.nama_mapel || "-";
        }

    } catch (error) {

        console.error(
            "Gagal mengambil info ulangan:",
            error
        );

    }

}


// ======================================================
// HASIL UNTUK GURU
// ======================================================

let daftarHasilGuru = [];
let kkmGuru = 75;

async function tampilkanHasil(ulanganid) {

    const skel = document.getElementById("hasilSkeleton");
    const tabel = document.querySelector(".hasil-table");

    if (skel) skel.hidden = false;
    if (tabel) tabel.hidden = true;

    try {

        const resHasil = await fetch(`api/hasil.php?aksi=daftar&ulanganid=${ulanganid}`);
        const hasilHasil = await resHasil.json();

        if (!hasilHasil.ok) {
            throw new Error(hasilHasil.pesan);
        }

        const data = hasilHasil.data || [];

        const kkm =
            hasilHasil.kkm ?? 75;

        kkmGuru = kkm;

        daftarHasilGuru = data;

        console.log("Data hasil:", data);

        const hasilList =
            document.getElementById("hasilList");

        if (!hasilList) return;

        hasilList.innerHTML = "";

        let sudahMengerjakan = 0;
        let belumMengerjakan = 0;
        let jumlahLulus = 0;

        if (!data || data.length === 0) {

            hasilList.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align:center;">
                        Belum ada siswa yang mengerjakan.
                    </td>
                </tr>
            `;

        } else {

            data.forEach((item, index) => {

                const nama =
                    item.nama ||
                    "Nama tidak ditemukan";

                const kelas =
                    item.kelas ||
                    "-";

                const nilai =
                    item.nilai ?? "—";

                const benarTxt =
                    item.benar ?? "—";

                const salahTxt =
                    item.salah ?? "—";

                const selesai =
                    item.waktuselesai != null ||
                    item.status === "selesai";

                if (selesai) {
                    sudahMengerjakan++;
                } else {
                    belumMengerjakan++;
                }

                let statusClass;
                let statusText;

                if (selesai) {
                    const lulus =
                        item.lulus != null
                            ? item.lulus
                            : Number(item.nilai) >= kkm;

                    if (lulus) jumlahLulus++;

                    statusClass =
                        lulus ? "lulus" : "tidak";

                    statusText =
                        lulus
                            ? "Lulus"
                            : "Tidak Lulus";
                } else {
                    statusClass = "belum";
                    statusText = "Belum Selesai";
                }

                const row =
                    document.createElement("tr");

                row.innerHTML = `
                    <td>
                        ${String(index + 1).padStart(2, "0")}
                    </td>

                    <td class="nama-siswa">
                        ${escapeHTML(nama)}
                    </td>

                    <td>
                        ${escapeHTML(kelas)}
                    </td>

                    <td>
                        ${benarTxt}
                    </td>

                    <td>
                        ${salahTxt}
                    </td>

                    <td class="nilai">
                        ${nilai}
                    </td>

                    <td>
                        <span class="status ${statusClass}">
                            ${statusText}
                        </span>
                    </td>
                `;

                hasilList.appendChild(row);

                row.dataset.kelas = String(kelas);

            });

        }

        siapkanFilterKelas();
        terapkanFilterKelas();
        renderSebaranNilai(daftarHasilGuru);

        const totalSiswa =
            document.getElementById("totalSiswa");

        const sudah =
            document.getElementById("sudahMengerjakan");

        const belum =
            document.getElementById("belumMengerjakan");

        if (totalSiswa) {
            totalSiswa.textContent =
                data?.length || 0;
        }

        if (sudah) {
            sudah.textContent =
                sudahMengerjakan;
        }

        const lulusEl =
            document.getElementById("jumlahLulus");

        if (lulusEl) {
            lulusEl.textContent =
                jumlahLulus;
        }

        const labelLulus =
            document.getElementById("labelLulus");

        if (labelLulus) {
            labelLulus.textContent =
                `Lulus (KKM ${kkm})`;
        }

        if (belum) {
            belum.textContent =
                belumMengerjakan;
        }

        const tombolCsvHasil =
            document.getElementById("btnCsvHasil");

        if (tombolCsvHasil && !tombolCsvHasil.dataset.pasang) {
            tombolCsvHasil.dataset.pasang = "1";
            tombolCsvHasil.addEventListener(
                "click",
                () => unduhCsvHasil(ulanganid)
            );
        }

    } catch (error) {

        console.error(
            "Gagal mengambil hasil ulangan:",
            error
        );

        Notifikasi.gagal(
            "Gagal mengambil hasil ulangan:\n" +
            error.message
        );

    } finally {

        if (skel) skel.hidden = true;
        if (tabel) tabel.hidden = false;

    }

}


// ======================================================
// CETAK, FILTER KELAS, SEBARAN NILAI (guru)
// ======================================================

// ======================================================
// PANTAU LIVE (guru): polling siapa yang sedang mengerjakan
// ======================================================

let pantauTimer = null;

async function muatPantau(ulanganid) {

    try {

        const res = await fetch(`api/hasil.php?aksi=pantau&ulanganid=${ulanganid}`);
        const hasil = await res.json();

        if (!hasil.ok) return;

        renderPantau(hasil);

    } catch (err) { /* polling boleh gagal sesekali */ }

}

function renderPantau(d) {

    const bagian = document.getElementById("pantauSekarang");
    if (bagian) bagian.hidden = false;

    const jumlahEl = document.getElementById("pantauJumlah");
    if (jumlahEl) jumlahEl.textContent = String(d.berlangsung.length);

    const wadah = document.getElementById("pantauDaftar");
    if (wadah) {
        if (!d.berlangsung.length) {
            wadah.innerHTML = '<p class="pantau-kosong">Tidak ada siswa yang sedang mengerjakan.</p>';
        } else {
            wadah.innerHTML = d.berlangsung.map((b) => `
                <div class="pantau-baris" data-userid="${b.userid}">
                    <span class="pantau-nama">${escapeHTML(b.nama || ("Siswa " + b.userid))}</span>
                    <span class="pantau-kelas">${escapeHTML(b.kelas || "-")}</span>
                    <span class="pantau-progress">${b.terjawab}/${d.jumlah_soal} soal</span>
                </div>`).join("");
        }
    }

    const totalEl = document.getElementById("totalSiswa");
    if (totalEl) totalEl.textContent = String(d.total_siswa);

    const berjalanEl = document.getElementById("sedangBerlangsung");
    if (berjalanEl) berjalanEl.textContent = String(d.berlangsung.length);

    const sudahEl = document.getElementById("sudahMengerjakan");
    if (sudahEl) sudahEl.textContent = String(d.selesai);

    const belumEl = document.getElementById("belumMengerjakan");
    if (belumEl) belumEl.textContent = String(d.belum);

}

function mulaiPantau(ulanganid) {

    if (!document.getElementById("pantauSekarang")) return;

    muatPantau(ulanganid);

    if (pantauTimer) clearInterval(pantauTimer);
    pantauTimer = setInterval(() => muatPantau(ulanganid), 10000);

    window.addEventListener("pagehide", () => {
        if (pantauTimer) { clearInterval(pantauTimer); pantauTimer = null; }
    });

}

function pasangTombolCetak() {

    const tombol = document.getElementById("btnCetak");
    if (!tombol || tombol.dataset.pasang) return;

    tombol.dataset.pasang = "1";

    tombol.addEventListener("click", () => window.print());

}


function siapkanFilterKelas() {

    const select = document.getElementById("hasilFilterKelas");
    if (!select) return;

    if (!select.dataset.pasang) {
        select.addEventListener("change", terapkanFilterKelas);
        select.dataset.pasang = "1";
    }

    const terpilih = select.value;

    const unik = [...new Set(daftarHasilGuru.map(r => String(r.kelas ?? r.nama_kelas ?? "-")))]
        .sort((a, b) => a.localeCompare(b, "id"));

    select.innerHTML =
        `<option value="">Semua kelas</option>` +
        unik.map(k => `<option value="${escapeHTML(k)}">${escapeHTML(k)}</option>`).join("");

    if ([...select.options].some(op => op.value === terpilih)) {
        select.value = terpilih;
    }

}


function terapkanFilterKelas() {

    const select = document.getElementById("hasilFilterKelas");
    const hasilList = document.getElementById("hasilList");
    const hitung = document.getElementById("hasilFilterHitung");

    if (!select || !hasilList) return;

    const pilih = select.value;
    const baris = hasilList.querySelectorAll("tr[data-kelas]");

    let tampil = 0;

    baris.forEach(tr => {
        const cocok = !pilih || tr.dataset.kelas === pilih;
        tr.hidden = !cocok;
        if (cocok) tampil++;
    });

    if (hitung) {
        hitung.textContent =
            `Menampilkan ${tampil} dari ${baris.length} siswa`;
    }

}


function renderSebaranNilai(data) {

    const wadah = document.getElementById("sebaranNilai");
    const plot = document.getElementById("sebaranPlot");

    if (!wadah || !plot) return;

    const nilaiList = (data || [])
        .map(r => (r.nilai == null || r.nilai === "" ? NaN : Number(r.nilai)))
        .filter(v => Number.isFinite(v));

    if (nilaiList.length < 5) {
        wadah.hidden = true;
        plot.innerHTML = "";
        return;
    }

    const bin = new Array(10).fill(0);

    nilaiList.forEach(v => {
        let i = Math.floor(v / 10);
        if (i < 0) i = 0;
        if (i > 9) i = 9;
        bin[i]++;
    });

    const maks = Math.max(...bin, 1);

    const label = [
        "0–9", "10–19", "20–29", "30–39", "40–49",
        "50–59", "60–69", "70–79", "80–89", "90–100"
    ];

    plot.innerHTML = bin.map((n, i) => {
        const tinggi = Math.round((n / maks) * 100);
        return `<div class="sebaran-kolom" role="img" aria-label="Nilai ${label[i]}: ${n} siswa">
            <span class="sebaran-jumlah">${n}</span>
            <div class="sebaran-tiang"><div class="sebaran-batang" style="height:${tinggi}%"></div></div>
            <span class="sebaran-label">${label[i]}</span>
        </div>`;
    }).join("");

    wadah.hidden = false;

    const bagianAnalitik = document.getElementById("analitik");
    if (bagianAnalitik) bagianAnalitik.hidden = false;

}


// ======================================================
// ANALITIK UNTUK GURU
// ======================================================

let dataAnalitik = null;

async function tampilkanAnalitik(ulanganid) {

    const bagian = document.getElementById("analitik");
    if (!bagian) return;

    try {

        const res = await fetch(`api/hasil.php?aksi=analitik&ulanganid=${ulanganid}`);
        const hasil = await res.json();

        if (!hasil.ok || !hasil.ada_data || !hasil.data.soal.length) {
            return;
        }

        dataAnalitik = hasil.data;
        const d = hasil.data;

        const angka = v => (v == null ? "—" : v);

        document.getElementById("analitikRingkas").innerHTML = `
            <div class="analitik-kartu"><span>Rata-rata</span><strong>${angka(d.rata2)}</strong></div>
            <div class="analitik-kartu"><span>Tertinggi</span><strong>${angka(d.tertinggi)}</strong></div>
            <div class="analitik-kartu"><span>Terendah</span><strong>${angka(d.terendah)}</strong></div>
            <div class="analitik-kartu"><span>Peserta</span><strong>${angka(d.n_peserta)}</strong></div>
        `;

        document.getElementById("analitikSoal").innerHTML = d.soal.map((soal, i) => {
            const pct = soal.pct_benar;
            const barOpsi = (soal.opsi || []).map(o => {
                const persen = soal.peserta > 0 ? Math.round((o.dipilih / soal.peserta) * 100) : 0;
                const huruf = soal.tipe === "isian" ? "=" : o.pilihan;
                return `<div class="an-opsi${o.kunci ? " kunci" : ""}">
                    <span class="an-huruf">${escapeHTML(String(huruf))}</span>
                    <span class="an-bar-luar" role="img" aria-label="Opsi ${escapeHTML(String(o.pilihan))} dipilih ${o.dipilih} siswa${o.kunci ? ", kunci jawaban" : ""}">
                        <span class="an-bar" style="width:${persen}%"></span>
                    </span>
                    <span class="an-jumlah">${o.dipilih} siswa</span>
                </div>`;
            }).join("");

            return `<article class="an-soal">
                <div class="an-soal-kepala">
                    <span class="an-nomor">${escapeHTML(String(soal.nomor ?? (i + 1)))}</span>
                    <span class="an-persen${pct != null && pct < 50 ? " rendah" : ""}">${pct == null ? "Belum ada data" : pct + "% benar"}</span>
                    <span class="an-detik">${soal.avg_detik == null ? "" : "Rata-rata " + soal.avg_detik + " dtk/soal"}</span>
                </div>
                <p class="an-teks">${escapeHTML(soal.pertanyaan || "")}</p>
                ${barOpsi}
                ${soal.pengecoh_top ? `<span class="an-pengecoh">Pengecoh terbanyak: ${escapeHTML(String(soal.pengecoh_top.pilihan))} — ${escapeHTML(String(soal.pengecoh_top.isi || ""))} (${soal.pengecoh_top.dipilih} siswa)</span>` : ""}
            </article>`;
        }).join("");

        bagian.hidden = false;

        document.getElementById("btnCsv").addEventListener("click", () => unduhCsv(ulanganid));

    } catch (error) {

        console.error("Gagal mengambil analitik:", error);

    }

}


function unduhCsvHasil(ulanganid) {

    const pilih =
        (document.getElementById("hasilFilterKelas") || {}).value || "";

    const baris = [["no", "nama", "kelas", "benar", "salah", "kosong", "nilai", "status"]];

    daftarHasilGuru
        .filter(r => !pilih || String(r.kelas ?? "-") === pilih)
        .forEach((r, i) => {
            const selesai =
                r.waktuselesai != null ||
                r.status === "selesai";
            const lulus =
                r.lulus != null
                    ? r.lulus
                    : Number(r.nilai) >= kkmGuru;
            baris.push([
                i + 1,
                r.nama || "",
                r.kelas || "",
                r.benar ?? "",
                r.salah ?? "",
                r.kosong ?? "",
                r.nilai ?? "",
                selesai ? (lulus ? "Lulus" : "Tidak Lulus") : "Belum Selesai",
            ]);
        });

    const isi = "\uFEFF" + baris.map(r =>
        r.map(sel => `"${String(sel).replace(/"/g, '""')}"`).join(";")
    ).join("\r\n");

    const blob = new Blob([isi], { type: "text/csv;charset=utf-8" });
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = `hasil-ulangan-${ulanganid}.csv`;
    document.body.appendChild(a);
    a.click();
    setTimeout(() => {
        URL.revokeObjectURL(a.href);
        a.remove();
    }, 1000);

}


function unduhCsv(ulanganid) {

    if (!dataAnalitik) return;

    const baris = [["nomor", "pertanyaan", "persen_benar", "rata_detik", "opsi", "dipilih", "kunci"]];

    dataAnalitik.soal.forEach((soal, i) => {
        (soal.opsi || []).forEach(o => {
            baris.push([
                soal.nomor ?? (i + 1),
                soal.pertanyaan || "",
                soal.pct_benar ?? "",
                soal.avg_detik ?? "",
                o.pilihan,
                o.dipilih,
                o.kunci ? "ya" : ""
            ]);
        });
    });

    const isi = "\uFEFF" + baris.map(r =>
        r.map(sel => `"${String(sel).replace(/"/g, '""')}"`).join(";")
    ).join("\r\n");

    const blob = new Blob([isi], { type: "text/csv;charset=utf-8" });
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = `analitik-ulangan-${ulanganid}.csv`;
    document.body.appendChild(a);
    a.click();
    setTimeout(() => {
        URL.revokeObjectURL(a.href);
        a.remove();
    }, 1000);

}


// ======================================================
// HASIL SISWA SETELAH KLIK SELESAI
// ======================================================

async function tampilkanHasilSiswa(ulanganid) {

    try {

        pasangGayaHasilSiswa();

        document.body.classList.add("tampilan-hasil-siswa");

        // hasil game hanya berlaku untuk ulangan ini
        // (cegah nilai game lama terbawa ke ujian lain)
        const hasilGameRaw = JSON.parse(
            sessionStorage.getItem("hasil_game") || "null"
        );

        const hasilGame =
            hasilGameRaw &&
            Number(hasilGameRaw.ulanganid) === Number(ulanganid)
                ? hasilGameRaw
                : null;

        const soalUjian =
            JSON.parse(
                sessionStorage.getItem("soal_ujian") || "[]"
            );

        const jawabanSiswa =
            JSON.parse(
                sessionStorage.getItem("jawaban_siswa") || "{}"
            );

        const nama =
            sessionStorage.getItem("nama_siswa") || "-";

        const kelas =
            sessionStorage.getItem("kelas") || "-";

        let namaUlangan = "";
        let namaMapel = "";
        let kkm = null;

        try {
            const resInfo = await fetch(
                `api/hasil.php?aksi=info&ulanganid=${ulanganid}`
            );
            const hasilInfo = await resInfo.json();
            if (hasilInfo.ok) {
                namaUlangan = hasilInfo.data.nama_ujian || "";
                namaMapel = hasilInfo.data.nama_mapel || "";
                kkm = hasilInfo.data.kkm ?? null;
            }
        } catch (e) { /* info tambahan saja */ }


        // ==========================================
        // 1. RINGKASAN GAME (dari sesi, ulangan ini)
        // ==========================================
        if (hasilGame) {

            renderKHS({
                nama, kelas, namaUlangan, namaMapel,
                kkm,
                nilai: hasilGame.nilai,
                poinGame: hasilGame.poin,
                benar: hasilGame.benar,
                salah: Math.max(0, hasilGame.total - hasilGame.benar),
                kosong: 0
            });

            tampilkanPembahasan(ulanganid);
            tampilkanEssaySiswa(ulanganid);

            return;
        }


        // ==========================================
        // 2. HITUNG LOKAL DARI SESI (ujian biasa)
        // ==========================================
        if (soalUjian.length) {

            const punyaKunci = soalUjian.some(soal =>
                (soal.jawaban || []).some(item =>
                    item && Object.prototype.hasOwnProperty.call(item, "benar")
                )
            );

            if (!punyaKunci) {

                // Ujian biasa model baru: kunci tidak ikut ke browser.
                // Pakai angka resmi yang dihitung server saat simpan.
                const jbRaw = sessionStorage.getItem("jumlah_benar");
                const adaHitung = jbRaw !== null;

                renderKHS({
                    nama, kelas, namaUlangan, namaMapel,
                    kkm,
                    nilai: Number(sessionStorage.getItem("nilai")) || 0,
                    poinGame: null,
                    benar: adaHitung ? Number(jbRaw) : null,
                    salah: adaHitung ? Number(sessionStorage.getItem("jumlah_salah")) : null,
                    kosong: adaHitung ? Number(sessionStorage.getItem("jumlah_kosong")) : null
                });

                tampilkanPembahasan(ulanganid);
                tampilkanEssaySiswa(ulanganid);

                return;
            }

            let jumlahBenar = 0;
            let jumlahDijawab = 0;

            soalUjian.forEach(soal => {

                const jawaban = jawabanSiswa[soal.soalid];

                if (jawaban) {
                    jumlahDijawab++;
                }

                const jawabanBenar =
                    (soal.jawaban || []).find(
                        item => item.benar === true
                    );

                if (
                    jawaban &&
                    jawabanBenar &&
                    jawaban === jawabanBenar.pilihan
                ) {
                    jumlahBenar++;
                }

            });

            const totalSoal = soalUjian.length;

            renderKHS({
                nama, kelas, namaUlangan, namaMapel,
                kkm,
                nilai: totalSoal > 0
                    ? Math.round((jumlahBenar / totalSoal) * 100)
                    : 0,
                poinGame: null,
                benar: jumlahBenar,
                salah: jumlahDijawab - jumlahBenar,
                kosong: totalSoal - jumlahDijawab
            });

            tampilkanPembahasan(ulanganid);
            tampilkanEssaySiswa(ulanganid);

            return;
        }


        // ==========================================
        // 3. FALLBACK: NILAI TERSIMPAN DI SERVER
        //    (sesi kosong: tab baru / buka link hasil)
        // ==========================================
        const resSaya = await fetch(
            `api/hasil.php?aksi=saya&ulanganid=${ulanganid}`
        );
        const hasilSaya = await resSaya.json();
        const data = hasilSaya.ok ? hasilSaya.data : null;

        if (data && data.nilai != null) {

            const poin = Number(data.poin) || 0;

            renderKHS({
                nama: data.nama || nama,
                kelas: data.kelas || kelas,
                namaUlangan, namaMapel,
                kkm,
                nilai: data.nilai,
                poinGame: poin > 0 ? poin : null,
                benar: null,
                salah: null,
                kosong: null
            });

            tampilkanPembahasan(ulanganid);
            tampilkanEssaySiswa(ulanganid);

            return;
        }

        renderKHSKosong();

    } catch (error) {

        console.error(
            "Gagal menampilkan hasil siswa:",
            error
        );

    }

}


// ======================================================
// RENDER KARTU KHS (dipakai semua jalur data siswa)
// ======================================================

function renderKHS(d) {

    const wadah = document.getElementById("hasilSiswa");
    if (!wadah) return;

    const barisInfo = [
        ["Nama", escapeHTML(d.nama)],
        ["Kelas", escapeHTML(d.kelas)]
    ];

    if (d.poinGame != null) {
        barisInfo.push(["Poin game", String(d.poinGame)]);
    }

    if (d.namaUlangan) {
        barisInfo.push(["Ulangan", escapeHTML(d.namaUlangan)]);
    }

    if (d.namaMapel) {
        barisInfo.push(["Mapel", escapeHTML(d.namaMapel)]);
    }

    const identitasHTML = barisInfo
        .map(([label, isi]) =>
            `<div class="khs-baris">
                <span>${label}</span>
                <strong>${isi}</strong>
            </div>`
        )
        .join("");

    const angka = v => (v == null ? "—" : v);

    const lulus =
        d.kkm != null && d.nilai != null
            ? Number(d.nilai) >= Number(d.kkm)
            : null;

    const chipKHS = lulus === null
        ? `<span class="khs-status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="20 6 9 17 4 12"/></svg>
                    Selesai
                </span>`
        : lulus
            ? `<span class="khs-status khs-status--lulus">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="20 6 9 17 4 12"/></svg>
                    Lulus
                </span>`
            : `<span class="khs-status khs-status--gagal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    Tidak Lulus
                </span>`;

    if (d.kkm != null) {
        barisInfo.push(["KKM", String(d.kkm)]);
    }

    wadah.innerHTML = `

        <div class="khs-kartu">

            <div class="khs-kepala">

                <div class="khs-judul">
                    <h1>Ulangan Selesai</h1>
                    <p>Berikut hasil ulangan kamu.</p>
                </div>

                ${chipKHS}

            </div>

            <div class="khs-inti">

                <div class="khs-skor">
                    <span class="khs-skor-label">Nilai</span>
                    <span class="khs-skor-angka" id="khsSkor">${d.nilai}</span>
                    <span class="khs-skor-bagi">dari 100</span>
                </div>

                <div class="khs-identitas">
                    ${identitasHTML}
                </div>

            </div>

            <div class="khs-statistik">

                <div class="khs-stat">
                    <span>Benar</span>
                    <strong class="benar">${angka(d.benar)}</strong>
                </div>

                <div class="khs-stat">
                    <span>Salah</span>
                    <strong class="salah">${angka(d.salah)}</strong>
                </div>

                <div class="khs-stat">
                    <span>Kosong</span>
                    <strong class="kosong">${angka(d.kosong)}</strong>
                </div>

            </div>

            <div class="khs-aksi">

                <a href="landing.php" class="khs-tombol utama">
                    Kembali ke Beranda
                </a>

                <a href="siswa.php" class="khs-tombol">
                    Daftar Ulangan
                </a>

            </div>

        </div>

    `;

    animasiSkor(
        document.getElementById("khsSkor"),
        d.nilai
    );

}


// ======================================================
// PEMBAHASAN SOAL (hanya jika guru membuka akses)
// ======================================================

async function tampilkanPembahasan(ulanganid) {

    let hasil = null;

    try {
        const res = await fetch(
            `api/hasil.php?aksi=review&ulanganid=${ulanganid}`
        );
        hasil = await res.json();
    } catch (e) {
        return;
    }

    if (!hasil || !hasil.ok || !hasil.dibuka || !hasil.soal.length) {
        return;
    }

    const kartu = document.querySelector("#hasilSiswa .khs-kartu");
    if (!kartu) return;

    const aksi = kartu.querySelector(".khs-aksi");
    if (!aksi) return;

    const normalTeks = s =>
        String(s == null ? "" : s).trim().toLowerCase().replace(/\s+/g, " ");

    const daftar = hasil.soal.map((soal, i) => {
        const tipe = soal.tipe || "pilihan ganda";
        const labelTipe = tipe === "kompleks" ? "Kompleks"
            : tipe === "isian" ? "Isian"
            : tipe === "bs" ? "Benar-Salah" : "Pilihan Ganda";

        // ---- isian: bandingkan teks, tampilkan jawaban + daftar diterima
        if (tipe === "isian") {
            const diterima = (soal.opsi || []).filter(o => o.benar === true || o.benar === 1 || o.benar === "t");
            const milikku = soal.jawaban_siswa != null ? String(soal.jawaban_siswa) : null;
            const norm = milikku != null ? normalTeks(milikku) : "";
            const benar = norm !== "" && diterima.some(o => normalTeks(o.isi_jawaban) === norm);
            const status = !milikku ? "kosong" : (benar ? "benar" : "salah");
            const labelStatus = status === "benar" ? "Benar" : status === "salah" ? "Salah" : "Tidak dijawab";
            const daftarHTML = diterima.map(o =>
                `<li class="khs-opsi khs-opsi--kunci">
                    <span class="khs-opsi-isi">${escapeHTML(o.isi_jawaban || "")}</span>
                    <span class="khs-tanda">Diterima</span>
                </li>`
            ).join("");
            return `<article class="khs-soal khs-soal--${status}">
                <div class="khs-soal-kepala">
                    <span class="khs-nomor">${escapeHTML(String(soal.nomor ?? (i + 1)))}</span>
                    <span class="khs-soal-status">${labelStatus}</span>
                    <span class="khs-soal-tipe">${labelTipe}</span>
                </div>
                <p class="khs-soal-teks">${escapeHTML(soal.pertanyaan || "")}</p>
                ${soal.gambar ? `<img class="khs-soal-gambar" src="${escapeHTML(soal.gambar)}" alt="Gambar soal nomor ${escapeHTML(String(soal.nomor ?? (i + 1)))}" loading="lazy">` : ""}
                <div class="khs-jawaban-bebas"><span>Jawabanmu</span><strong>${milikku != null && milikku !== "" ? escapeHTML(milikku) : "—"}</strong></div>
                <ul class="khs-opsi-daftar">${daftarHTML}</ul>
            </article>`;
        }

        // ---- opsi (pg / kompleks / bs)
        const daftarKunci = (soal.opsi || [])
            .filter(o => o.benar === true || o.benar === 1 || o.benar === "t")
            .map(o => String(o.pilihan));
        let milikkuArr = [];
        if (soal.jawaban_siswa != null) {
            try {
                const pecah = JSON.parse(String(soal.jawaban_siswa));
                milikkuArr = Array.isArray(pecah) ? pecah.map(String) : [String(soal.jawaban_siswa)];
            } catch (e) {
                milikkuArr = [String(soal.jawaban_siswa)];
            }
        }
        const milikkuAda = milikkuArr.length > 0;
        const benar = milikkuAda && daftarKunci.length > 0 &&
            milikkuArr.slice().sort().join("|") === daftarKunci.slice().sort().join("|");
        const status = !milikkuAda ? "kosong" : (benar ? "benar" : "salah");
        const labelStatus = status === "benar" ? "Benar" : status === "salah" ? "Salah" : "Tidak dijawab";

        const opsiHTML = (soal.opsi || []).map(o => {
            const pil = String(o.pilihan);
            const isKunci = daftarKunci.indexOf(pil) >= 0;
            const isMiliku = milikkuArr.indexOf(pil) >= 0;
            const kelas = isKunci ? "khs-opsi--kunci" : (isMiliku ? "khs-opsi--salahku" : "");
            const tanda = isKunci && isMiliku
                ? `<span class="khs-tanda">Jawabanmu &bull; Kunci</span>`
                : isKunci
                    ? `<span class="khs-tanda">Kunci</span>`
                    : isMiliku
                        ? `<span class="khs-tanda">Jawabanmu</span>`
                        : "";
            return `<li class="khs-opsi ${kelas}">
                <span class="khs-huruf">${escapeHTML(pil)}</span>
                <span class="khs-opsi-isi">${escapeHTML(o.isi_jawaban || "")}</span>
                ${tanda}
            </li>`;
        }).join("");

        return `<article class="khs-soal khs-soal--${status}">
            <div class="khs-soal-kepala">
                <span class="khs-nomor">${escapeHTML(String(soal.nomor ?? (i + 1)))}</span>
                <span class="khs-soal-status">${labelStatus}</span>
                ${tipe !== "pilihan ganda" ? `<span class="khs-soal-tipe">${labelTipe}</span>` : ""}
            </div>
            <p class="khs-soal-teks">${escapeHTML(soal.pertanyaan || "")}</p>
            ${soal.gambar ? `<img class="khs-soal-gambar" src="${escapeHTML(soal.gambar)}" alt="Gambar soal nomor ${escapeHTML(String(soal.nomor ?? (i + 1)))}" loading="lazy">` : ""}
            <ul class="khs-opsi-daftar">${opsiHTML}</ul>
        </article>`;
    }).join("");

    const bagian = document.createElement("section");
    bagian.className = "khs-bahasan";
    bagian.setAttribute("aria-label", "Pembahasan soal");
    bagian.innerHTML = `<div id="khsDaftarBahasan" hidden>${daftar}</div>`;
    kartu.appendChild(bagian);

    const tombol = document.createElement("button");
    tombol.type = "button";
    tombol.className = "khs-tombol";
    tombol.id = "khsLihatSoal";
    tombol.setAttribute("aria-expanded", "false");
    tombol.setAttribute("aria-controls", "khsDaftarBahasan");
    tombol.textContent = "Lihat Soal";
    aksi.appendChild(tombol);

    const daftarEl = bagian.querySelector("#khsDaftarBahasan");

    function setBuka(buka) {
        daftarEl.hidden = !buka;
        tombol.setAttribute("aria-expanded", buka ? "true" : "false");
        tombol.textContent = buka ? "Tutup Soal" : "Lihat Soal";
        if (buka) {
            bagian.scrollIntoView({ block: "start" });
        }
    }

    tombol.addEventListener("click", () => setBuka(daftarEl.hidden));

    try {
        const mauBuka = new URLSearchParams(location.search).get("pembahasan") === "1";
        if (mauBuka) {
            setBuka(true);
        }
    } catch (e) { /* abaikan */ }

}


// ======================================================
// KARTU KETIKA SISWA BELUM MENGERJAKAN ULANGAN INI
// ======================================================

function renderKHSKosong() {

    const wadah = document.getElementById("hasilSiswa");
    if (!wadah) return;

    wadah.innerHTML = `

        <div class="khs-kartu">

            <div class="khs-kepala">

                <div class="khs-judul">
                    <h1>Belum Ada Hasil</h1>
                    <p>Kamu belum mengerjakan ulangan ini. Nilai akan muncul setelah kamu selesai mengerjakan.</p>
                </div>

            </div>

            <div class="khs-aksi">

                <a href="siswa.php" class="khs-tombol utama">
                    Daftar Ulangan
                </a>

            </div>

        </div>

    `;

}


// ======================================================
// GAYA TAMPILAN HASIL SISWA
// ======================================================

function pasangGayaHasilSiswa() {

    if (document.getElementById("gayaHasilSiswa")) {
        return;
    }

    const gaya = document.createElement("style");

    gaya.id = "gayaHasilSiswa";

    gaya.textContent = `

        body.tampilan-hasil-siswa {
            background: var(--cream);
            min-height: 100vh;
        }

        body.tampilan-hasil-siswa #hasilSiswa {
            width: 100%;
            max-width: 880px;
            margin: 0 auto;
            padding: 48px clamp(16px, 4vw, 32px) 64px;
            font-family: var(--ui);
        }

        .khs-kartu {
            background: var(--paper);
            border: var(--bd);
            border-radius: var(--radius);
            box-shadow: 8px 8px 0 var(--line);
            padding: clamp(24px, 5vw, 44px);
        }

        .khs-kepala {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
        }

        .khs-judul h1 {
            font-family: var(--display);
            color: var(--ink);
            font-size: clamp(32px, 5vw, 46px);
            line-height: 1;
            letter-spacing: -1.5px;
            text-wrap: balance;
            margin: 0 0 8px;
        }

        .khs-judul p {
            color: var(--ink-soft);
            font-size: 16px;
            margin: 0;
        }

        .khs-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;

            background: #DDF5E6;
            color: #0F7A3D;
            border: var(--bd);
            border-radius: 999px;

            padding: 8px 14px;
            font-size: 13px;
            font-weight: 800;

            white-space: nowrap;
            flex-shrink: 0;
        }

        .khs-status svg {
            width: 13px;
            height: 13px;
        }

        .khs-status--gagal {
            background: #FDE2E1;
            color: #C0392B;
        }

        .khs-inti {
            display: grid;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            gap: 18px;
            margin-top: 28px;
        }

        .khs-skor {
            background: var(--yellow);
            border: var(--bd);
            border-radius: 16px;
            box-shadow: 6px 6px 0 var(--line);

            padding: 24px 20px 28px;
            text-align: center;

            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .khs-skor-label {
            font-size: 13px;
            font-weight: 700;
            color: var(--ink-soft);
        }

        .khs-skor-angka {
            font-family: var(--display);
            font-size: clamp(72px, 13vw, 112px);
            font-weight: 800;
            line-height: .9;
            font-variant-numeric: tabular-nums;
            color: var(--ink);
            margin-top: 4px;
        }

        .khs-skor-bagi {
            font-size: 15px;
            font-weight: 700;
            color: var(--ink-soft);
            margin-top: 6px;
        }

        .khs-identitas {
            background: var(--paper);
            border: var(--bd);
            border-radius: 16px;

            padding: 4px 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .khs-baris {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 14px;

            padding: 13px 0;
        }

        .khs-baris + .khs-baris {
            border-top: 1px solid #E9E4D2;
        }

        .khs-baris span {
            font-size: 13px;
            font-weight: 600;
            color: var(--ink-soft);
            flex-shrink: 0;
        }

        .khs-baris strong {
            font-family: var(--display);
            font-size: 17px;
            font-weight: 700;
            color: var(--ink);
            text-align: right;
            word-break: break-word;
        }

        .khs-statistik {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 14px;
            margin-top: 18px;
        }

        .khs-stat {
            background: var(--paper);
            border: var(--bd);
            border-radius: 14px;

            padding: 16px 18px;
        }

        .khs-stat span {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink-soft);
            margin-bottom: 6px;
        }

        .khs-stat strong {
            font-family: var(--display);
            font-size: 32px;
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            color: var(--ink);
        }

        .khs-stat strong.benar {
            color: var(--green);
        }

        .khs-stat strong.salah {
            color: #C62828;
        }

        .khs-stat strong.kosong {
            color: var(--ink-soft);
        }

        .khs-aksi {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;

            margin-top: 28px;
            padding-top: 24px;
            border-top: 1px solid #E9E4D2;
        }

        .khs-tombol {
            display: inline-block;

            background: var(--paper);
            color: var(--ink);
            border: var(--bd);
            border-radius: 12px;

            padding: 14px 26px;
            font-size: 15px;
            font-weight: 800;
            text-decoration: none;

            text-align: center;

            box-shadow: 5px 5px 0 var(--line);
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .khs-tombol.utama {
            background: var(--yellow);
        }

        .khs-tombol:hover {
            transform: translate(2px, 2px);
            box-shadow: 3px 3px 0 var(--line);
        }

        .khs-tombol:focus-visible {
            outline: 3px solid var(--line);
            outline-offset: 3px;
        }

        #khsLihatSoal {
            font-family: var(--ui);
            cursor: pointer;
        }

        #khsDaftarBahasan {
            margin-top: 28px;
            padding-top: 24px;
            border-top: 1px solid #E9E4D2;
        }

        .khs-soal {
            background: var(--paper);
            border: var(--bd);
            border-radius: 14px;
            padding: 18px;
            margin-top: 14px;
            text-align: left;
        }

        .khs-soal-kepala {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .khs-nomor {
            flex: none;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: var(--bd);
            border-radius: 999px;
            background: var(--yellow);
            font-weight: 800;
            font-size: 15px;
            font-variant-numeric: tabular-nums;
        }

        .khs-soal-status {
            font-size: 13px;
            font-weight: 800;
            padding: 5px 12px;
            border: var(--bd);
            border-radius: 999px;
            background: var(--paper);
        }

        .khs-soal--benar .khs-soal-status {
            background: #DDF5E6;
            color: #0F7A3D;
        }

        .khs-soal--salah .khs-soal-status {
            background: #FDE7E7;
            color: #C62828;
        }

        .khs-soal--kosong .khs-soal-status {
            background: #EFEFEF;
            color: var(--ink-soft);
        }

        .khs-soal-tipe {
            font-size: 12px;
            font-weight: 800;
            padding: 5px 12px;
            border-radius: 999px;
            background: var(--yellow);
            border: var(--bd);
        }

        .khs-jawaban-bebas {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            border: var(--bd);
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .khs-jawaban-bebas span {
            font-size: 12px;
            font-weight: 800;
            color: var(--ink-soft);
            flex: none;
        }

        .khs-jawaban-bebas strong {
            overflow-wrap: break-word;
            text-align: right;
        }

        .khs-soal-teks {
            font-size: 16px;
            font-weight: 600;
            line-height: 1.5;
            margin: 0 0 12px;
            overflow-wrap: break-word;
        }

        .khs-soal-gambar {
            max-width: 100%;
            height: auto;
            border: var(--bd);
            border-radius: 10px;
            margin-bottom: 12px;
        }

        .khs-opsi-daftar {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .khs-opsi {
            display: flex;
            align-items: baseline;
            gap: 10px;
            border: 1px solid #D8D2BC;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 14px;
        }

        .khs-huruf {
            flex: none;
            width: 26px;
            height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: var(--bd);
            border-radius: 8px;
            background: var(--yellow);
            font-weight: 800;
            font-size: 13px;
            transform: translateY(4px);
        }

        .khs-opsi-isi {
            flex: 1;
            min-width: 0;
            overflow-wrap: break-word;
        }

        .khs-tanda {
            flex: none;
            font-size: 12px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 999px;
            border: var(--bd);
        }

        .khs-opsi--kunci {
            border: 2px solid var(--green, #0F7A3D);
            background: #DDF5E6;
        }

        .khs-opsi--kunci .khs-tanda {
            background: #0F7A3D;
            border-color: #0F7A3D;
            color: #fff;
        }

        .khs-opsi--salahku {
            border: 2px solid #C62828;
            background: #FDE7E7;
        }

        .khs-opsi--salahku .khs-tanda {
            background: #C62828;
            border-color: #C62828;
            color: #fff;
        }

        .khs-essay {
            margin-top: 28px;
        }

        .khs-essay h2 {
            font-family: var(--display);
            font-size: 22px;
            letter-spacing: -0.5px;
            margin: 0 0 14px;
        }

        .khs-essay-kartu {
            background: var(--paper);
            border: var(--bd);
            border-radius: 16px;
            padding: 18px;
            margin-bottom: 14px;
        }

        .khs-essay-pertanyaan {
            font-weight: 800;
            font-size: 15px;
            margin: 0 0 8px;
        }

        .khs-essay-jawaban {
            border: 2px dashed #bbb;
            border-radius: 10px;
            background: #fafafa;
            padding: 12px;
            font-size: 14px;
            line-height: 1.5;
            white-space: pre-wrap;
            margin: 0 0 12px;
            max-height: 200px;
            overflow: auto;
        }

        .khs-essay-chip {
            display: inline-block;
            background: var(--yellow-soft);
            border: var(--bd);
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 800;
        }

        .khs-essay-nilai {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }

        .khs-essay-nilai strong {
            background: #DDF5E6;
            border: var(--bd);
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 13px;
        }

        .khs-essay-komen {
            color: var(--ink-soft);
            font-size: 13px;
        }

        @media (max-width: 760px) {

            .khs-inti {
                grid-template-columns: 1fr;
            }

            .khs-kepala {
                flex-direction: column;
                align-items: flex-start;
            }

            .khs-aksi {
                justify-content: center;
            }

        }

        @media (max-width: 420px) {

            .khs-tombol {
                width: 100%;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .khs-tombol {
                transition: none;
            }

        }

    `;

    document.head.appendChild(gaya);

}


// ======================================================
// ANIMASI ANGKA NILAI (hormati preferensi kurangi gerak)
// ======================================================

function animasiSkor(elemen, target) {

    if (!elemen) return;

    const kurangGerak =
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (kurangGerak || !(target > 0)) {
        elemen.textContent = target;
        return;
    }

    const mulai = performance.now();
    const durasi = 700;

    elemen.textContent = "0";

    function langkah(waktu) {

        const p = Math.min(1, (waktu - mulai) / durasi);
        const ease = 1 - Math.pow(1 - p, 3);

        elemen.textContent =
            Math.round(target * ease);

        if (p < 1) {
            requestAnimationFrame(langkah);
        }

    }

    requestAnimationFrame(langkah);

}


// ======================================================
// ESCAPE HTML
// ======================================================

function escapeHTML(text) {

    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}


// ======================================================
// KOREKSI ESSAY (guru)
// ======================================================

async function tampilkanKoreksiEssay(ulanganid) {

    const wadah = document.getElementById("koreksiEssay");
    const daftar = document.getElementById("koreksiDaftar");
    if (!wadah || !daftar) return;

    try {

        const res = await fetch(`api/hasil.php?aksi=koreksi-daftar&ulanganid=${ulanganid}`);
        const hasil = await res.json();

        if (!hasil.ok || !hasil.ada_essay) {
            wadah.hidden = true;
            return;
        }

        wadah.hidden = false;

        if (!hasil.siswa.length) {
            daftar.innerHTML = '<p class="koreksi-kosong">Belum ada siswa yang mengirim jawaban essay.</p>';
            return;
        }

        daftar.innerHTML = "";

        hasil.siswa.forEach((siswa) => {

            const kartu = document.createElement("div");
            kartu.className = "koreksi-kartu";

            const semuaSudah = (siswa.jawaban || []).every((j) => j.nilai_koreksi != null);

            let html =
                `<div class="koreksi-kepala">
                    <strong>${escapeHTML(siswa.nama)}</strong>
                    <span>${escapeHTML(siswa.kelas || "-")}</span>
                    <span class="koreksi-chip ${semuaSudah ? "koreksi-chip--sudah" : ""}">${semuaSudah ? "Sudah dikoreksi" : "Menunggu koreksi"}</span>
                </div>`;

            (siswa.jawaban || []).forEach((j) => {

                html +=
                    `<div class="koreksi-soal" data-soalid="${j.soalid}">
                        <p class="koreksi-soal-pertanyaan">Jawaban siswa:</p>
                        ${j.teks
                            ? `<p class="koreksi-jawaban">${escapeHTML(j.teks)}</p>`
                            : '<p class="koreksi-kosong">(siswa tidak mengisi essay ini)</p>'}
                        <div class="koreksi-isi">
                            <label>Nilai (0-100)
                                <input type="number" min="0" max="100" step="1" class="koreksi-nilai" value="${j.nilai_koreksi != null ? j.nilai_koreksi : ""}" placeholder="—">
                            </label>
                            <label style="flex:1">Komentar guru
                                <input type="text" class="koreksi-komentar" maxlength="500" value="${escapeHTML(j.komentar_guru || "")}" placeholder="Misal: jawaban sudah tepat">
                            </label>
                            <button type="button" class="koreksi-simpan">Simpan</button>
                        </div>
                    </div>`;

            });

            kartu.innerHTML = html;

            kartu.querySelectorAll(".koreksi-soal").forEach((blok) => {

                const tombol = blok.querySelector(".koreksi-simpan");
                tombol.addEventListener("click", async () => {

                    const nilaiInput = blok.querySelector(".koreksi-nilai");
                    const komenInput = blok.querySelector(".koreksi-komentar");
                    const nilai = nilaiInput.value === "" ? null : Number(nilaiInput.value);

                    if (nilai == null || Number.isNaN(nilai) || nilai < 0 || nilai > 100) {
                        Notifikasi.gagal("Nilai essay harus 0-100.");
                        nilaiInput.focus();
                        return;
                    }

                    tombol.disabled = true;

                    try {

                        const res2 = await fetch("api/ujian.php?aksi=koreksi", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({
                                ulanganid: Number(ulanganid),
                                userid: siswa.userid,
                                soalid: Number(blok.dataset.soalid),
                                nilai,
                                komentar: komenInput.value
                            })
                        });

                        const hasil2 = await res2.json();

                        if (!hasil2.ok) {
                            throw new Error(hasil2.pesan || "gagal menyimpan koreksi");
                        }

                        const chip = kartu.querySelector(".koreksi-chip");
                        const isiUlang = (kartu.querySelectorAll(".koreksi-nilai"));
                        const semuaTerisi = [...isiUlang].every((i) => i.value !== "");
                        if (chip) {
                            chip.textContent = semuaTerisi ? "Sudah dikoreksi" : "Menunggu koreksi";
                            chip.classList.toggle("koreksi-chip--sudah", semuaTerisi);
                        }

                        const barisNilai = kartu.querySelector(".koreksi-nilai-uji");
                        if (barisNilai) barisNilai.textContent = hasil2.nilai;

                        Notifikasi.sukses(`Nilai essay ${siswa.nama} tersimpan. Nilai ujian: ${hasil2.nilai}`);

                    } catch (err) {

                        Notifikasi.gagal("Gagal menyimpan: " + err.message);

                    }

                    tombol.disabled = false;

                });

            });

            daftar.appendChild(kartu);

        });

    } catch (err) {

        console.error("Gagal memuat koreksi essay:", err);
        wadah.hidden = true;

    }

}


// ======================================================
// KARTU ESSAY SISWA (nilai koreksi + komentar guru)
// ======================================================

async function tampilkanEssaySiswa(ulanganid) {

    const wadah = document.getElementById("hasilSiswa");
    if (!wadah) return;

    try {

        const res = await fetch(`api/hasil.php?aksi=saya&ulanganid=${ulanganid}`);
        const hasil = await res.json();
        if (!hasil.ok || !hasil.data || !Array.isArray(hasil.data.essay) || !hasil.data.essay.length) return;

        const box = document.createElement("div");
        box.className = "khs-essay";

        let html = '<h2>Jawaban Uraian (Essay)</h2>';

        hasil.data.essay.forEach((e) => {

            html +=
                `<div class="khs-essay-kartu" data-soalid="${e.soalid}">
                    <p class="khs-essay-pertanyaan">${escapeHTML(e.pertanyaan)}</p>
                    <p class="khs-essay-jawaban">${e.teks ? escapeHTML(e.teks) : "<em>(tidak diisi)</em>"}</p>
                    ${e.sudah_dikoreksi
                        ? `<div class="khs-essay-nilai">
                            <strong>Nilai: ${e.nilai_koreksi}</strong>
                            ${e.komentar_guru ? `<span class="khs-essay-komen">${escapeHTML(e.komentar_guru)}</span>` : ""}
                           </div>`
                        : '<span class="khs-essay-chip">Menunggu koreksi guru</span>'}
                </div>`;

        });

        box.innerHTML = html;
        wadah.appendChild(box);

    } catch (err) { /* kartu tambahan saja */ }

}
