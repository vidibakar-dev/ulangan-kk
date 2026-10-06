document.addEventListener("DOMContentLoaded", async () => {

    // ==========================================
    // CEK HALAMAN HASIL SISWA
    // ==========================================

    const params = new URLSearchParams(window.location.search);
    const ulanganid = params.get("ulanganid");

    if (!ulanganid) {
        alert("ID ulangan tidak ditemukan.");
        return;
    }

    // Kalau halaman punya elemen hasilList,
    // berarti tampilkan data hasil untuk guru
    const hasilList = document.getElementById("hasilList");

    if (hasilList) {
        await tampilkanInfoUlangan(ulanganid);
        await tampilkanHasil(ulanganid);
    }

    // Kalau siswa selesai mengerjakan,
    // tampilkan hasil siswa
    if (sessionStorage.getItem("jawaban_siswa")) {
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

async function tampilkanHasil(ulanganid) {

    try {

        const resHasil = await fetch(`api/hasil.php?aksi=daftar&ulanganid=${ulanganid}`);
        const hasilHasil = await resHasil.json();

        if (!hasilHasil.ok) {
            throw new Error(hasilHasil.pesan);
        }

        const data = hasilHasil.data;

        console.log("Data hasil:", data);

        const hasilList =
            document.getElementById("hasilList");

        if (!hasilList) return;

        hasilList.innerHTML = "";

        let sudahMengerjakan = 0;
        let belumMengerjakan = 0;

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

                const selesai =
                    item.waktuselesai != null ||
                    item.status === "selesai";

                if (selesai) {
                    sudahMengerjakan++;
                } else {
                    belumMengerjakan++;
                }

                const statusClass =
                    selesai ? "selesai" : "belum";

                const statusText =
                    selesai
                        ? "Selesai"
                        : "Belum Selesai";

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

                    <td>—</td>

                    <td>—</td>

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

            });

        }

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

        if (belum) {
            belum.textContent =
                belumMengerjakan;
        }

    } catch (error) {

        console.error(
            "Gagal mengambil hasil ulangan:",
            error
        );

        alert(
            "Gagal mengambil hasil ulangan:\n" +
            error.message
        );

    }

}


// ======================================================
// HASIL SISWA SETELAH KLIK SELESAI
// ======================================================

async function tampilkanHasilSiswa(ulanganid) {

    try {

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

        if (!soalUjian.length) {
            console.log("Data soal tidak ditemukan.");
            return;
        }


        // ==========================================
        // HITUNG BENAR
        // ==========================================

        let jumlahBenar = 0;
        let jumlahDijawab = 0;

        soalUjian.forEach(soal => {

            const jawaban =
                jawabanSiswa[soal.soalid];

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


        // ==========================================
        // HITUNG NILAI
        // ==========================================

        const totalSoal =
            soalUjian.length;

        const nilai =
            totalSoal > 0
                ? Math.round(
                    (jumlahBenar / totalSoal) * 100
                )
                : 0;


        console.log("Nama:", nama);
        console.log("Kelas:", kelas);
        console.log("Benar:", jumlahBenar);
        console.log("Total:", totalSoal);
        console.log("Nilai:", nilai);


        // ==========================================
        // BUAT TAMPILAN HASIL SISWA
        // ==========================================

        let hasilSiswa =
            document.getElementById("hasilSiswa");


        if (!hasilSiswa) {

            hasilSiswa =
                document.createElement("div");

            hasilSiswa.id =
                "hasilSiswa";

            hasilSiswa.style.cssText = `
                width: 90%;
                max-width: 800px;
                margin: 50px auto;
                background: white;
                border: 2px solid #111;
                border-radius: 16px;
                padding: 35px;
                box-shadow: 8px 8px 0 #111;
                font-family: Arial, sans-serif;
            `;

            document.body.innerHTML = "";

            document.body.appendChild(
                hasilSiswa
            );

        }


        hasilSiswa.innerHTML = `

            <div style="
                text-align:center;
                margin-bottom:30px;
            ">

                <h1 style="
                    font-size:32px;
                    margin-bottom:10px;
                ">
                    Ulangan Selesai
                </h1>

                <p style="
                    color:#555;
                    font-size:17px;
                ">
                    Berikut hasil ulangan kamu
                </p>

            </div>


            <div style="
                background:#ffd60a;
                border:2px solid #111;
                border-radius:14px;
                padding:25px;
                margin-bottom:20px;
            ">

                <p style="
                    margin-bottom:8px;
                    font-weight:bold;
                ">
                    Nama
                </p>

                <h2 style="margin-bottom:15px;">
                    ${escapeHTML(nama)}
                </h2>

                <p style="
                    margin-bottom:8px;
                    font-weight:bold;
                ">
                    Kelas
                </p>

                <h3>
                    ${escapeHTML(kelas)}
                </h3>

            </div>


            <div style="
                display:grid;
                grid-template-columns:
                    repeat(auto-fit, minmax(150px, 1fr));
                gap:15px;
                margin-bottom:25px;
            ">


                <div style="
                    border:2px solid #111;
                    border-radius:12px;
                    padding:20px;
                    text-align:center;
                ">

                    <div style="
                        color:#666;
                        margin-bottom:8px;
                    ">
                        Nilai
                    </div>

                    <div style="
                        font-size:40px;
                        font-weight:900;
                    ">
                        ${nilai}
                    </div>

                </div>


                <div style="
                    border:2px solid #111;
                    border-radius:12px;
                    padding:20px;
                    text-align:center;
                ">

                    <div style="
                        color:#666;
                        margin-bottom:8px;
                    ">
                        Benar
                    </div>

                    <div style="
                        font-size:30px;
                        font-weight:900;
                    ">
                        ${jumlahBenar}/${totalSoal}
                    </div>

                </div>


                <div style="
                    border:2px solid #111;
                    border-radius:12px;
                    padding:20px;
                    text-align:center;
                ">

                    <div style="
                        color:#666;
                        margin-bottom:8px;
                    ">
                        Dijawab
                    </div>

                    <div style="
                        font-size:30px;
                        font-weight:900;
                    ">
                        ${jumlahDijawab}/${totalSoal}
                    </div>

                </div>

            </div>


            <div style="
                text-align:center;
            ">

                <div style="
                    display:inline-block;
                    background:#bdf5cf;
                    border:2px solid #111;
                    border-radius:10px;
                    padding:12px 25px;
                    font-weight:bold;
                ">
                    Status: Selesai
                </div>

            </div>

        `;


    } catch (error) {

        console.error(
            "Gagal menampilkan hasil siswa:",
            error
        );

    }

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