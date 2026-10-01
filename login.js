// login guru & siswa, tanpa hash. pakai rpc login_user (login_rpc.sql)
(function () {
  "use strict";

  var KONFIG = {
    url: "https://daxzuykbvufbgjhiltxu.supabase.co",
    key: "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImRheHp1eWtidnVmYmdqaGlsdHh1Iiwicm9sZSI6IkFub24iLCJpYXQiOjE3OTA1NTQyNjAsImV4cCI6MjEwNjEzMDI2MH0.mFkgXmCFgiBR-NTrUKGcKAMZEE5iHf88A7Ah_6wuQb8"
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

  // cek akun ke database
  async function login(peran, data) {
    var nama = String(data.nama || "").trim();
    var password = data.password || "";

    if (!nama || !password) {
      return {
        ok: false,
        pesan: "Nama dan password wajib diisi."
      };
    }

    var kelas = peran === "siswa"
      ? String(data.kelas || "").trim()
      : null;

    if (peran === "siswa" && !kelas) {
      return {
        ok: false,
        pesan: "Kelas wajib diisi untuk siswa."
      };
    }

    var hasil;

    try {
      hasil = await getSupabase().rpc("login_user", {
        p_peran: peran,
        p_nama: nama,
        p_kelas: kelas,
        p_password: password
      });
    } catch (err) {
      return {
        ok: false,
        pesan: "Tidak bisa menghubungi database. Cek jaringan lalu coba lagi."
      };
    }

    if (hasil.error) {
      return {
        ok: false,
        pesan: "Gagal memeriksa akun: " + hasil.error.message
      };
    }

    var akun = (hasil.data || [])[0];

    if (!akun) {
      return {
        ok: false,
        pesan: "Nama, kelas, atau password salah."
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

  var halus = window.matchMedia(
    "(prefers-reduced-motion: no-preference)"
  ).matches;

  function pasangSpotlight() {
    var simpul = document.querySelector(".bg-spot");

    if (!simpul || !halus) return;

    var queued = false;
    var x = 50;
    var y = 50;

    window.addEventListener(
      "pointermove",
      function (e) {
        x = e.clientX;
        y = e.clientY;

        document.body.classList.add("is-pointer");

        if (queued) return;

        queued = true;

        requestAnimationFrame(function () {
          document.documentElement.style.setProperty(
            "--mx",
            x + "px"
          );

          document.documentElement.style.setProperty(
            "--my",
            y + "px"
          );

          queued = false;
        });
      },
      {
        passive: true
      }
    );
  }

  function pasangMagnet() {
    if (!halus) return;

    document.querySelectorAll("[data-magnet]").forEach(function (el) {
      var rect = el.getBoundingClientRect();

      var ro = new ResizeObserver(function () {
        rect = el.getBoundingClientRect();
      });

      ro.observe(el);

      el.addEventListener("pointermove", function (e) {
        rect = el.getBoundingClientRect();

        var dx =
          (e.clientX - (rect.left + rect.width / 2)) /
          rect.width;

        var dy =
          (e.clientY - (rect.top + rect.height / 2)) /
          rect.height;

        el.style.setProperty(
          "--tx",
          (dx * 8).toFixed(2) + "px"
        );

        el.style.setProperty(
          "--ty",
          (dy * 6).toFixed(2) + "px"
        );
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

    // tombol intip password
    var inputPassword = form.querySelector(
      'input[type="password"]'
    );

    var tombolMata = form.querySelector(
      "[data-toggle-password]"
    );

    if (inputPassword && tombolMata) {
      tombolMata.addEventListener("click", function () {
        var tertutup =
          inputPassword.type === "password";

        inputPassword.type =
          tertutup ? "text" : "password";

        tombolMata.setAttribute(
          "aria-pressed",
          String(tertutup)
        );

        tombolMata.setAttribute(
          "aria-label",
          tertutup
            ? "Sembunyikan password"
            : "Tampilkan password"
        );

        tombolMata.classList.toggle(
          "is-visible",
          tertutup
        );
      });
    }

    function sinkronAria(el) {
      if (!el || !el.matches) return;

      el.setAttribute(
        "aria-invalid",
        el.matches(":user-invalid")
          ? "true"
          : "false"
      );
    }

    form.addEventListener(
      "blur",
      function (e) {
        sinkronAria(e.target);
      },
      true
    );

    form.addEventListener("input", function (e) {
      if (
        e.target.hasAttribute &&
        e.target.hasAttribute("aria-invalid")
      ) {
        sinkronAria(e.target);
      }
    });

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

    form.addEventListener(
      "submit",
      async function (e) {
        e.preventDefault();

        sembunyikanPesan();

        if (!form.checkValidity()) {
          form.reportValidity();
          return;
        }

        var peran = form.dataset.peran;

        var data = Object.fromEntries(
          new FormData(form).entries()
        );

        var tombol = form.querySelector(
          'button[type="submit"]'
        );

        var isiTombol = tombol
          ? tombol.querySelector(".cta__label")
          : null;

        var asal = isiTombol
          ? isiTombol.textContent
          : "";

        if (tombol) {
          tombol.disabled = true;
        }

        if (isiTombol) {
          isiTombol.textContent = "Memeriksa…";
        }

        try {
          var hasil = await login(peran, data);

          // kalau berhasil masuk
          if (hasil && hasil.ok) {

            // Simpan data siswa yang sedang login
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
            }

            tampilPesan(
              "Berhasil masuk. Halo, " +
              ((hasil.akun && hasil.akun.nama) || data.nama) +
              "!",
              "sukses"
            );

            // pindah halaman
            setTimeout(function () {

              if (peran === "siswa") {
                window.location.href = "ujian-siswa.html";
              } else {
                window.location.href = "dashboard-guru.html";
              }

            }, 800);

          } else {

            tampilPesan(
              (hasil && hasil.pesan) || "Login gagal.",
              "gagal"
            );
          }

        } catch (err) {

          console.error(err);

          tampilPesan(
            "Terjadi kesalahan saat menghubungi database.",
            "gagal"
          );

        } finally {

          if (tombol) {
            tombol.disabled = false;
          }

          if (isiTombol) {
            isiTombol.textContent = asal;
          }
        }
      }
    );
  }

  if (document.readyState === "loading") {

    document.addEventListener(
      "DOMContentLoaded",
      pasangLogikaLogin
    );

  } else {

    pasangLogikaLogin();
  }

  // Bisa dipakai file lain
  window.getSupabase = getSupabase;
  window.login = login;

})();