document.addEventListener("DOMContentLoaded", async () => {
    const params = new URLSearchParams(window.location.search);
    const ulanganid = params.get("ulanganid");

    if (!ulanganid) {
        Notifikasi.gagal("ID ulangan tidak ditemukan.");
        return;
    }

    await tampilkanDataUlangan(ulanganid);

    const tombolPreview = document.getElementById("btnPreviewUjian");
    if (tombolPreview) {
        tombolPreview.href =
            `ulangan.php?ulanganid=${ulanganid}&latihan=1`;
    }

    // hitung ulang durasi setiap waktu mulai/selesai diubah
    ["tanggalMulai", "jamMulai", "tanggalSelesai", "jamSelesai"].forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener("input", hitungDurasi);
        el.addEventListener("change", hitungDurasi);
    });

    const tombolSimpan = document.querySelector(".save-btn");

    tombolSimpan.addEventListener("click", async () => {
        await simpanJadwal(ulanganid);
    });

    const tombolBatal = document.querySelector(".cancel-btn");

    tombolBatal.addEventListener("click", (e) => {
        e.preventDefault();
        window.location.href = `kelola_soal.php?ulanganid=${ulanganid}`;
    });

    const inputKode = document.getElementById("kodeRuang");
    if (inputKode) {
        inputKode.addEventListener("input", () => {
            inputKode.value = inputKode.value.replace(/\D/g, "");
        });
    }

    const tombolAcakKode = document.getElementById("acakKodeBtn");
    if (tombolAcakKode) {
        tombolAcakKode.addEventListener("click", () => {
            const el = document.getElementById("kodeRuang");
            if (el) el.value = String(Math.floor(100000 + Math.random() * 900000));
        });
    }

    const tombolSalinKode = document.getElementById("salinKodeBtn");
    if (tombolSalinKode) {
        tombolSalinKode.addEventListener("click", async () => {
            const el = document.getElementById("kodeRuang");
            const nilai = el ? el.value.trim() : "";
            if (!nilai) {
                Notifikasi.peringatan("Belum ada kode untuk disalin.");
                return;
            }
            try {
                await navigator.clipboard.writeText(nilai);
                Notifikasi.sukses("Kode ruang disalin.");
            } catch (e) {
                Notifikasi.peringatan("Gagal menyalin otomatis. Kode: " + nilai);
            }
        });
    }
});

async function tampilkanDataUlangan(ulanganid) {
    try {
        // data diambil lewat API PHP (pakai service key), bukan langsung ke Supabase:
        // kunci anon tidak punya izin baca tabel ulangan, dulu form jadi kosong.
        const res = await fetch(
            "api/jadwal.php?aksi=ambil&ulanganid=" + encodeURIComponent(ulanganid),
            { credentials: "same-origin", cache: "no-store" }
        );
        const jawab = await res.json().catch(() => null);
        if (!jawab || !jawab.ok) {
            throw new Error((jawab && jawab.pesan) || "data jadwal tidak bisa dimuat");
        }

        const data = jawab.data;

        const info = document.querySelectorAll(
            ".jadwal-info .info-item strong"
        );

        if (info.length >= 2) {
            info[0].textContent = data.nama_ujian || "-";
            info[1].textContent = data.nama_mapel || "-";
        }

        const mulai = bagianWaktu(data.tanggal_dimulai);
        if (mulai) {
            document.getElementById("tanggalMulai").value = mulai.tanggal;
            document.getElementById("jamMulai").value = mulai.jam;
        }

        const selesai = bagianWaktu(data.tanggal_selesai);
        if (selesai) {
            document.getElementById("tanggalSelesai").value = selesai.tanggal;
            document.getElementById("jamSelesai").value = selesai.jam;
        }

        const maks = document.getElementById("maksPelanggaran");
        if (maks) maks.value = data.maks_pelanggaran ?? 5;

        const kkm = document.getElementById("kkm");
        if (kkm) kkm.value = data.kkm ?? 75;

        const status = document.getElementById("statusUlangan");
        if (status) status.checked = data.status === "aktif";

        const game = document.getElementById("modeGame");
        if (game) game.checked = !!data.game_aktif;

        const pembahasan = document.getElementById("bukaPembahasan");
        if (pembahasan) pembahasan.checked = !!data.buka_pembahasan;

        const acak = document.getElementById("acakSoal");
        if (acak) acak.checked = !!data.acak_soal;

    const acakOpsi = document.getElementById("acakOpsi");
    if (acakOpsi) acakOpsi.checked = !!data.acak_opsi;

    const kodeRuang = document.getElementById("kodeRuang");
    if (kodeRuang) kodeRuang.value = data.kode_ruang ?? "";

    // durasi pengerjaan disimpan terpisah dari jendela ujian — jangan dihitung
    // ulang saat halaman dimuat, nanti nilai 30 menit berubah jadi 7 hari.
    const durasiEl = document.getElementById("durasi");
    if (durasiEl && data.durasi) durasiEl.value = data.durasi;

    } catch (error) {
        console.error("Gagal mengambil data ulangan:", error);
        Notifikasi.gagal(
            "Gagal mengambil data ulangan: " + error.message
        );
    }
}

