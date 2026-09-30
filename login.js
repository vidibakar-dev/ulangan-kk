// ============================================================
// Logika halaman login guru & siswa - TIDAK memakai hash password.
// Mandiri (tanpa import) supaya tidak bentrok dengan db.js / index.js
// milik kode Node demo. Halaman menentukan peran lewat
// <form data-peran="guru|siswa">.
//
// Catatan: Tabel "users" di Supabase punya kolom
//   userid, nama, password, kelas, peran ('guru' | 'siswa')
// Password disimpan apa adanya (contoh: "guru123"), tanpa hash.
// Login mencocokkan peran + nama + password langsung ke tabel "users".
// Menambah akun: jalankan `npm run seed` (lihat seeds.js) atau
// tempel seed_users.sql di Supabase SQL Editor.
// ============================================================

(function () {
  "use strict";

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

  // --- Sambungan ke database (tabel "users") ---
  // Mencocokkan nama + password (tanpa hash) sesuai peran.
  // Untuk siswa, kelas juga harus cocok.
  async function login(peran, data) {
    var nama = String(data.nama || "").trim();
    var password = data.password || "";
    if (!nama || !password) {
      return { ok: false, pesan: "Nama dan password wajib diisi." };
    }

    var hasil;
    try {
      hasil = await getSupabase()
        .from("users")
        .select("userid, nama, kelas, peran, password")
        .eq("peran", peran)
        .ilike("nama", nama)
        .limit(10);
    } catch (err) {
      return { ok: false, pesan: "Tidak bisa menghubungi database. Cek jaringan lalu coba lagi." };
    }

    if (hasil.error) {
      return { ok: false, pesan: "Gagal membaca data: " + hasil.error.message };
    }

    var daftar = hasil.data || [];

    if (peran === "siswa") {
      var kelas = String(data.kelas || "").trim().toLowerCase();
      daftar = daftar.filter(function (a) {
        return String(a.kelas || "").trim().toLowerCase() === kelas;
      });
    }

    var akun = daftar.find(function (a) {
      return String(a.password) === password;
    });

    if (!akun) {
      return { ok: false, pesan: "Nama, kelas, atau password salah." };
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

  var halus = window.matchMedia("(prefers-reduced-motion: no-preference)").matches;

  // --- Efek 1: sorotan titik (spotlight) mengikuti kursor ---
  function pasangSpotlight() {
    var simpul = document.querySelector(".bg-spot");
    if (!simpul || !halus) return;
    var queued = false;
    var x = 50, y = 50;
    window.addEventListener("pointermove", function (e) {
      x = e.clientX;
      y = e.clientY;
      document.body.classList.add("is-pointer");
      if (queued) return;
      queued = true;
      requestAnimationFrame(function () {
        document.documentElement.style.setProperty("--mx", x + "px");
        document.documentElement.style.setProperty("--my", y + "px");
        queued = false;
      });
    }, { passive: true });
  }

  // --- Efek 2: tombol magnetik mengikuti kursor ---
  function pasangMagnet() {
    if (!halus) return;
    document.querySelectorAll("[data-magnet]").forEach(function (el) {
      var rect = el.getBoundingClientRect();
      var ro = new ResizeObserver(function () { rect = el.getBoundingClientRect(); });
      ro.observe(el);
      el.addEventListener("pointermove", function (e) {
        rect = el.getBoundingClientRect();
        var dx = (e.clientX - (rect.left + rect.width / 2)) / rect.width;
        var dy = (e.clientY - (rect.top + rect.height / 2)) / rect.height;
        el.style.setProperty("--tx", (dx * 8).toFixed(2) + "px");
        el.style.setProperty("--ty", (dy * 6).toFixed(2) + "px");
      });
      el.addEventListener("pointerleave", function () {
        el.style.setProperty("--tx", "0px");
        el.style.setProperty("--ty", "0px");
      });
    });
  }

  function pasangLogikaLogin() {
    document.body.classList.add("is-ready");
    pasangSpotlight();
    pasangMagnet();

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
      kotakPesan.className = "msg " + (jenis || "");
      kotakPesan.hidden = false;
    }
    function sembunyikanPesan() {
      if (!kotakPesan) return;
      kotakPesan.hidden = true;
      kotakPesan.textContent = "";
      kotakPesan.className = "msg";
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
      var isiTombol = tombol && tombol.querySelector(".cta__label");
      var asal = isiTombol ? isiTombol.textContent : "";
      if (tombol) tombol.disabled = true;
      if (isiTombol) isiTombol.textContent = "Memeriksa…";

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
        if (tombol) tombol.disabled = false;
        if (isiTombol) isiTombol.textContent = asal;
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