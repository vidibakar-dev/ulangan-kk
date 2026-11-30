document.addEventListener("DOMContentLoaded", async () => {

    // ==============================================
    // Durasi otomatis dari waktu mulai sampai selesai
    // (masih bisa diubah manual oleh guru)
    // ==============================================
    function hitungDurasi() {
        const mulai = document.getElementById("tanggalMulai").value;
        const selesai = document.getElementById("tanggalSelesai").value;
        const inputDurasi = document.getElementById("durasi");

        if (!inputDurasi) return;

        if (!mulai || !selesai) return;

        const menit = Math.round(
            (new Date(selesai) - new Date(mulai)) / 60000
        );

        if (menit > 0) inputDurasi.value = menit;
    }

    ["tanggalMulai", "tanggalSelesai"].forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener("input", hitungDurasi);
        el.addEventListener("change", hitungDurasi);
    });

    const selectMapel = document.getElementById("mapel");

    if (selectMapel) {

        try {

            const resMapel = await fetch("api/ulangan.php?aksi=mapel");
            const hasilMapel = await resMapel.json();

            if (!hasilMapel.ok) {
                console.error("Supabase error:", hasilMapel.pesan);
                throw new Error(hasilMapel.pesan);
            }

            const data = hasilMapel.mapel;

            console.log("Data mapel:", data);

            selectMapel.innerHTML =
                '<option value="">Pilih mata pelajaran</option>';

            data.forEach((mapel) => {

                const option = document.createElement("option");

                option.value = mapel.mapelid;
                option.textContent = mapel.nama_mapel;

                selectMapel.appendChild(option);

            });

        } catch (error) {

            console.error("Gagal mengambil mapel:", error);

            selectMapel.innerHTML =
                '<option value="">Gagal memuat mata pelajaran</option>';

        }

    }

    const tombolSimpan = document.querySelector(".save-btn");

    if (!tombolSimpan) return;

    tombolSimpan.addEventListener("click", async () => {

        try {

            const namaUlangan =
    document.getElementById("namaUlangan").value.trim();

const mapelid =
    document.getElementById("mapel").value;

const tanggalDimulai =
    document.getElementById("tanggalMulai").value;

const tanggalSelesai =
    document.getElementById("tanggalSelesai").value;

const durasi =
    document.getElementById("durasi").value;    

const deskripsi =
    document.getElementById("deskripsi").value.trim();


            if (!tanggalDimulai) {
    Notifikasi.peringatan("Tanggal dimulai belum diisi.");
    return;
}

if (!tanggalSelesai) {
    Notifikasi.peringatan("Tanggal selesai belum diisi.");
    return;
}

if (
    new Date(tanggalSelesai) <= new Date(tanggalDimulai)
) {
    Notifikasi.peringatan(
        "Waktu selesai harus setelah waktu mulai."
    );
    return;
}

if (!durasi || Number(durasi) <= 0) {
    Notifikasi.peringatan("Durasi ulangan belum diisi.");
    return;
}

            if (!namaUlangan) {
                Notifikasi.peringatan("Nama ulangan belum diisi.");
                return;
            }

            if (!mapelid) {
                Notifikasi.peringatan("Pilih mata pelajaran terlebih dahulu.");
                return;
            }

            const resBuat = await fetch("api/ulangan.php?aksi=tambah", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    mapelid: Number(mapelid),
                    nama_ujian: namaUlangan,
                    tanggal_dimulai: tanggalDimulai,
                    tanggal_selesai: tanggalSelesai,
                    durasi: Number(durasi),
                    deskripsi: deskripsi,
                    // kelas sasaran — sekarang benar-benar dikirim & disimpan
                    kelas: (document.getElementById("kelas") || {}).value || ""
                }),
            });
            const hasilBuat = await resBuat.json();

            if (!hasilBuat.ok) {
                console.error("Gagal membuat ulangan:", hasilBuat.pesan);
                throw new Error(hasilBuat.pesan);
            }

            const data = { ulanganid: hasilBuat.ulanganid };

            console.log("Ulangan berhasil dibuat:", data);

            window.location.href =
                `kelola_soal.php?ulanganid=${data.ulanganid}`;

        } catch (error) {

            console.error("Error:", error);

            Notifikasi.gagal(
                "Gagal membuat ulangan:\n" +
                error.message
            );

        }

    });

});