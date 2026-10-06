document.addEventListener("DOMContentLoaded", async () => {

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
    alert("Tanggal dimulai belum diisi.");
    return;
}

if (!tanggalSelesai) {
    alert("Tanggal selesai belum diisi.");
    return;
}

if (!durasi) {
    alert("Durasi ulangan belum diisi.");
    return;
}

            if (!namaUlangan) {
                alert("Nama ulangan belum diisi.");
                return;
            }

            if (!mapelid) {
                alert("Pilih mata pelajaran terlebih dahulu.");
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
                    deskripsi: deskripsi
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

            alert(
                "Gagal membuat ulangan:\n" +
                error.message
            );

        }

    });

});