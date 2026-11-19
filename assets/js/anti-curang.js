// Anti-curang untuk halaman ujian (ulangan.php).
// Blokir salin/tempel, klik kanan, seleksi teks, screenshot (PrintScreen),
// pindah tab/jendela (jendela mengambang), DevTools, simpan/cetak halaman.
// Tiap pelanggaran dicatat ke server: siswa dapat peringatan tiap kali,
// dan saat mencapai batas yang disetel guru ujian selesai otomatis.
(function () {
  "use strict";

  if (!document.getElementById("areaUjian")) return;

  var params = new URLSearchParams(window.location.search);
  var ULANGANID =
    params.get("ulanganid") ||
    sessionStorage.getItem("ulanganid");
  if (!ULANGANID) return;

  var jumlah = 0;
  var maksimal = 5;
  var ujianSiap = false;
  var ujianMati = false;
  var modalTerbuka = false;
  var pernahHeuristik = false;
  var terakhir = {};

  var COOLDOWN = {
    "berpindah tab/jendela atau membuka aplikasi lain": 4000,
    "membuka alat pengembang (DevTools)": 6000
  };

  // -------------------------------------------
  // GAYA + ELEMEN
  // -------------------------------------------

  var gaya = document.createElement("style");
  gaya.textContent = [
    "#ac-badge{position:fixed;bottom:14px;right:14px;z-index:70;display:none;background:#111;color:#ffd60a;border:2px solid #111;border-radius:999px;padding:8px 15px;font:700 13px/1 Arial,sans-serif;letter-spacing:.3px}",
    "#ac-tutup{position:fixed;inset:0;background:#fff9d9;z-index:90;display:none}",
    "body.ac-tertutup #ac-tutup{display:block}",
    "#ac-modal{position:fixed;inset:0;z-index:100;background:rgba(17,17,17,.55);display:none;align-items:center;justify-content:center;padding:20px}",
    "#ac-modal.tampil{display:flex}",
    "#ac-modal .ac-kartu{background:#fff;border:3px solid #111;border-radius:16px;box-shadow:7px 7px 0 #111;max-width:430px;width:100%;padding:26px;text-align:center;font-family:Arial,sans-serif}",
    "#ac-modal h3{margin:0 0 8px;font-size:21px;color:#111}",
    "#ac-modal .ac-jenis{margin:4px 0;color:#a00;font-size:15px;font-weight:700}",
    "#ac-modal .ac-nomor{display:inline-block;background:#ffd60a;border:2px solid #111;border-radius:999px;padding:5px 14px;font-weight:700;margin:8px 0;font-size:14px}",
    "#ac-modal .ac-pesan{margin:6px 0 0;color:#444;font-size:14px;line-height:1.55}",
    "#ac-modal .ac-ok{margin-top:14px;border:2px solid #111;background:#ffd60a;padding:12px 26px;border-radius:10px;font-weight:700;font-size:15px;cursor:pointer}",
    "#ac-berhenti{position:fixed;inset:0;z-index:120;background:#111;color:#fff;display:none;align-items:center;justify-content:center;padding:24px;text-align:center;font-family:Arial,sans-serif}",
    "#ac-berhenti.tampil{display:flex}",
    "#ac-berhenti .ac-kotak{max-width:480px}",
    "#ac-berhenti h2{color:#ffd60a;font-size:25px;margin:0 0 12px}",
    "#ac-berhenti p{font-size:16px;line-height:1.6;margin:8px 0}",
    "#ac-berhenti .ac-status{color:#ffd60a;font-weight:700}",
    "body.ac-kunci{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}",
    "body.ac-kunci img{-webkit-user-drag:none}"
  ].join("");
  document.head.appendChild(gaya);
  document.body.insertAdjacentHTML(
    "beforeend",
    '<div id="ac-badge"></div>' +
      '<div id="ac-tutup"></div>' +
      '<div id="ac-modal"><div class="ac-kartu">' +
      "<h3>Peringatan Pelanggaran</h3>" +
      '<p class="ac-jenis" id="ac-jenis"></p>' +
      '<span class="ac-nomor" id="ac-nomor"></span>' +
      '<p class="ac-pesan">Jangan berpindah jendela/tab, menyalin teks, mengambil screenshot, ' +
      "atau membuka aplikasi lain selama ujian. " +
      "Jika pelanggaran mencapai batas, ujian akan otomatis selesai.</p>" +
      '<button type="button" class="ac-ok" id="ac-ok">Saya Mengerti</button>' +
      "</div></div>" +
      '<div id="ac-berhenti"><div class="ac-kotak">' +
      "<h2>Ujian Dihentikan Otomatis</h2>" +
      '<p id="ac-alasan"></p>' +
      '<p class="ac-status" id="ac-status">Menyimpan jawaban...</p>' +
      "</div></div>"
  );

  document.body.classList.add("ac-kunci");

  var elBadge = document.getElementById("ac-badge");
  var elModal = document.getElementById("ac-modal");
  var elJenis = document.getElementById("ac-jenis");
  var elNomor = document.getElementById("ac-nomor");
  var elBerhenti = document.getElementById("ac-berhenti");
  var elAlasan = document.getElementById("ac-alasan");
  var elStatus = document.getElementById("ac-status");

  document.getElementById("ac-ok").addEventListener("click", function () {
    modalTerbuka = false;
    elModal.classList.remove("tampil");
  });

  // -------------------------------------------
  // TAMPILAN
  // -------------------------------------------

  function perbaruiBadge() {
    elBadge.textContent =
      "Pelanggaran: " + jumlah + "/" + maksimal;
    elBadge.style.display = jumlah > 0 ? "block" : "none";
  }

  function tampilkanPeringatan(jenis) {
    if (ujianMati) return;
    elJenis.textContent = jenis;
    elNomor.textContent =
      "Pelanggaran " + jumlah + " dari " + maksimal;
    modalTerbuka = true;
    elModal.classList.add("tampil");
  }

  function tampilkanBerhenti(alasan) {
    modalTerbuka = false;
    elModal.classList.remove("tampil");
    document.body.classList.remove("ac-tertutup");
    elAlasan.textContent = alasan;
    elStatus.textContent = "Menyimpan jawaban...";
    elBerhenti.classList.add("tampil");
  }

  // -------------------------------------------
  // KOMUNIKASI KE SERVER
  // -------------------------------------------

  async function ambilInfo() {
    try {
      var res = await fetch(
        "api/pelanggaran.php?aksi=ambil&ulanganid=" +
          encodeURIComponent(ULANGANID)
      );
      var data = await res.json();
      if (data.ok) {
        jumlah = Number(data.jumlah) || 0;
        maksimal = Number(data.maksimal) || 5;
      }
    } catch (e) {
      /* server belum bisa dihubungi: pakai nilai awal */
    }
    perbaruiBadge();

    // data kadang datang setelah ujian tampil — cek ulang batasnya.
    if (jumlah >= maksimal) {
      akhiriOtomatis(
        "Pelanggaran mencapai batas " +
          jumlah +
          "/" +
          maksimal +
          ". Ujian dihentikan otomatis."
      );
    }
  }

  // akhiri ujian sekarang (dipanggil saat batas pelanggaran tercapai)
  async function akhiriOtomatis(alasan) {
    if (ujianMati || !ujianSiap || !window.selesaiUjian) return;
    ujianMati = true;
    tampilkanBerhenti(alasan);
    try {
      await window.selesaiUjian(true);
    } catch (e) {
      elStatus.textContent = "Gagal menyimpan jawaban: " + e.message;
    }
  }

  async function kirimLapor(jenis) {
    try {
      var res = await fetch(
        "api/pelanggaran.php?aksi=lapor",
        {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            ulanganid: Number(ULANGANID),
            jenis: jenis
          })
        }
      );
      return await res.json();
    } catch (e) {
      return null;
    }
  }

  function masihCooldown(jenis) {
    var cd = COOLDOWN[jenis] || 1500;
    var t = Date.now();
    if (terakhir[jenis] && t - terakhir[jenis] < cd) {
      return true;
    }
    terakhir[jenis] = t;
    return false;
  }

  // -------------------------------------------
  // ALUR PELAPORAN / PENYELESAIAN OTOMATIS
  // -------------------------------------------

  async function lapor(jenis) {
    if (ujianMati) return;
    if (masihCooldown(jenis)) return;

    var akanMentok = jumlah + 1 >= maksimal;
    var alasan =
      "Pelanggaran " +
      Math.min(jumlah + 1, maksimal) +
      " dari " +
      maksimal +
      ": " +
      jenis +
      ".";

    // Pelanggaran terakhir: akhiri ujian dulu (jawaban sempat disimpan),
    // sambil laporan pelanggarannya tetap dikirim.
    if (akanMentok && ujianSiap) {
      var laporan = kirimLapor(jenis);
      await akhiriOtomatis(
        alasan +
          " Ujian dihentikan karena pelanggaran mencapai batas."
      );
      try {
        await laporan;
      } catch (e) {
        /* abaikan */
      }
      return;
    }

    var data = await kirimLapor(jenis);

    if (data && data.ok) {
      jumlah = Number(data.jumlah) || jumlah + 1;
      maksimal = Number(data.maksimal) || maksimal;
      perbaruiBadge();

      if (data.selesai) {
        await akhiriOtomatis(
          "Pelanggaran mencapai batas " +
            jumlah +
            "/" +
            maksimal +
            ". Ujian dihentikan otomatis."
        );
        return;
      }
    } else {
      // server tidak terjangkau: tetap beri peringatan lokal
      jumlah++;
      perbaruiBadge();
      if (jumlah >= maksimal) {
        await akhiriOtomatis(
          "Pelanggaran mencapai batas " +
            jumlah +
            "/" +
            maksimal +
            ". Ujian dihentikan otomatis."
        );
        return;
      }
    }

    tampilkanPeringatan(jenis);
  }

  // ujian baru tampil
  document.addEventListener("ujian:siap", function () {
    ujianSiap = true;
    if (jumlah >= maksimal) {
      akhiriOtomatis(
        "Pelanggaran mencapai batas " +
          jumlah +
          "/" +
          maksimal +
          ". Ujian dihentikan otomatis."
      );
    }
  });

  // -------------------------------------------
  // DETEKSI PELANGGARAN
  // -------------------------------------------

  function dilarang(e) {
    e.preventDefault();
  }

  document.addEventListener("copy", function (e) {
    dilarang(e);
    lapor("menyalin teks soal/jawaban");
  });

  document.addEventListener("cut", function (e) {
    dilarang(e);
    lapor("memotong teks");
  });

  document.addEventListener("paste", function (e) {
    dilarang(e);
    lapor("menempel jawaban dari aplikasi lain");
  });

  document.addEventListener("contextmenu", function (e) {
    dilarang(e);
    lapor("klik kanan");
  });

  document.addEventListener("dragstart", dilarang);

  document.addEventListener("selectstart", function (e) {
    var t = e.target;
    if (
      t &&
      (t.tagName === "INPUT" || t.tagName === "TEXTAREA")
    ) {
      return;
    }
    dilarang(e);
  });

  document.addEventListener("keydown", function (e) {
    var k = String(e.key || "").toLowerCase();
    var ctrl = e.ctrlKey || e.metaKey;

    if (e.key === "F12") {
      dilarang(e);
      lapor("membuka alat pengembang (DevTools)");
      return;
    }
    if (ctrl && e.shiftKey && (k === "i" || k === "j" || k === "c")) {
      dilarang(e);
      lapor("membuka alat pengembang (DevTools)");
      return;
    }
    if (ctrl && k === "u") {
      dilarang(e);
      lapor("melihat kode sumber halaman");
      return;
    }
    if (ctrl && (k === "c" || k === "x")) {
      dilarang(e);
      lapor("menyalin teks soal/jawaban");
      return;
    }
    if (ctrl && k === "v") {
      dilarang(e);
      lapor("menempel jawaban dari aplikasi lain");
      return;
    }
    if (ctrl && k === "a") {
      dilarang(e);
      lapor("memilih semua teks");
      return;
    }
    if (ctrl && k === "p") {
      dilarang(e);
      lapor("mencetak halaman ujian");
      return;
    }
    if (ctrl && k === "s") {
      dilarang(e);
      lapor("menyimpan halaman ujian");
      return;
    }
    if (ctrl && (k === "l" || k === "t" || k === "n")) {
      dilarang(e);
      lapor("membuka jendela/tab browser");
      return;
    }
    if (ctrl && k === "w") {
      dilarang(e);
      lapor("menutup tab ujian");
      return;
    }
    if (k === "f5" || (ctrl && k === "r")) {
      dilarang(e);
      lapor("memuat ulang halaman ujian");
      return;
    }
    if (k === "printscreen") {
      lapor("mengambil screenshot layar");
      // bersihkan clipboard supaya hasil screenshot tidak bisa ditempel
      setTimeout(function () {
        try {
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(
              "Ujianku - dilarang menyalin isi ujian."
            );
          }
        } catch (e) {
          /* browser menolak */
        }
      }, 250);
      return;
    }
  });

  function pindahLayar() {
    if (ujianMati) return;
    document.body.classList.add("ac-tertutup");
    lapor("berpindah tab/jendela atau membuka aplikasi lain");
  }

  function kembaliFokus() {
    document.body.classList.remove("ac-tertutup");
  }

  window.addEventListener("blur", pindahLayar);
  window.addEventListener("focus", kembaliFokus);

  document.addEventListener("visibilitychange", function () {
    if (document.hidden) {
      pindahLayar();
    } else {
      kembaliFokus();
    }
  });

  // DevTools dok (membuat area halaman mengecil drastis) — cukup dilaporkan sekali.
  setInterval(function () {
    if (ujianMati || pernahHeuristik) return;
    var dw = window.outerWidth - window.innerWidth;
    var dh = window.outerHeight - window.innerHeight;
    if (dw > 240 || dh > 330) {
      pernahHeuristik = true;
      lapor("membuka alat pengembang (DevTools)");
    }
  }, 2500);

  // -------------------------------------------
  // MULAI
  // -------------------------------------------

  ambilInfo();
})();
