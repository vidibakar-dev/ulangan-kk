// ============================================================
// Logika halaman login guru & siswa - TIDAK memakai hash password.
// Mandiri (tanpa import) supaya tidak bentrok dengan db.js / index.js
// milik kode Node demo. Halaman menentukan peran lewat
// <form data-peran="guru|siswa">.
//
// Catatan: Tabel "users" di Supabase punya kolom
//   userid, nama, password, kelas, peran ('guru' | 'siswa')
// Password disimpan apa adanya (contoh: "guru123"), tanpa hash.
// Penyambungan ke database belum dipasang; lihat fungsi login()
// di bawah untuk titik sambungnya.
// ============================================================

(function () {
  "use strict";

  // --- Konfigurasi Supabase ---
  var KONFIG = {
    url: "https://daxzuykbvufbgjhiltxu.supabase.co",
    key: "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImRheHp1eWtidnVmYmdqaGlsdHh1Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3OTA1NTQyNjAsImV4cCI6MjEwNjEzMDI2MH0.mFkgXmCFgiBR-NTrUKGcKAMZEE5iHf88A7Ah_6wuQb8"
  };

  var _klien = null;
  function getSupabase() {
    if (_klien) return _klien;
    if (typeof supabase === "undefined" || !supabase.createClient) {
      throw new Error("Pustaka supabase-js belum termuat.");
    }
    _klien = supabase.createClient(KONFIG.url, KONFIG.key);
    return _klien;
  }

  // --- Titik sambung ke database (BELUM dipasang) ---
  // Nanti tinggal ganti isi fungsi ini, misalnya:
  //
  //   var hasil = await getSupabase()
  //     .from("users")
  //     .select("userid, nama, kelas, peran, password")
  //     .eq("nama", data.nama)
  //     .eq("peran", peran)
  //     .limit(1);
  //   var akun = hasil.data && hasil.data[0];
  //   if (!akun || akun.password !== data.password) { ... salah ... }
  //   // untuk siswa, tambah .eq("kelas", data.kelas)
  async function login(peran, data) {
    console.log("[login.js] Data login siap dikirim:", { peran: peran, data: data });
    return { ok: false, pesan: "Penyambungan ke database belum dipasang." };
  }

  function pasangLogikaLogin() {
    var form = document.querySelector("form[data-peran]");
    if (!form) return;

    // 1. Toggle lihat/sembunyikan password
    var inputPassword = form.querySelector('input[type="password"]');
    var tombolMata = form.querySelector("[data-toggle-password]");
    if (inputPassword && tombolMata) {
      tombolMata.addEventListener("click", function () {
        var tertutup = inputPassword.type === "password";
        inputPassword.type = tertutup ? "text" : "password";
        tombolMata.setAttribute("aria-pressed", String(tertutup));
        tombolMata.setAttribute(
          "aria-label",
          tertutup ? "Sembunyikan password" : "Tampilkan password"
        );
        tombolMata.classList.toggle("is-visible", tertutup);
      });
    }

    // 2. Sinkronkan aria-invalid dengan :user-invalid (aksesibilitas)
    function sinkronAria(el) {
      if (!el || !el.matches) return;
      el.setAttribute(
        "aria-invalid",
        el.matches(":user-invalid") ? "true" : "false"
      );
    }
    form.addEventListener("blur", function (e) { sinkronAria(e.target); }, true);
    form.addEventListener("input", function (e) {
      if (e.target.hasAttribute && e.target.hasAttribute("aria-invalid")) {
        sinkronAria(e.target);
      }
    });

    // 3. Kotak pesan
    var kotakPesan = form.querySelector("[data-pesan]");
    function tampilPesan(teks, jenis) {
      if (!kotakPesan) return;
      kotakPesan.textContent = teks;
      kotakPesan.className = "pesan " + (jenis || "");
      kotakPesan.hidden = false;
    }
    function sembunyikanPesan() {
      if (!kotakPesan) return;
      kotakPesan.hidden = true;
      kotakPesan.textContent = "";
      kotakPesan.className = "pesan";
    }

    // 4. Kirim form
    form.addEventListener("submit", async function (e) {
      e.preventDefault();
      sembunyikanPesan();

      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }

      var peran = form.dataset.peran;
      var data = Object.fromEntries(new FormData(form).entries());

      var tombol = form.querySelector('button[type="submit"]');
      var labelAsli = tombol ? tombol.textContent : "";
      if (tombol) {
        tombol.disabled = true;
        tombol.textContent = "Memeriksa…";
      }

      try {
        var hasil = await login(peran, data);
        if (hasil && hasil.ok) {
          tampilPesan(
            "Berhasil masuk. Halo, " + ((hasil.akun && hasil.akun.nama) || data.nama) + "!",
            "sukses"
          );
        } else {
          tampilPesan((hasil && hasil.pesan) || "Login gagal.", "gagal");
        }
      } catch (err) {
        console.error(err);
        tampilPesan("Terjadi kesalahan saat menghubungi database.", "gagal");
      } finally {
        if (tombol) {
          tombol.disabled = false;
          tombol.textContent = labelAsli;
        }
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", pasangLogikaLogin);
  } else {
    pasangLogikaLogin();
  }

  window.getSupabase = getSupabase;
  window.login = login;
})();