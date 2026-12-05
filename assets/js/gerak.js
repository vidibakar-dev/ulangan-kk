(function () {
  "use strict";
  if (window.__gerakUjianku) return;
  window.__gerakUjianku = true;
  var akar = document.documentElement;
  var kurangi = false;
  try {
    kurangi = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  } catch (e) { }
  if (kurangi) akar.classList.add("gerak-mati");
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
      var halus = 1 - Math.pow(1 - p, 3);
      simpul.textContent = String(Math.round(akhir * halus));
      if (p < 1) {
        requestAnimationFrame(langkah);
      } else {
        simpul.textContent = asli;
      }
    }
    requestAnimationFrame(langkah);
  }
  function siap() {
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