// ======================================================
// LOGIN GURU & SISWA
// Supabase RPC: login_user
// ======================================================

(function () {
    "use strict";

    // ======================================================
    // KONFIGURASI SUPABASE
    // ======================================================

    var KONFIG = {
        url: "https://daxzuykbvufbgjhiltxu.supabase.co",
        key: "sb_publishable_3znzq6GK_DHUiXebpoWeDw_bMSAHF51"
    };

    var _klien = null;

    // ======================================================
    // CONNECT SUPABASE
    // ======================================================

    function getSupabase() {
        if (_klien) {
            return _klien;
        }

        if (
            typeof supabase === "undefined" ||
            !supabase.createClient
        ) {
            throw new Error(
                "Pustaka supabase-js belum termuat."
            );
        }

        _klien = supabase.createClient(
            KONFIG.url,
            KONFIG.key
        );

        return _klien;
    }

    // ======================================================
    // FUNGSI LOGIN
    // ======================================================

    async function login(peran, data) {

        var nama = String(
            data.nama || ""
        ).trim();

        var password = data.password || "";

        // Cek nama dan password
        if (!nama || !password) {
            return {
                ok: false,
                pesan: "Nama dan password wajib diisi."
            };
        }

        // ==================================================
        // KELAS SISWA
        // ==================================================

        var kelas = null;

        if (peran === "siswa") {

            kelas = String(
                data.kelas || ""
            ).trim();

            if (!kelas) {
                return {
                    ok: false,
                    pesan: "Kelas wajib diisi untuk siswa."
                };
            }
        }

        // ==================================================
        // PANGGIL RPC SUPABASE
        // ==================================================

        var hasil;

        try {

            hasil = await getSupabase().rpc(
                "login_user",
                {
                    p_peran: peran,
                    p_nama: nama,
                    p_kelas: kelas,
                    p_password: password
                }
            );

        } catch (err) {

            console.error(
                "Error login:",
                err
            );

            return {
                ok: false,
                pesan:
                    "Tidak bisa menghubungi database. Cek jaringan lalu coba lagi."
            };
        }

        // ==================================================
        // CEK ERROR SUPABASE
        // ==================================================

        if (hasil.error) {

            console.error(
                "Supabase RPC error:",
                hasil.error
            );

            return {
                ok: false,
                pesan:
                    "Gagal memeriksa akun: " +
                    hasil.error.message
            };
        }

        // ==================================================
        // AMBIL DATA AKUN
        // ==================================================

        var akun = (hasil.data || [])[0];

        if (!akun) {

            return {
                ok: false,
                pesan:
                    (peran === "siswa"
                        ? "Nama, kelas, atau password salah."
                        : "Nama atau password salah.")
            };
        }

        // ==================================================
        // LOGIN BERHASIL
        // ==================================================

        return {
            ok: true,

            akun: {
                userid: akun.userid,
                nama: akun.nama,
                kelas: akun.kelas,
                peran: akun.peran
            }
        };
    }

    // ======================================================
    // MENAMPILKAN PESAN
    // ======================================================

    function tampilPesan(teks, tipe) {

        var pesan = document.querySelector(
            "[data-pesan]"
        );

        if (!pesan) {
            return;
        }

        pesan.textContent = teks;

        pesan.classList.remove(
            "sukses",
            "gagal"
        );

        pesan.classList.add(tipe);

        pesan.hidden = false;
    }

    // ======================================================
    // LOADING TOMBOL
    // ======================================================

    function setLoading(button, loading) {

        if (!button) {
            return;
        }

        if (loading) {

            button.dataset.teksAsli =
                button.textContent;

            button.textContent =
                "Memproses...";

            button.disabled = true;

        } else {

            button.textContent =
                button.dataset.teksAsli ||
                "Masuk";

            button.disabled = false;
        }
    }

    // ======================================================
    // LOGIKA FORM LOGIN
    // ======================================================

    function pasangLogikaLogin() {

        var form = document.querySelector(
            "form[data-peran]"
        );

        // Kalau tidak ada form login
        if (!form) {
            return;
        }

        var tombol = form.querySelector(
            'button[type="submit"]'
        );

        // ==================================================
        // EVENT SUBMIT
        // ==================================================

        form.addEventListener(
            "submit",
            async function (e) {

                // Hentikan submit biasa
                e.preventDefault();

                // ==================================================
                // AMBIL PERAN
                // ==================================================

                var peran =
                    form.dataset.peran;

                // ==================================================
                // AMBIL DATA FORM
                // ==================================================

                var data =
                    Object.fromEntries(
                        new FormData(form).entries()
                    );

                // ==================================================
                // LOADING
                // ==================================================

                setLoading(
                    tombol,
                    true
                );

                // ==================================================
                // HILANGKAN PESAN LAMA
                // ==================================================

                var pesan =
                    document.querySelector(
                        "[data-pesan]"
                    );

                if (pesan) {
                    pesan.hidden = true;
                }

                // ==================================================
                // PROSES LOGIN
                // ==================================================

                var hasil =
                    await login(
                        peran,
                        data
                    );

                // ==================================================
                // LOGIN BERHASIL
                // ==================================================

                if (
                    hasil &&
                    hasil.ok
                ) {

                    // ==================================================
                    // SIMPAN DATA SISWA
                    // ==================================================

                    if (peran === "siswa") {

                        sessionStorage.setItem(
                            "nama_siswa",
                            hasil.akun.nama
                        );

                        sessionStorage.setItem(
                            "kelas",
                            hasil.akun.kelas
                        );

                        sessionStorage.setItem(
                            "userid",
                            hasil.akun.userid
                        );

                        sessionStorage.setItem(
                            "peran",
                            hasil.akun.peran
                        );

                        console.log(
                            "Data siswa tersimpan:",
                            {
                                nama: hasil.akun.nama,
                                kelas: hasil.akun.kelas,
                                userid: hasil.akun.userid,
                                peran: hasil.akun.peran
                            }
                        );
                    }

                    // ==================================================
                    // SIMPAN DATA GURU
                    // ==================================================

                    if (peran === "guru") {

                        sessionStorage.setItem(
                            "nama_guru",
                            hasil.akun.nama
                        );

                        sessionStorage.setItem(
                            "userid",
                            hasil.akun.userid
                        );

                        sessionStorage.setItem(
                            "peran",
                            hasil.akun.peran
                        );
                    }

                    // ==================================================
                    // JIKA FORM PUNYA ACTION PHP
                    // ==================================================

                    if (
                        form.getAttribute("action")
                    ) {

                        /*
                         * PENTING:
                         * sessionStorage SUDAH disimpan
                         * sebelum form dikirim.
                         */

                        form.submit();

                        return;
                    }

                 

                    tampilPesan(

                        "Berhasil masuk. Halo, " +
                        (
                            hasil.akun.nama ||
                            data.nama
                        ) +
                        "!",

                        "sukses"
                    );


                    setTimeout(
                        function () {

                            var tujuan =
                                peran === "siswa"
                                    ? "siswa.php"
                                    : (peran === "admin" ? "admin.php" : "guru.php");

                            window.location.href = tujuan;

                        },
                        800
                    );

                    return;
                }


                tampilPesan(

                    (
                        hasil &&
                        hasil.pesan
                    ) ||
                    "Login gagal.",

                    "gagal"
                );

                setLoading(
                    tombol,
                    false
                );
            }
        );
    }


    // ==================================================
    // MATA: tampilkan / sembunyikan password
    // ==================================================

    function pasangMataPassword() {
        var tombol = document.querySelector("[data-toggle-password]");
        if (!tombol) return;

        var wadah = tombol.parentElement;
        var input = (wadah && wadah.querySelector("input")) ||
            document.getElementById("password");
        if (!input) return;

        tombol.addEventListener("click", function () {
            var tampil = input.type === "password";
            input.type = tampil ? "text" : "password";
            tombol.classList.toggle("is-visible", tampil);
            tombol.setAttribute("aria-pressed", tampil ? "true" : "false");
            tombol.setAttribute(
                "aria-label",
                tampil ? "Sembunyikan password" : "Tampilkan password"
            );
        });
    }


    if (
        document.readyState ===
        "loading"
    ) {

        document.addEventListener(
            "DOMContentLoaded",
            pasangLogikaLogin
        );

        document.addEventListener(
            "DOMContentLoaded",
            pasangMataPassword
        );

    } else {

        pasangLogikaLogin();
        pasangMataPassword();
    }



    window.getSupabase =
        getSupabase;

    window.login =
        login;

})();