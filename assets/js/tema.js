// ======================================================
// tema.js — pengatur tema tampilan (Quizizz / Natural)
// Dimuat di <head> sebelum CSS supaya tema langsung kepakai
// tanpa kedipan. Pilihan disimpan di localStorage.
// ======================================================

(function () {

    if (window.__temaUjianku) return;
    window.__temaUjianku = true;

    var KUNCI = "tema-ujianku";
    var TEMA_VALID = { quiziz: 1, natural: 1, gelap: 1 };
    var TEMA_DEFAULT = "quiziz";

    // ---------- 1. pasang tema tersimpan SEKARANG (sebelum render) ----------
    function temaTersimpan() {
        try {
            var t = localStorage.getItem(KUNCI);
            return TEMA_VALID[t] ? t : TEMA_DEFAULT;
        } catch (e) {
            return TEMA_DEFAULT;
        }
    }

    function pasangTema(nama) {
        if (!TEMA_VALID[nama]) nama = TEMA_DEFAULT;
        if (nama === TEMA_DEFAULT) {
            document.documentElement.removeAttribute("data-tema");
        } else {
            document.documentElement.setAttribute("data-tema", nama);
        }
        try { localStorage.setItem(KUNCI, nama); } catch (e) { /* abaikan */ }
    }

    pasangTema(temaTersimpan());

    // ---------- 2. tombol pengatur mengambang (setelah halaman siap) ----------
    function buatPengatur() {

        if (document.querySelector(".pengatur-tema")) return;

        var wadah = document.createElement("div");
        wadah.className = "pengatur-tema";
        wadah.innerHTML =
            '<button type="button" class="pengatur-tema__tombol" ' +
            'aria-haspopup="true" aria-expanded="false" ' +
            'title="Ganti tema tampilan">🎨</button>' +
            '<div class="pengatur-tema__menu" hidden role="menu">' +
            '<p class="pengatur-tema__judul">Tema Tampilan</p>' +
            '<button type="button" class="pengatur-tema__pilih" data-pilih="quiziz" role="menuitemradio">' +
            '<span class="pengatur-tema__swatch pengatur-tema__swatch--quiziz" aria-hidden="true">🎈</span>' +
            '<span>Ceria <small>(Quizizz)</small></span></button>' +
            '<button type="button" class="pengatur-tema__pilih" data-pilih="natural" role="menuitemradio">' +
            '<span class="pengatur-tema__swatch pengatur-tema__swatch--natural" aria-hidden="true">🌿</span>' +
            '<span>Natural <small>(Bersih)</small></span></button>' +
            '<button type="button" class="pengatur-tema__pilih" data-pilih="gelap" role="menuitemradio">' +
            '<span class="pengatur-tema__swatch pengatur-tema__swatch--gelap" aria-hidden="true">🌙</span>' +
            '<span>Gelap <small>(Dark mode)</small></span></button>' +
            '</div>';

        document.body.appendChild(wadah);

        var tombol = wadah.querySelector(".pengatur-tema__tombol");
        var menu = wadah.querySelector(".pengatur-tema__menu");
        var pilihan = wadah.querySelectorAll(".pengatur-tema__pilih");

        function segarkanTanda() {
            var aktif = temaTersimpan();
            pilihan.forEach(function (p) {
                p.setAttribute("aria-pressed", String(p.dataset.pilih === aktif));
            });
        }

        function bukaTutup(paksa) {
            var buka = typeof paksa === "boolean"
                ? paksa
                : menu.hidden;
            menu.hidden = !buka;
            tombol.setAttribute("aria-expanded", String(buka));
            if (buka) segarkanTanda();
        }

        tombol.addEventListener("click", function () { bukaTutup(); });

        pilihan.forEach(function (p) {
            p.addEventListener("click", function () {
                pasangTema(p.dataset.pilih);
                segarkanTanda();
                bukaTutup(false);
            });
        });

        // tutup kalau klik di luar / tekan Esc
        document.addEventListener("click", function (e) {
            if (!menu.hidden && !wadah.contains(e.target)) bukaTutup(false);
        });
        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && !menu.hidden) bukaTutup(false);
        });

        segarkanTanda();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", buatPengatur);
    } else {
        buatPengatur();
    }
})();

/* ============================================================
   WATCHDOG KELANCARAN: ukur FPS sungguhan; kalau perangkat
   tidak kuat (rata-rata < 45 fps), pasang class "mode-hemat"
   → CSS mematikan semua animasi dekoratif agar scroll mulus.
   Dipasang 2x: saat halaman siap & saat scroll pertama dimulai.
   ============================================================ */
(function () {
    "use strict";
    if (window.__pengukurFps) return;
    window.__pengukurFps = true;

    var dipasang = false;
    function pasangHemat() {
        if (dipasang) return;
        dipasang = true;
        document.documentElement.classList.add("mode-hemat");
    }

    function ukur(durasi, selesai) {
        var jumlah = 0;
        var mulai = performance.now();
        (function hitung() {
            jumlah++;
            var lewat = performance.now() - mulai;
            if (lewat < durasi) requestAnimationFrame(hitung);
            else selesai((jumlah / lewat) * 1000);
        })();
    }

    function periksa(alasan) {
        // tab di latar belakang: rAF jarang, hasil bohong — lewati
        if (document.hidden) return;
        ukur(1200, function (fps) {
            if (fps < 45) pasangHemat();
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () { periksa("awal"); });
    } else {
        periksa("awal");
    }
    // periksa ulang saat pengguna mulai scroll (bisa berbeda dari saat diam)
    window.addEventListener("scroll", function cekScroll() {
        window.removeEventListener("scroll", cekScroll);
        if (!dipasang) periksa("scroll");
    }, { passive: true });
})();
