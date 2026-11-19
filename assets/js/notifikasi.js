// toast notifikasi Ujianku — pengganti alert() bawaan browser.
// pakai: Notifikasi.sukses("...") / .gagal / .peringatan / .info
(function () {
  var DURASI = { sukses: 4000, info: 5000, peringatan: 7000, gagal: 8000 };
  var MAKS_BARIS = 4;

  var IKON = {
    sukses:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="20 6 9 17 4 12"/></svg>',
    gagal:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true" focusable="false"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    peringatan:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><line x1="12" y1="7" x2="12" y2="13"/><circle cx="12" cy="17.4" r="1.5" fill="currentColor" stroke="none"/></svg>',
    info:
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><line x1="12" y1="11" x2="12" y2="16.5"/><circle cx="12" cy="7.4" r="1.5" fill="currentColor" stroke="none"/></svg>',
  };

  var TUTUP =
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true" focusable="false"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

  function wadah() {
    var w = document.getElementById("nt-wadah");
    if (!w) {
      w = document.createElement("div");
      w.id = "nt-wadah";
      document.body.appendChild(w);
    }
    return w;
  }

  function tutup(kartu) {
    if (!kartu || kartu.dataset.ntTutup === "1") return;
    kartu.dataset.ntTutup = "1";
    clearTimeout(kartu._ntTimer);
    kartu.classList.add("nt-keluar");
    setTimeout(function () {
      kartu.remove();
    }, 220);
  }

  function jadwalkanTutup(kartu, ms) {
    clearTimeout(kartu._ntTimer);
    kartu._ntTimer = setTimeout(function () {
      tutup(kartu);
    }, ms);
  }

  function tampil(tipe, pesan, opsi) {
    if (!document.body) return;
    opsi = opsi || {};

    var w = wadah();
    var kartu = document.createElement("div");
    kartu.className = "nt-kartu nt-" + tipe;
    kartu.setAttribute(
      "role",
      tipe === "gagal" || tipe === "peringatan" ? "alert" : "status"
    );

    var ikon = document.createElement("span");
    ikon.className = "nt-ikon";
    ikon.setAttribute("aria-hidden", "true");
    ikon.innerHTML = IKON[tipe] || IKON.info;

    var teks = document.createElement("div");
    teks.className = "nt-teks";
    if (opsi.judul) {
      var kuat = document.createElement("strong");
      kuat.className = "nt-judul";
      kuat.textContent = opsi.judul;
      teks.appendChild(kuat);
    }
    teks.appendChild(document.createTextNode(String(pesan == null ? "" : pesan)));

    var tombol = document.createElement("button");
    tombol.type = "button";
    tombol.className = "nt-tutup";
    tombol.setAttribute("aria-label", "Tutup notifikasi");
    tombol.innerHTML = TUTUP;
    tombol.addEventListener("click", function () {
      tutup(kartu);
    });

    kartu.appendChild(ikon);
    kartu.appendChild(teks);
    kartu.appendChild(tombol);
    w.appendChild(kartu);

    while (w.children.length > MAKS_BARIS) {
      var lawas = w.children[0];
      tutup(lawas);
      lawas.remove();
    }

    var sisa = opsi.durasi || DURASI[tipe] || 5000;
    jadwalkanTutup(kartu, sisa);

    kartu.addEventListener("mouseenter", function () {
      clearTimeout(kartu._ntTimer);
    });
    kartu.addEventListener("mouseleave", function () {
      jadwalkanTutup(kartu, 1600);
    });
    kartu.addEventListener("focusin", function () {
      clearTimeout(kartu._ntTimer);
    });
    kartu.addEventListener("focusout", function () {
      jadwalkanTutup(kartu, 1600);
    });
  }

  function konfirmasi(pesan, opsi) {
    opsi = opsi || {};
    return new Promise(function (selesai) {
      var fokusAwal = document.activeElement;

      var lapis = document.createElement("div");
      lapis.className = "nt-modal-lapis";

      var kartu = document.createElement("div");
      kartu.className = "nt-modal";
      kartu.setAttribute("role", "alertdialog");
      kartu.setAttribute("aria-modal", "true");

      var judul = document.createElement("h2");
      judul.className = "nt-modal-judul";
      judul.id = "nt-modal-judul";
      judul.textContent = opsi.judul || "Konfirmasi";
      kartu.setAttribute("aria-labelledby", judul.id);

      var isi = document.createElement("p");
      isi.className = "nt-modal-pesan";
      isi.id = "nt-modal-pesan";
      isi.textContent = String(pesan == null ? "" : pesan);
      kartu.setAttribute("aria-describedby", isi.id);

      var aksi = document.createElement("div");
      aksi.className = "nt-modal-aksi";

      var tombolBatal = document.createElement("button");
      tombolBatal.type = "button";
      tombolBatal.className = "nt-modal-btn nt-modal-btn--batal";
      tombolBatal.textContent = opsi.teksBatal || "Batal";

      var tombolYa = document.createElement("button");
      tombolYa.type = "button";
      tombolYa.className = "nt-modal-btn nt-modal-btn--ya";
      tombolYa.textContent = opsi.teksYa || "Ya, lanjutkan";

      var sudahTertutup = false;

      function tutup(jawaban) {
        if (sudahTertutup) return;
        sudahTertutup = true;
        document.removeEventListener("keydown", onKey, true);
        lapis.remove();
        if (fokusAwal && typeof fokusAwal.focus === "function") {
          try { fokusAwal.focus(); } catch (e) { /* abaikan */ }
        }
        selesai(jawaban);
      }

      function onKey(e) {
        if (e.key === "Escape") {
          e.preventDefault();
          tutup(false);
        }
      }

      tombolBatal.addEventListener("click", function () {
        tutup(false);
      });
      tombolYa.addEventListener("click", function () {
        tutup(true);
      });
      lapis.addEventListener("mousedown", function (e) {
        if (e.target === lapis) tutup(false);
      });

      aksi.appendChild(tombolBatal);
      aksi.appendChild(tombolYa);
      kartu.appendChild(judul);
      kartu.appendChild(isi);
      kartu.appendChild(aksi);
      lapis.appendChild(kartu);
      document.body.appendChild(lapis);
      document.addEventListener("keydown", onKey, true);
      tombolYa.focus();
    });
  }

  window.Notifikasi = {
    tampil: tampil,
    konfirmasi: konfirmasi,
    sukses: function (pesan, opsi) {
      tampil("sukses", pesan, opsi);
    },
    gagal: function (pesan, opsi) {
      tampil("gagal", pesan, opsi);
    },
    peringatan: function (pesan, opsi) {
      tampil("peringatan", pesan, opsi);
    },
    info: function (pesan, opsi) {
      tampil("info", pesan, opsi);
    },
  };
})();