// ambil bagian tanggal & jam dari string waktu. Server (api/jadwal.php) sudah
// mengirimnya dalam waktu lokal (WIB), jadi tampilkan apa adanya.
function bagianWaktu(teks) {
    const cocok = String(teks || "").match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
    if (!cocok) return null;
    return {
        tanggal: `${cocok[1]}-${cocok[2]}-${cocok[3]}`,
        jam: `${cocok[4]}:${cocok[5]}`,
    };
}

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

        const maksPelanggaran =
            Number(
                document.getElementById("maksPelanggaran").value
            );

        const statusAktif =
            document.getElementById("statusUlangan").checked;

        const kodeRuangEl =
            document.getElementById("kodeRuang");

        const kodeRuangNilai = kodeRuangEl
            ? kodeRuangEl.value.replace(/\D/g, "").trim()
            : "";

        if (kodeRuangNilai && !/^\d{4,8}$/.test(kodeRuangNilai)) {
            Notifikasi.peringatan(
                "Kode ruang harus 4-8 digit angka atau dikosongkan."
            );
            return;
        }

        if (!tanggalMulai) {
            Notifikasi.peringatan("Tanggal mulai belum diisi.");
            return;
        }

        if (!jamMulai) {
            Notifikasi.peringatan("Jam mulai belum diisi.");
            return;
        }

        if (!tanggalSelesai) {
            Notifikasi.peringatan("Tanggal selesai belum diisi.");
            return;
        }

        if (!jamSelesai) {
            Notifikasi.peringatan("Jam selesai belum diisi.");
            return;
        }

        if (!durasi || Number(durasi) <= 0) {
            Notifikasi.peringatan("Durasi harus lebih dari 0 menit.");
            return;
        }

        if (
            !maksPelanggaran ||
            maksPelanggaran < 1 ||
            maksPelanggaran > 100
        ) {
            Notifikasi.peringatan(
                "Batas pelanggaran harus antara 1 sampai 100."
            );
            return;
        }

        const kkmEl = document.getElementById("kkm");
        const kkmNilai = kkmEl && kkmEl.value !== ""
            ? Number(kkmEl.value)
            : 75;

        if (!Number.isFinite(kkmNilai) || kkmNilai < 0 || kkmNilai > 100) {
            Notifikasi.peringatan("KKM harus antara 0 sampai 100.");
            return;
        }

        const tanggalDimulai =
            `${tanggalMulai}T${jamMulai}:00`;

        const tanggalSelesaiFull =
            `${tanggalSelesai}T${jamSelesai}:00`;



        if (
            new Date(tanggalSelesaiFull) <=
            new Date(tanggalDimulai)
        ) {

            Notifikasi.peringatan(
                "Tanggal dan jam selesai harus setelah waktu mulai."
            );

            return;
        }

        const balasan = await fetch("api/jadwal.php?aksi=simpan", {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                ulanganid: Number(ulanganid),
                tanggal_dimulai: tanggalDimulai,
                tanggal_selesai: tanggalSelesaiFull,
                durasi: Number(durasi),
                status: statusAktif ? "aktif" : "nonaktif",
                maks_pelanggaran: maksPelanggaran,
                game_aktif: document.getElementById("modeGame").checked,
                buka_pembahasan: document.getElementById("bukaPembahasan").checked,
                acak_soal: document.getElementById("acakSoal").checked,
                acak_opsi: document.getElementById("acakOpsi").checked,
                kode_ruang: kodeRuangNilai,
                kkm: kkmNilai,
            }),
        });

        const hasil = await balasan.json().catch(() => null);

        if (!hasil || !hasil.ok) {
            throw new Error(
                (hasil && hasil.pesan) || "server menolak jadwal"
            );
        }

        Notifikasi.sukses("Jadwal ulangan berhasil disimpan!");

        window.location.href =
            `kelola_soal.php?ulanganid=${ulanganid}`;

    } catch (error) {

        console.error("Gagal menyimpan jadwal:", error);

        Notifikasi.gagal(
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

function hitungDurasi() {
    const tanggalMulai = document.getElementById("tanggalMulai").value;
    const jamMulai = document.getElementById("jamMulai").value;
    const tanggalSelesai = document.getElementById("tanggalSelesai").value;
    const jamSelesai = document.getElementById("jamSelesai").value;
    const inputDurasi = document.getElementById("durasi");

    if (!tanggalMulai || !jamMulai ||
        !tanggalSelesai || !jamSelesai) {
        inputDurasi.value = "";
        return;
    }

    const mulai = new Date(`${tanggalMulai}T${jamMulai}`);
    const selesai = new Date(`${tanggalSelesai}T${jamSelesai}`);

    const menit = Math.round((selesai - mulai) / 60000);

    inputDurasi.value = menit > 0 ? menit : "";
}
