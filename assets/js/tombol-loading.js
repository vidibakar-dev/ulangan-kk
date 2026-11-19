// disabled tombol + spinner saat form submit (anti double-klik).
(function () {
  function spinner() {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true" focusable="false" style="width:1em;height:1em;animation:tl-putar .8s linear infinite"><path d="M12 3a9 9 0 1 0 9 9"/></svg>';
  }
  var css = document.createElement("style");
  css.textContent =
    "@keyframes tl-putar{100%{transform:rotate(360deg)}}" +
    ".tl-putar-style{pointer-events:none;opacity:.75}";
  document.head.appendChild(css);

  window.TombolLoading = {
    aktif: function (btn, teks) {
      if (!btn || btn.dataset.tlAktif === "1") return;
      btn.dataset.tlAktif = "1";
      btn.dataset.tlTeks = btn.innerHTML;
      btn.disabled = true;
      btn.classList.add("tl-putar-style");
      btn.innerHTML = spinner() + " " + (teks || "Memproses…");
    },
    mati: function (btn) {
      if (!btn || btn.dataset.tlAktif !== "1") return;
      btn.disabled = false;
      btn.classList.remove("tl-putar-style");
      btn.innerHTML = btn.dataset.tlTeks || btn.innerHTML;
      delete btn.dataset.tlAktif;
    },
  };

  document.addEventListener(
    "submit",
    function (e) {
      var form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      var btn =
        form.querySelector('[type="submit"]:not([disabled])') ||
        form.querySelector("button:not([disabled])");
      if (btn) window.TombolLoading.aktif(btn);
    },
    true
  );

  window.addEventListener("pageshow", function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('[data-tl-aktif="1"]').forEach(function (btn) {
      window.TombolLoading.mati(btn);
    });
  });
})();
