// ======================================================
// tema.js — pengatur tema tampilan (Quizizz / Natural)
// Dimuat di <head> sebelum CSS supaya tema langsung kepakai
// tanpa kedipan. Pilihan disimpan di localStorage.
// ======================================================

(function () {

    if (window.__temaUjianku) return;
    window.__temaUjianku = true;

    var KUNCI = "tema-ujianku";
    var TEMA_VALID = { quiziz: 1, natural: 1, gelap: 1, kaca: 1 };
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
        sinkronBar(nama);
        try { localStorage.setItem(KUNCI, nama); } catch (e) { /* abaikan */ }
    }

    // ---------- 1b. samakan warna bar browser & kontrol bawaan ----------
    // Tanpa ini: di HP bar browser tetap kuning walau tema gelap, dan
    // scrollbar / komponen bawaan tetap versi terang. Itu yang membuat
    // pergantian tema terlihat "tidak sinkron".
    var WARNA_BAR = { quiziz: "#FFD60A", natural: "#FFFFFF", gelap: "#0E1116", kaca: "#EDF0F8" };

    function sinkronBar(nama) {
        var warna = WARNA_BAR[nama] || WARNA_BAR.quiziz;

        // kalau halaman punya top bar, pakai warna aslinya supaya benar-benar nyambung
        var bar = document.querySelector(".gtop, .topbar, .site-header, body > header");
        if (bar) {
            var c = getComputedStyle(bar).backgroundColor;
            // hanya pakai kalau benar-benar solid — warna transparan diabaikan browser
            var m = /rgba?\(([^)]+)\)/.exec(c || "");
            if (m) {
                var p = m[1].split(",").map(function (x) { return parseFloat(x); });
                var alfa = p.length > 3 ? p[3] : 1;
                if (alfa >= 0.9) warna = "rgb(" + p[0] + ", " + p[1] + ", " + p[2] + ")";
            }
        }

        var meta = document.querySelector('meta[name="theme-color"]');
        if (!meta) {
            meta = document.createElement("meta");
            meta.setAttribute("name", "theme-color");
            (document.head || document.documentElement).appendChild(meta);
        }
        meta.setAttribute("content", warna);

        // kontrol bawaan (scrollbar, date picker, select) ikut versi tema
        document.documentElement.style.colorScheme = (nama === "gelap") ? "dark" : "";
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
            '<button type="button" class="pengatur-tema__pilih" data-pilih="kaca" role="menuitemradio">' +
            '<span class="pengatur-tema__swatch pengatur-tema__swatch--kaca" aria-hidden="true">🫧</span>' +
            '<span>Kaca <small>(Liquid Glass)</small></span></button>' +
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

        // top bar baru ada sekarang; samakan warna bar sekali lagi
        sinkronBar(temaTersimpan());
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

    /* JANGAN mengukur saat animasi masuk halaman masih berjalan.
       Animasi masuk (gerak.css) memakai ~1,5 detik pertama; selama itu
       FPS memang turun walaupun perangkatnya kuat. Kalau diukur langsung,
       HP menengah bisa salah ditandai "hemat" lalu SEMUA animasi dimatikan
       permanen — persis kebalikan dari yang diinginkan.
       Jadi tunggu animasi selesai, baru ukur kondisi diam. */
    var siapUkur = false;
    var tunggu = 1650;

    function mulai() {
        setTimeout(function () {
            siapUkur = true;
            periksa("awal");
        }, tunggu);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", mulai);
    } else {
        mulai();
    }
    // periksa ulang saat pengguna mulai scroll (bisa berbeda dari saat diam)
    window.addEventListener("scroll", function cekScroll() {
        window.removeEventListener("scroll", cekScroll);
        // Kalau masih menunggu animasi masuk, jangan ukur: pemeriksaan
        // "awal" yang sudah dijadwalkan akan mengambil alih.
        if (!dipasang && siapUkur) periksa("scroll");
    }, { passive: true });
})();
