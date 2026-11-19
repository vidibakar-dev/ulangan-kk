// meter kekuatan password: PaswordMeter.ikat(input) atau auto [data-password-meter].
(function () {
  function skor(kata) {
    var s = 0;
    if (kata.length >= 8) s++;
    if (kata.length >= 12) s++;
    if (/[a-z]/.test(kata) && /[A-Z]/.test(kata)) s++;
    if (/\d/.test(kata)) s++;
    if (/[^A-Za-z0-9]/.test(kata)) s++;
    return s;
  }
  var LABEL = ["Sangat lemah", "Lemah", "Sedang", "Kuat", "Sangat kuat"];
  var WARNA = ["#C62828", "#C62828", "#B45309", "#0F7A3D", "#0F7A3D"];

  function buatMeter(input) {
    var id = "pm-" + Math.random().toString(36).slice(2, 8);
    var wadah = document.createElement("div");
    wadah.className = "pm-wadah kosong";
    wadah.innerHTML =
      '<div class="pm-garis" aria-hidden="true"><i class="pm-isi"></i></div>' +
      '<span class="pm-label" id="' + id + '" role="status" aria-live="polite"></span>';
    input.setAttribute("aria-describedby", id);
    input.insertAdjacentElement("afterend", wadah);
    var isi = wadah.querySelector(".pm-isi");
    var label = wadah.querySelector(".pm-label");
    var gaya = document.createElement("style");
    gaya.textContent =
      ".pm-wadah{margin:8px 0 12px}" +
      ".pm-wadah.kosong{display:none}" +
      ".pm-garis{height:9px;border:1.5px solid color-mix(in oklab, var(--ink-2,#4B4B4B) 55%, transparent);border-radius:999px;background:color-mix(in oklab, var(--paper,#fff) 86%, var(--ink,#161616) 14%);overflow:hidden}" +
      ".pm-isi{display:block;height:100%;width:0;background:#C62828;transition:width .2s ease,background .2s ease}" +
      ".pm-label{display:block;margin-top:6px;font-size:.78rem;font-weight:700;color:var(--ink-2,#3c3c3c)}";
    document.head.appendChild(gaya);

    input.addEventListener("input", function () {
      var kata = input.value;
      wadah.classList.toggle("kosong", !kata);
      if (!kata) {
        isi.style.width = "0";
        label.textContent = "";
        return;
      }
      var n = Math.min(skor(kata), 5);
      isi.style.width = (n / 5) * 100 + "%";
      isi.style.background = WARNA[n - 1];
      label.textContent = "Kekuatan: " + LABEL[n - 1];
    });
  }

  window.PaswordMeter = { ikat: buatMeter };

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("input[type=password][data-password-meter]").forEach(buatMeter);
  });
})();
