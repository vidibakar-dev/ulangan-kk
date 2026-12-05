(function () {
    "use strict";
    var KONFIG = {
        url: "https://daxzuykbvufbgjhiltxu.supabase.co",
        key: "sb_publishable_3znzq6GK_DHUiXebpoWeDw_bMSAHF51"
    };
    var _klien = null;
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
    async function login(peran, data) {
        var nama = String(
            data.nama || ""
        ).trim();
        var password = data.password || "";
        if (!nama || !password) {
            return {
                ok: false,
                pesan: "Nama dan password wajib diisi."
            };
        }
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
    function pasangLogikaLogin() {
        var form = document.querySelector(
            "form[data-peran]"
        );
        if (!form) {
            return;
        }
        var tombol = form.querySelector(
            'button[type="submit"]'
        );
        form.addEventListener(
            "submit",
            async function (e) {
                e.preventDefault();
                var peran =
                    form.dataset.peran;
                var data =
                    Object.fromEntries(
                        new FormData(form).entries()
                    );
                setLoading(
                    tombol,
                    true
                );
                var pesan =
                    document.querySelector(
                        "[data-pesan]"
                    );
                if (pesan) {
                    pesan.hidden = true;
                }
                var hasil =
                    await login(
                        peran,
                        data
                    );
                if (
                    hasil &&
                    hasil.ok
                ) {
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
                    if (
                        form.getAttribute("action")
                    ) {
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