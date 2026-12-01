/* ============================================================
   gerak.js — bagian JS dari gerak.css

   Isinya sengaja SANGAT sedikit. Hampir semua gerak cukup CSS; yang
   butuh JS hanya dua:
     1. menandai perangkat yang minta "kurangi gerak"
     2. angka statistik menghitung naik dari 0

   Tidak ada yang disembunyikan di sini, jadi kalau berkas ini gagal
   dimuat (404, jaringan putus) halaman tetap tampil normal.
   ============================================================ */
(function () {
  "use strict";

  if (window.__gerakUjianku) return;
  window.__gerakUjianku = true;

  var akar = document.documentElement;
  var kurangi = false;
  try {
    kurangi = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  } catch (e) { /* browser lama: anggap tidak */ }

  if (kurangi) akar.classList.add("gerak-mati");

  /* ---------- 1. angka statistik: 0 -> nilai asli ---------- */
  // Hanya menyentuh simpul teks PERTAMA, karena .stat-number biasanya
  // berisi "<angka><span>label</span>". Kalau isinya bukan angka murni
  // (mis. "—" atau "-"), lewati saja.
  function hitungNaik(el) {
    var simpul = el.firstChild;
    if (!simpul || simpul.nodeType !== 3) return;
    var asli = simpul.textContent.trim();
    if (!/^\d{1,6}$/.test(asli)) return;
    var akhir = parseInt(asli, 10);
    if (akhir < 2) return;

    var mulai = null;
    var lama = 520;

    function langkah(waktu) {
      if (mulai === null) mulai = waktu;
      var p = Math.min(1, (waktu - mulai) / lama);
      var halus = 1 - Math.pow(1 - p, 3);   // ease-out kubik
      simpul.textContent = String(Math.round(akhir * halus));
      if (p < 1) {
        requestAnimationFrame(langkah);
      } else {
        simpul.textContent = asli;          // selalu balik ke nilai asli
      }
    }
    requestAnimationFrame(langkah);
  }

  function siap() {
    // Perangkat lambat (watchdog FPS) atau minta kurangi gerak:
    // jangan animasikan angka sama sekali.
    if (kurangi || akar.classList.contains("mode-hemat")) return;

    var daftar = document.querySelectorAll(".stat-number");
    for (var i = 0; i < daftar.length; i++) hitungNaik(daftar[i]);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", siap);
  } else {
    siap();
  }
})();