// ============================================================
// Interaksi landing page Ujianku
// - sorotan titik mengikuti kursor (spotlight)
// - tombol magnetik
// - reveal saat elemen masuk layar (fallback jika scroll-driven
//   animation tidak didukung browser)
// ============================================================

(function () {
  "use strict";

  var halus = window.matchMedia("(prefers-reduced-motion: no-preference)").matches;

  document.body.classList.add("is-ready");

  // --- 1. Spotlight mengikuti kursor ---
  function pasangSpotlight() {
    if (!halus) return;
    var queued = false, x = 50, y = 50;
    window.addEventListener("pointermove", function (e) {
      x = e.clientX; y = e.clientY;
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

  // --- 2. Tombol magnetik ---
  function pasangMagnet() {
    if (!halus) return;
    document.querySelectorAll("[data-magnet]").forEach(function (el) {
      el.addEventListener("pointermove", function (e) {
        var rect = el.getBoundingClientRect();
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

  // --- 3. Reveal saat masuk layar (fallback) ---
  function pasangReveal() {
    if (!halus) return;
    var didukung =
      typeof CSS !== "undefined" &&
      CSS.supports &&
      CSS.supports("(animation-timeline: view()) and (animation-range: entry)");
    if (didukung) return;

    document.body.classList.add("reveal-js");
    var daftar = document.querySelectorAll(".reveal");
    if (!daftar.length) return;

    var pengamat = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add("is-in");
          pengamat.unobserve(en.target);
        }
      });
    }, { threshold: 0.15, rootMargin: "0px 0px -8% 0px" });

    daftar.forEach(function (el) { pengamat.observe(el); });
  }

  pasangSpotlight();
  pasangMagnet();
  pasangReveal();
})();