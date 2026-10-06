document.addEventListener("DOMContentLoaded", async () => {
    const params = new URLSearchParams(window.location.search);
    const ulanganid = params.get("ulanganid");

    if (!ulanganid) {
        alert("ID ulangan tidak ditemukan.");
        return;
    }

    await tampilkanDataUlangan(ulanganid);

    const tombolSimpan = document.querySelector(".save-btn");

    tombolSimpan.addEventListener("click", async () => {
        await simpanJadwal(ulanganid);
    });

    const tombolBatal = document.querySelector(".cancel-btn");

    tombolBatal.addEventListener("click", (e) => {
        e.preventDefault();
        window.location.href = `kelola_soal.php?ulanganid=${ulanganid}`;
    });
});

async function tampilkanDataUlangan(ulanganid) {

    try {

        const resAmbil = await fetch(`api/jadwal.php?aksi=ambil&ulanganid=${ulanganid}`);
        const hasilAmbil = await resAmbil.json();

        if (!hasilAmbil.ok) {
            throw new Error(hasilAmbil.pesan);
        }

        const data = hasilAmbil.data;

        console.log("Data ulangan:", data);

        const info = document.querySelectorAll(".jadwal-info .info-item strong");

        if (info.length >= 2) {
            info[0].textContent = data.nama_ujian || "-";
            info[1].textContent = data.nama_mapel || "-";
        }

        // =========================
        // ISI DATA JADWAL
        // =========================

        if (data.tanggal_dimulai) {

            const mulai = new Date(data.tanggal_dimulai);

            document.getElementById("tanggalMulai").value =
                formatTanggal(mulai);

            document.getElementById("jamMulai").value =
                formatJam(mulai);
        }

        if (data.tanggal_selesai) {

            const selesai = new Date(data.tanggal_selesai);

            document.getElementById("tanggalSelesai").value =
                formatTanggal(selesai);

            document.getElementById("jamSelesai").value =
                formatJam(selesai);
        }

        if (data.durasi) {
            document.getElementById("durasi").value = data.durasi;
        }

        document.getElementById("statusUlangan").checked =
            data.status === "aktif";

    } catch (error) {

        console.error("Gagal mengambil data ulangan:", error);

        alert("Gagal mengambil data ulangan:\n" + error.message);
    }
}


// ========================================
// SIMPAN JADWAL
// ========================================

async function simpanJadwal(ulanganid) {

    try {

        const tanggalMulai =
            document.getElementById("tanggalMulai").value;

        const jamMulai =
            document.getElementById("jamMulai").value;

        const tanggalSelesai =
            document.getElementById("tanggalSelesai").value;

        const jamSelesai =
            document.getElementById("jamSelesai").value;

        const durasi =
            document.getElementById("durasi").value;

        const statusAktif =
            document.getElementById("statusUlangan").checked;


        // =========================
        // VALIDASI
        // =========================

        if (!tanggalMulai) {
            alert("Tanggal mulai belum diisi.");
            return;
        }

        if (!jamMulai) {
            alert("Jam mulai belum diisi.");
            return;
        }

        if (!tanggalSelesai) {
            alert("Tanggal selesai belum diisi.");
            return;
        }

        if (!jamSelesai) {
            alert("Jam selesai belum diisi.");
            return;
        }

        if (!durasi || Number(durasi) <= 0) {
            alert("Durasi harus lebih dari 0 menit.");
            return;
        }


        // =========================
        // GABUNG TANGGAL + JAM
        // =========================

        const tanggalDimulai =
            `${tanggalMulai}T${jamMulai}:00`;

        const tanggalSelesaiFull =
            `${tanggalSelesai}T${jamSelesai}:00`;


        // =========================
        // CEK WAKTU
        // =========================

        if (
            new Date(tanggalSelesaiFull) <=
            new Date(tanggalDimulai)
        ) {

            alert(
                "Tanggal dan jam selesai harus setelah waktu mulai."
            );

            return;
        }

        const resSimpan = await fetch("api/jadwal.php?aksi=simpan", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                ulanganid: Number(ulanganid),
                tanggal_dimulai: tanggalDimulai,
                tanggal_selesai: tanggalSelesaiFull,
                durasi: Number(durasi),
                status: statusAktif ? "aktif" : "nonaktif"
            }),
        });
        const hasilSimpan = await resSimpan.json();

        if (!hasilSimpan.ok) {
            throw new Error(hasilSimpan.pesan);
        }

        alert("Jadwal ulangan berhasil disimpan!");

        window.location.href =
            `kelola_soal.php?ulanganid=${ulanganid}`;

    } catch (error) {

        console.error("Gagal menyimpan jadwal:", error);

        alert(
            "Gagal menyimpan jadwal:\n" +
            error.message
        );
    }
}

function formatTanggal(date) {

    const tahun = date.getFullYear();

    const bulan =
        String(date.getMonth() + 1).padStart(2, "0");

    const hari =
        String(date.getDate()).padStart(2, "0");

    return `${tahun}-${bulan}-${hari}`;
}

function formatJam(date) {

    const jam =
        String(date.getHours()).padStart(2, "0");

    const menit =
        String(date.getMinutes()).padStart(2, "0");

    return `${jam}:${menit}`;
}