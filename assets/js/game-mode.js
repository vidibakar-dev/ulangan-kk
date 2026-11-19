// Mode game (Quizizz-style) untuk ulangan.php.
// Aktif jika guru menyalakan game_aktif; ulangan.php memanggil lewat event "ujian:game".
// Skor mengikuti game-skor.js: poin kecepatan, streak, cap 100/soal, nilai dari poin.
(function () {
  "use strict";

  var WAktIF = { umpan: 2600, board: 2400, hitung: 800 };

  var state = null;
  var audioCtx = null;
  var timerSoal = null;
  var pollId = null;
  var umpanTimer = null;
  var boardTimer = null;
  var tickTerakhir = null;

  document.addEventListener("ujian:game", function (e) {
    mulaiGame((e && e.detail) || {});
  });

  // -------------------------------------------
  // UTIL
  // -------------------------------------------

  function akar() {
    return document.getElementById("areaGame");
  }

  function esc(t) {
    if (typeof escapeHTML === "function") return escapeHTML(t);
    var d = document.createElement("div");
    d.textContent = t == null ? "" : String(t);
    return d.innerHTML;
  }

  function muatCss() {
    if (document.getElementById("gm-css")) return;
    var link = document.createElement("link");
    link.id = "gm-css";
    link.rel = "stylesheet";
    link.href = "assets/css/game.css";
    document.head.appendChild(link);
  }

  function bersihkanInterval() {
    if (timerSoal) { clearInterval(timerSoal); timerSoal = null; }
    if (umpanTimer) { clearTimeout(umpanTimer); umpanTimer = null; }
    if (boardTimer) { clearTimeout(boardTimer); boardTimer = null; }
  }

  // -------------------------------------------
  // SUARA (web audio, tanpa file)
  // -------------------------------------------

  function suaraAktif() {
    return localStorage.getItem("gm_suara") !== "0";
  }

  function bunyi(tipe) {
    if (!suaraAktif()) return;
    try {
      audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
      var t = audioCtx.currentTime;
      var g = audioCtx.createGain();
      g.connect(audioCtx.destination);
      function nada(freq, mulai, dur, jenis, vol) {
        var o = audioCtx.createOscillator();
        o.type = jenis || "sine";
        o.frequency.value = freq;
        o.connect(g);
        g.gain.setValueAtTime(vol || 0.12, t + mulai);
        g.gain.exponentialRampToValueAtTime(0.0001, t + mulai + dur);
        o.start(t + mulai);
        o.stop(t + mulai + dur + 0.03);
      }
      if (tipe === "benar") { nada(740, 0, 0.12); nada(1180, 0.1, 0.16); }
      else if (tipe === "salah") { nada(160, 0, 0.3, "square", 0.08); }
      else if (tipe === "tick") { nada(1000, 0, 0.05, "sine", 0.06); }
      else if (tipe === "streak") { nada(880, 0, 0.1); nada(1175, 0.09, 0.1); nada(1568, 0.18, 0.16); }
      else if (tipe === "mulai") { nada(523, 0, 0.12); nada(659, 0.11, 0.12); nada(784, 0.22, 0.2); }
    } catch (e) { /* audio diblokir browser */ }
  }

  // -------------------------------------------
  // MULAI
  // -------------------------------------------

  function mulaiGame(detail) {
    if (state) return;
    muatCss();

    var info = document.querySelector(".info");
    if (info) info.style.display = "none";

    state = {
      soal: typeof semuaSoal !== "undefined" ? semuaSoal : [],
      durasi: Number(detail.durasi) || 60,
      nama: typeof detail.nama === "string" ? detail.nama : "",
      bukaPembahasan: detail.bukaPembahasan === true,
      avatar: bacaAvatarCache(),
      dps: 0,
      idx: 0,
      poin: 0,
      benar: 0,
      streak: 0,
      fifty: true,
      tambahWaktu: true,
      kaliDua: true,
      x2Aktif: false,
      deadline: 0,
      terkunci: false,
      selesai: false
    };
    state.dps = GameSkor.detikPerSoal(state.durasi, state.soal.length);

    window.UJIAN_GAME = { aktif: true, poin: 0, benar: 0, nilai: null };
    segarkanAvatar();

    layarMulai();
  }

  function ikon(path, mod) {
    return '<span class="gm-aturan-ikon' + (mod ? " " + mod : "") + '" aria-hidden="true">' +
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">' +
      path + "</svg></span>";
  }

  function layarMulai() {
    var judulEl = document.getElementById("judulUlangan");
    var judul = ((state.nama || (judulEl && judulEl.textContent)) || "Ulangan").trim() || "Ulangan";

    akar().innerHTML =
      '<div class="gm-mulai-kartu">' +
      '<div class="gm-mulai-kiri">' +
      '<span class="gm-cek" aria-hidden="true"></span>' +
      '<svg class="gm-kiri-hias" viewBox="0 0 200 300" aria-hidden="true" focusable="false" preserveAspectRatio="xMidYMid slice">' +
      '<path d="M44 44l4.5 11 11 4.5-11 4.5-4.5 11-4.5-11-11-4.5 11-4.5z" fill="#FFD60A"/>' +
      '<circle cx="166" cy="66" r="7" fill="none" stroke="#FFD60A" stroke-width="2.5"/>' +
      '<path d="M170 238h16M178 230v16" stroke="#FF9F43" stroke-width="3.5" stroke-linecap="round"/>' +
      '<circle cx="40" cy="250" r="3.5" fill="#FF9F43"/>' +
      "</svg>" +
      '<span class="gm-ghost" aria-hidden="true">' + state.dps + "</span>" +
      '<span class="gm-mulai-chip">Mode game</span>' +
      '<h1 class="gm-mulai-judul">' + esc(judul) + "</h1>" +
      '<p class="gm-mulai-meta">' + state.soal.length + " soal</p>" +
      "</div>" +
      '<div class="gm-mulai-kanan">' +
      '<h2 class="gm-aturan-judul">Aturan main</h2>' +
      '<ul class="gm-aturan">' +
      "<li>" + ikon('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') +
      "<span>" + state.dps + " detik untuk tiap soal</span></li>" +
      "<li>" + ikon('<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>') +
      "<span>Makin cepat jawab, makin besar poinnya</span></li>" +
      "<li>" + ikon('<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.4-.5-2-1-3-1.1-2.1-.2-4.1 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.2.4-2.3 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>', 'gm-aturan-ikon--api') +
      "<span>3 benar beruntun = poin x1.5, 5 = x2</span></li>" +
      "<li>" + ikon('<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/>') +
      "<span>Nilai akhir dihitung dari total poin</span></li>" +
      "</ul>" +
      '<button type="button" class="gm-mulai-btn" id="gm-mulai">' +
      '<svg class="gm-mulai-main" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z"/></svg>' +
      "Mulai</button>" +
      "</div>" +
      "</div>";

    document.getElementById("gm-mulai").addEventListener("click", function () {
      try {
        audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
        if (audioCtx.state === "suspended") audioCtx.resume();
      } catch (e) { /* abaikan */ }
      hitungMundur(3);
    });
    document.getElementById("gm-mulai").focus();
  }

  function hitungMundur(n) {
    akar().innerHTML = '<div class="gm-mulai-kartu"><div class="gm-hitung" id="gm-hitung" role="status" aria-live="polite">' + n + "</div></div>";
    if (n <= 0) {
      pollId = setInterval(kirimPoin, 20000);
      layarSoal();
      return;
    }
    bunyi("tick");
    setTimeout(function () { hitungMundur(n - 1); }, WAktIF.hitung);
  }

  // -------------------------------------------
  // LAYAR SOAL
  // -------------------------------------------

  function layarSoal() {
    if (state.selesai) return;
    var soal = state.soal[state.idx];
    if (!soal) { layarRangkum(); return; }
    state.terkunci = false;
    tickTerakhir = null;

    var pilihan = (soal.jawaban || []).slice().sort(function (a, b) {
      return String(a.pilihan).localeCompare(String(b.pilihan));
    });
    var huruf = ["A", "B", "C", "D", "E", "F"];
    var tipe = soal.tipe_soal || "pilihan ganda";
    var isKompleks = tipe === "kompleks";
    var isIsian = tipe === "isian";

    var html =
      '<div class="gm-baratas">' +
      '<span class="gm-pill">Soal <b>' + (state.idx + 1) + "/" + state.soal.length + "</b></span>" +
      '<span class="gm-pill gm-pill--poin">Poin <b id="gm-poin">' + state.poin + "</b></span>" +
      (state.streak > 1 ? '<span class="gm-pill gm-pill--streak">' + svgIkon('<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.4-.5-2-1-3-1.1-2.1-.2-4.1 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.2.4-2.3 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>') + "Streak <b>" + state.streak + "</b></span>" : "") +
      '<button type="button" class="gm-suara" id="gm-suara" aria-pressed="' + (suaraAktif() ? "true" : "false") + '">' +
      (suaraAktif() ? "🔊 Suara" : "🔇 Suara") +
      "</button>" +
      "</div>" +
      '<div class="gm-waktu">' +
      '<div class="gm-waktu-track" aria-hidden="true"><div class="gm-waktu-isi" id="gm-bar"></div></div>' +
      '<span class="gm-detik" id="gm-detik" role="timer">' + state.dps + "</span>" +
      "</div>" +
      '<div class="gm-kartu">' +
      '<div class="gm-nomor">Soal ' + (state.idx + 1) + " dari " + state.soal.length + "</div>" +
      '<div class="gm-pertanyaan" id="gm-pertanyaan" tabindex="-1">' + esc(soal.pertanyaan) + "</div>";

    if (soal.gambar) {
      html += '<img class="gm-foto" src="' + esc(soal.gambar) + '" alt="Foto soal">';
    }

    html += '<div class="gm-pilihan">';
    if (isIsian) {
      html +=
        '<label class="gm-isian-label" for="gm-isian">Ketik jawaban singkatmu</label>' +
        '<input type="text" class="gm-isian" id="gm-isian" placeholder="Ketik di sini..." maxlength="200" autocomplete="off">' +
        '<button type="button" class="gm-jawab-kirim" id="gm-kirim-isi">Jawab</button>';
    } else if (isKompleks) {
      html += '<div class="gm-petunjuk">Boleh pilih lebih dari satu, lalu kunci jawabanmu.</div>';
      pilihan.forEach(function (j, i) {
        html +=
          '<button type="button" class="gm-jawab gm-banyak" data-pilihan="' + esc(j.pilihan) + '" aria-pressed="false">' +
          '<span class="gm-huruf">' + (huruf[i] || "?") + "</span>" +
          "<span><b>" + esc(j.pilihan) + ".</b> " + esc(j.isi_jawaban) + "</span>" +
          "</button>";
      });
      html += '<button type="button" class="gm-jawab-kirim" id="gm-kunci">Kunci Jawaban</button>';
    } else {
      pilihan.forEach(function (j, i) {
        html +=
          '<button type="button" class="gm-jawab" data-pilihan="' + esc(j.pilihan) + '">' +
          '<span class="gm-huruf">' + (huruf[i] || "?") + "</span>" +
          "<span><b>" + esc(j.pilihan) + ".</b> " + esc(j.isi_jawaban) + "</span>" +
          "</button>";
      });
    }
    html += "</div>";

    if (pilihan.length > 2 && !isIsian) {
      html +=
        '<div class="gm-power">' +
        '<button type="button" class="gm-power-btn" id="gm-fifty"' + (state.fifty ? "" : " disabled") + '>\u2716 Buang 2 Jawaban Salah</button>' +
        '<button type="button" class="gm-power-btn" id="gm-tambah"' + (state.tambahWaktu ? "" : " disabled") + ">+15 Detik</button>" +
        '<button type="button" class="gm-power-btn' + (state.x2Aktif ? " gm-aktif" : "") + '" id="gm-x2"' + (state.kaliDua ? "" : " disabled") + ">" + (state.x2Aktif ? "2X Aktif" : "2X Poin") + "</button>" +
        "</div>";
    }

    html += "</div>";
    akar().innerHTML = html;

    document.getElementById("gm-suara").addEventListener("click", function () {
      var mati = suaraAktif();
      localStorage.setItem("gm_suara", mati ? "0" : "1");
      this.setAttribute("aria-pressed", mati ? "false" : "true");
      this.textContent = mati ? "🔇 Suara" : "🔊 Suara";
    });

    var tombol = akar().querySelectorAll(".gm-jawab:not(.gm-banyak)");
    tombol.forEach(function (b) {
      b.addEventListener("click", function () {
        jawab(b.getAttribute("data-pilihan"));
      });
    });

    var tombolBanyak = akar().querySelectorAll(".gm-jawab.gm-banyak");
    tombolBanyak.forEach(function (b) {
      b.addEventListener("click", function () {
        var nyala = b.classList.toggle("gm-dipilih");
        b.setAttribute("aria-pressed", nyala ? "true" : "false");
      });
    });

    var btnKunci = document.getElementById("gm-kunci");
    if (btnKunci) btnKunci.addEventListener("click", function () {
      var dipilih = Array.prototype.map.call(
        akar().querySelectorAll(".gm-jawab.gm-banyak.gm-dipilih"),
        function (b) { return b.getAttribute("data-pilihan"); }
      );
      jawab(dipilih);
    });

    var kirimIsi = document.getElementById("gm-kirim-isi");
    if (kirimIsi) {
      var jawabIsian = function () {
        var teks = document.getElementById("gm-isian").value;
        jawab(teks);
      };
      kirimIsi.addEventListener("click", jawabIsian);
      document.getElementById("gm-isian").addEventListener("keydown", function (e) {
        if (e.key === "Enter") jawabIsian();
      });
    }

    var btn50 = document.getElementById("gm-fifty");
    if (btn50) btn50.addEventListener("click", buangDua);
    var btnWaktu = document.getElementById("gm-tambah");
    if (btnWaktu) btnWaktu.addEventListener("click", tambahLimaBelas);
    var btnX2 = document.getElementById("gm-x2");
    if (btnX2) btnX2.addEventListener("click", pasangDuaKali);

    state.deadline = Date.now() + state.dps * 1000;
    mulaiTimerSoal();

    var h = document.getElementById("gm-pertanyaan");
    if (h) h.focus();
  }

  function mulaiTimerSoal() {
    if (timerSoal) clearInterval(timerSoal);
    var bar = document.getElementById("gm-bar");
    var label = document.getElementById("gm-detik");
    timerSoal = setInterval(function () {
      var sisa = (state.deadline - Date.now()) / 1000;
      var frac = Math.max(0, Math.min(1, sisa / state.dps));
      if (bar) bar.style.transform = "scaleX(" + frac + ")";
      var bulat = Math.max(0, Math.ceil(sisa));
      if (label) label.textContent = bulat;
      if (bar) {
        bar.className = "gm-waktu-isi" + (sisa <= 5 ? " gm-kritis" : sisa <= 10 ? " gm-cepat" : "");
      }
      if (bulat <= 5 && bulat > 0 && bulat !== tickTerakhir) {
        tickTerakhir = bulat;
        bunyi("tick");
      }
      if (sisa <= 0) {
        jawab(null);
      }
    }, 150);
  }

  function buangDua() {
    if (!state.fifty || state.terkunci) return;
    state.fifty = false;
    var tombol = Array.prototype.slice.call(akar().querySelectorAll(".gm-jawab"));
    var soal = state.soal[state.idx];
    var kunci = (soal.jawaban || []).find(function (j) { return j.benar === true; });
    var salah = tombol.filter(function (b) {
      return !kunci || b.getAttribute("data-pilihan") !== kunci.pilihan;
    });
    salah.sort(function () { return Math.random() - 0.5; });
    salah.slice(0, 2).forEach(function (b) { b.disabled = true; });
    var btn = document.getElementById("gm-fifty");
    if (btn) btn.disabled = true;
  }

  function tambahLimaBelas() {
    if (!state.tambahWaktu || state.terkunci) return;
    state.tambahWaktu = false;
    state.deadline += 15000;
    var btn = document.getElementById("gm-tambah");
    if (btn) btn.disabled = true;
    bunyi("tick");
  }

  function pasangDuaKali() {
    if (!state.kaliDua || state.x2Aktif || state.terkunci) return;
    state.x2Aktif = true;
    var btn = document.getElementById("gm-x2");
    if (btn) {
      btn.disabled = true;
      btn.classList.add("gm-aktif");
      btn.textContent = "2X Aktif";
    }
    var bar = document.querySelector(".gm-baratas");
    if (bar && !document.getElementById("gm-pil-x2")) {
      var pil = document.createElement("span");
      pil.className = "gm-pill gm-pill--ganda";
      pil.id = "gm-pil-x2";
      pil.textContent = "2X aktif";
      bar.appendChild(pil);
    }
    bunyi("tick");
  }

  // -------------------------------------------
  // JAWAB + POIN
  // -------------------------------------------

  function jawab(pilihan) {
    if (!state || state.terkunci || state.selesai) return;
    state.terkunci = true;
    if (timerSoal) { clearInterval(timerSoal); timerSoal = null; }

    var soal = state.soal[state.idx];
    var sisa = (state.deadline - Date.now()) / 1000;
    var elapsed = Math.max(0, state.dps - sisa);
    var benar = nilaiBenar(soal, pilihan);

    var adaIsi = Array.isArray(pilihan) ? pilihan.length > 0
      : (pilihan !== null && normalTeks(pilihan) !== "");
    if (adaIsi && typeof jawabanSiswa !== "undefined") {
      jawabanSiswa[soal.soalid] = Array.isArray(pilihan) ? pilihan.map(String).sort() : pilihan;
    }

    if (typeof window.UJIAN_WAKTU === "undefined") window.UJIAN_WAKTU = {};
    window.UJIAN_WAKTU[soal.soalid] = Math.max(0, Math.round(elapsed));

    var poin = 0;
    var ganda = false;
    if (benar) {
      state.benar++;
      state.streak++;
      poin = GameSkor.poinSoal(elapsed, state.dps, state.streak);
      if (state.x2Aktif) {
        ganda = true;
        poin = Math.min(200, poin * 2);
      }
      state.poin += poin;
      bunyi(state.streak >= 5 ? "streak" : "benar");
    } else {
      state.streak = 0;
      bunyi("salah");
    }
    if (state.x2Aktif) {
      state.x2Aktif = false;
      state.kaliDua = false;
    }

    window.UJIAN_GAME.poin = state.poin;
    window.UJIAN_GAME.benar = state.benar;
    window.UJIAN_GAME.nilai = GameSkor.nilaiDariPoin(state.poin, state.soal.length);

    kirimPoin();
    layarUmpan(benar, poin, pilihan === null, ganda);
  }

  function normalTeks(s) {
    return String(s == null ? "" : s).trim().toLowerCase().replace(/\s+/g, " ");
  }

  function nilaiBenar(soal, pilihan) {
    var tipe = soal.tipe_soal || "pilihan ganda";
    var opsi = soal.jawaban || [];
    if (tipe === "kompleks") {
      var kunci = opsi.filter(function (j) { return j.benar === true; })
        .map(function (j) { return String(j.pilihan); }).sort();
      var jawab = Array.isArray(pilihan) ? pilihan.map(String).sort() : [];
      return kunci.length > 0 && jawab.length === kunci.length &&
        jawab.every(function (p, i) { return p === kunci[i]; });
    }
    if (tipe === "isian") {
      var norm = normalTeks(pilihan);
      if (!norm) return false;
      return opsi.some(function (j) {
        return j.benar === true && normalTeks(j.isi_jawaban) === norm;
      });
    }
    var satu = opsi.find(function (j) { return j.benar === true; });
    return !!(pilihan && satu && String(pilihan) === String(satu.pilihan));
  }

  function svgIkon(path) {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" ' +
      'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
      path + "</svg>";
  }

  var TEKS_BENAR_JUDUL = ["Keren!", "Tepat sekali!", "Luar biasa!", "Mantap!", "Hebat!"];
  var TEKS_BENAR_SUB = ["Pertahankan kecepatanmu.", "Bagus, terus seperti ini!", "Fokusmu keren!"];
  var TEKS_SALAH_JUDUL = ["Yah, meleset!", "Belum tepat!", "Aduh, salah!"];
  var TEKS_SALAH_SUB = ["Fokus ke soal berikutnya.", "Tenang, masih ada soal lain.", "Soal berikutnya pasti bisa!"];
  var TEKS_HABIS_JUDUL = ["Waktu habis!", "Kehabisan waktu!"];
  var TEKS_HABIS_SUB = ["Jawab lebih cepat di soal berikutnya.", "Fokus ke soal berikutnya."];

  function pilihAcak(daftar) {
    return daftar[Math.floor(Math.random() * daftar.length)];
  }

  function kurangGerak() {
    return !!(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  }

  var AVATAR_AWAL = { warna: "kuning", topi: "pesta" };

  function bacaAvatarCache() {
    try {
      var raw = sessionStorage.getItem("avatar_saya");
      if (!raw) return AVATAR_AWAL;
      var o = JSON.parse(raw);
      if (typeof AvatarSVG !== "undefined") return AvatarSVG.normalkan(o);
      return AVATAR_AWAL;
    } catch (e) {
      return AVATAR_AWAL;
    }
  }

  function segarkanAvatar() {
    try {
      fetch("api/profil.php?aksi=avatar").then(function (r) {
        return r.json();
      }).then(function (j) {
        if (j && j.ok && j.avatar) {
          state.avatar = j.avatar;
          try { sessionStorage.setItem("avatar_saya", JSON.stringify(j.avatar)); } catch (e) { /* abaikan */ }
        }
      }).catch(function () { /* offline: pakai cache */ });
    } catch (e) { /* abaikan */ }
  }

  function stikerUntuk(ekspresi) {
    var av = (state && state.avatar) || AVATAR_AWAL;
    if (typeof AvatarSVG === "undefined") return "";
    return AvatarSVG.buat({ warna: av.warna, topi: av.topi, ekspresi: ekspresi });
  }

  var WARNA_CONFETTI = ["#FFD60A", "#FF9F43", "#FFFFFF", "#7CD4FF", "#FF7CA5", "#9DFFB0"];

  function taburConfetti(wadah) {
    if (kurangGerak() || !wadah) return;
    var n = 28;
    for (var i = 0; i < n; i++) {
      var s = document.createElement("i");
      var bulat = Math.random() < 0.35;
      s.style.left = (Math.random() * 100).toFixed(1) + "%";
      s.style.background = WARNA_CONFETTI[i % WARNA_CONFETTI.length];
      s.style.width = (bulat ? 9 : 7 + Math.random() * 6).toFixed(0) + "px";
      s.style.height = (bulat ? 9 : 10 + Math.random() * 6).toFixed(0) + "px";
      if (bulat) s.style.borderRadius = "50%";
      s.style.setProperty("--geser", ((Math.random() - 0.5) * 160).toFixed(0) + "px");
      s.style.animationDuration = (1.9 + Math.random() * 1.2).toFixed(2) + "s";
      s.style.animationDelay = (Math.random() * 0.45).toFixed(2) + "s";
      wadah.appendChild(s);
    }
  }

  function hitungNaik(el, target) {
    if (!el) return;
    target = Math.max(0, Math.round(Number(target) || 0));
    if (kurangGerak() || target <= 0) {
      el.textContent = String(target);
      return;
    }
    var mulai = null;
    var durasi = 700;
    function bingkai(waktu) {
      if (mulai === null) mulai = waktu;
      var jalan = Math.min(1, (waktu - mulai) / durasi);
      var redam = 1 - Math.pow(1 - jalan, 3);
      el.textContent = String(Math.round(target * redam));
      if (jalan < 1) requestAnimationFrame(bingkai);
    }
    requestAnimationFrame(bingkai);
  }

  function layarUmpan(benar, poin, habis, ganda) {
    var status = habis ? "habis" : benar ? "benar" : "salah";
    var judul = habis ? pilihAcak(TEKS_HABIS_JUDUL) : benar ? pilihAcak(TEKS_BENAR_JUDUL) : pilihAcak(TEKS_SALAH_JUDUL);
    var sub = habis ? pilihAcak(TEKS_HABIS_SUB) : benar ? "" : pilihAcak(TEKS_SALAH_SUB);
    var mult = (benar && typeof GameSkor !== "undefined") ? GameSkor.multiplier(state.streak) : 1;
    if (benar) {
      sub = mult > 1
        ? "Streak " + state.streak + " beruntun, bonus x" + (mult === 2 ? "2" : "1,5") + "!"
        : state.streak >= 2
          ? "Streak " + state.streak + " beruntun, pertahankan!"
          : pilihAcak(TEKS_BENAR_SUB);
    }
    var stiker = stikerUntuk(habis ? "ngantuk" : benar ? "senang" : "sedih");

    var el = document.createElement("div");
    el.className = "gm-umpan gm-" + status;
    el.innerHTML =
      '<div class="gm-confetti" aria-hidden="true"></div>' +
      '<div class="gm-panggung" role="status" aria-live="polite">' +
      '<div class="gm-stiker" aria-hidden="true">' + stiker + "</div>" +
      '<div class="gm-umpan-judul">' + judul + "</div>" +
      '<div class="gm-umpan-poin">+<span id="gm-angka" aria-hidden="true">0</span> <small>poin</small>' +
      '<span class="gm-sr-only">+' + (benar ? poin : 0) + " poin</span></div>" +
      '<div class="gm-umpan-sub">' + sub + "</div>" +
      (ganda
        ? '<div class="gm-umpan-ganda"><span aria-hidden="true">2X</span> Poin digandakan!</div>'
        : "") +
      (benar && state.streak >= 2
        ? '<div class="gm-umpan-streak">' +
          svgIkon('<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.4-.5-2-1-3-1.1-2.1-.2-4.1 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.2.4-2.3 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>') +
          "<span>Streak " + state.streak + "</span></div>"
        : "") +
      '<button type="button" class="gm-umpan-btn" id="gm-lanjut">Lanjut</button>' +
      '<div class="gm-umpan-meta">Soal ' + (state.idx + 1) + " dari " + state.soal.length +
      " &middot; Total " + state.poin + " poin</div>" +
      "</div>";
    el.addEventListener("click", lanjutUmpan);
    document.body.appendChild(el);

    if (benar) taburConfetti(el.querySelector(".gm-confetti"));
    hitungNaik(document.getElementById("gm-angka"), benar ? poin : 0);

    var tombol = document.getElementById("gm-lanjut");
    if (tombol) tombol.focus();

    umpanTimer = setTimeout(lanjutUmpan, benar ? 3200 : WAktIF.umpan);
  }

  function lanjutUmpan() {
    if (umpanTimer) { clearTimeout(umpanTimer); umpanTimer = null; }
    var el = document.querySelector(".gm-umpan");
    if (el) el.remove();
    if (state.idx >= state.soal.length - 1) {
      layarRangkum();
    } else {
      layarBoard();
    }
  }

  // -------------------------------------------
  // LEADERBOARD (live antar soal)
  // -------------------------------------------

  function kirimPoin() {
    try {
      if (typeof window.getSupabase !== "function" || !state) return;
      var uid = Number(sessionStorage.getItem("userid"));
      if (!uid || typeof ulanganid === "undefined") return;
      window.getSupabase()
        .from("poin_sementara")
        .upsert(
          {
            userid: uid,
            ulanganid: Number(ulanganid),
            poin: state.poin,
            diperbarui: new Date().toISOString()
          },
          { onConflict: "userid,ulanganid" }
        )
        .then(function (res) {
          if (res && res.error) { /* tabel belum dimigrasi: abaikan */ }
        });
    } catch (e) { /* supabase-js belum siap */ }
  }

  function layarBoard() {
    akar().innerHTML =
      '<div class="gm-board"><h2>Peringkat Sementara</h2>' +
      '<div class="gm-board-kosong">Memuat peringkat…</div></div>' +
      '<div style="text-align:center;margin-top:16px"><button type="button" class="gm-mulai-btn" id="gm-board-lanjut">Lanjut \u2192</button></div>';

    document.getElementById("gm-board-lanjut").addEventListener("click", lanjutBoard);

    fetch("api/leaderboard.php?ulanganid=" + encodeURIComponent(ulanganid))
      .then(function (r) { return r.json(); })
      .then(function (data) { gambarBoard(data); })
      .catch(function () { /* biarkan kosong */ });

    boardTimer = setTimeout(lanjutBoard, WAktIF.board);
  }

  function avatarMini(av) {
    if (typeof AvatarSVG === "undefined") return "";
    av = av || {};
    return AvatarSVG.buat({ warna: av.warna, topi: av.topi, ekspresi: "senang" });
  }

  function gambarBoard(data) {
    var box = akar().querySelector(".gm-board");
    if (!box) return;
    var uid = Number(sessionStorage.getItem("userid"));
    var html = "<h2>Peringkat Sementara</h2>";

    if (!data || !data.ok || !data.atas || data.atas.length === 0) {
      html += '<div class="gm-board-kosong">Belum ada data peringkat.</div>';
    } else {
      data.atas.forEach(function (r) {
        html +=
          '<div class="gm-baris' + (r.userid === uid ? " gm-saya" : "") + '">' +
          '<span class="gm-rank">' + r.peringkat + "</span>" +
          '<span class="gm-avatar" aria-hidden="true">' + avatarMini(r.avatar) + "</span>" +
          '<span class="gm-nama">' + esc(r.nama) + (r.userid === uid ? " (kamu)" : "") + "</span>" +
          '<span class="gm-board-poin">' + r.poin + "</span>" +
          "</div>";
      });
      var diAtas = data.atas.some(function (r) { return r.userid === uid; });
      if (!diAtas && data.saya) {
        html +=
          '<div class="gm-baris gm-saya">' +
          '<span class="gm-rank">' + data.saya.peringkat + "</span>" +
          '<span class="gm-avatar" aria-hidden="true">' + avatarMini(data.saya.avatar) + "</span>" +
          '<span class="gm-nama">' + esc(data.saya.nama) + " (kamu)</span>" +
          '<span class="gm-board-poin">' + data.saya.poin + "</span>" +
          "</div>";
      }
    }

    box.innerHTML = html;
  }

  function lanjutBoard() {
    if (boardTimer) { clearTimeout(boardTimer); boardTimer = null; }
    state.idx++;
    if (state.idx >= state.soal.length) layarRangkum();
    else layarSoal();
  }

  // -------------------------------------------
  // RANGKUM + SELESAI
  // -------------------------------------------

  function layarRangkum() {
    if (state.selesai) return;
    state.selesai = true;
    bersihkanInterval();
    if (pollId) { clearInterval(pollId); pollId = null; }
    kirimPoin();
    bunyi("mulai");

    var nilai = window.UJIAN_GAME.nilai;
    akar().innerHTML =
      '<section class="gm-podium" id="gmPodium" aria-label="Peringkat akhir">' +
      '<h2 class="gm-podium-judul">Peringkat Akhir</h2>' +
      '<div class="gm-podium-bangku" id="gmPodiumBangku"><p class="gm-podium-kosong">Memuat peringkat…</p></div>' +
      "</section>" +
      '<div class="gm-rangkum">' +
      '<h1>Ujian Selesai</h1>' +
      '<div class="gm-rangkum-nilai">' + nilai + "</div>" +
      '<div class="gm-rangkum-label">Nilai dari poin game</div>' +
      '<div class="gm-rangkum-info">' +
      '<span class="gm-pill gm-pill--poin">' + state.poin + " poin</span>" +
      '<span class="gm-pill">\u2713 ' + state.benar + " benar dari " + state.soal.length + "</span>" +
      "</div>" +
      '<div class="gm-rangkum-aksi">' +
      '<button type="button" class="gm-mulai-btn" id="gm-selesai">Selesai &amp; Lihat Hasil</button>' +
      (state.bukaPembahasan
        ? '<button type="button" class="gm-rangkum-btn" id="gm-bahasan">Lihat Soal</button>'
        : "") +
      "</div>" +
      "</div>";

    function kirimSelesai(kePembahasan) {
      var tombol = document.getElementById("gm-selesai");
      var tombol2 = document.getElementById("gm-bahasan");
      if (tombol) tombol.disabled = true;
      if (tombol2) tombol2.disabled = true;
      if (kePembahasan) window.UJIAN_PEMBAHASAN = true;
      // ringkasan untuk kartu hasil siswa (tampilan KHS di hasil_ulangan)
      try {
        sessionStorage.setItem("hasil_game", JSON.stringify({
          ulanganid: Number(new URLSearchParams(location.search).get("ulanganid") || 0),
          nilai: window.UJIAN_GAME.nilai,
          poin: state.poin,
          benar: state.benar,
          total: state.soal.length
        }));
      } catch (e) { /* storage penuh/blokir: lewati */ }
      if (typeof selesaiUjian === "function") selesaiUjian(true);
    }
    document.getElementById("gm-selesai").addEventListener("click", function () { kirimSelesai(false); });
    var btnBahas = document.getElementById("gm-bahasan");
    if (btnBahas) btnBahas.addEventListener("click", function () { kirimSelesai(true); });

    muatPodium(0);

    document.getElementById("gm-selesai").focus();
  }

  var MEDALI = {
    1: { warna: "#FFD60A", tepi: "#B8860B" },
    2: { warna: "#C7CCD1", tepi: "#7A8288" },
    3: { warna: "#CD7F32", tepi: "#8C5A22" }
  };

  // kirimPoin() menulis poin_sementara secara async; bila leaderboard
  // masih kosong (upsert belum mendarat), coba lagi beberapa kali.
  function muatPodium(coba) {
    fetch("api/leaderboard.php?ulanganid=" + encodeURIComponent(ulanganid))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var kosong = data && data.ok && !data.jumlah;
        if (kosong && coba < 4) {
          setTimeout(function () { muatPodium(coba + 1); }, 700);
          return;
        }
        gambarPodium(data);
      })
      .catch(function () {
        if (coba < 2) {
          setTimeout(function () { muatPodium(coba + 1); }, 700);
          return;
        }
        var box = document.getElementById("gmPodiumBangku");
        if (box) box.innerHTML = '<p class="gm-podium-kosong">Peringkat belum bisa dimuat.</p>';
      });
  }

  function medaliSvg(peringkat) {
    var m = MEDALI[peringkat] || MEDALI[3];
    return (
      '<svg class="gm-medali-svg" viewBox="0 0 28 40" aria-hidden="true">' +
      '<path d="M8 0h5l4 12H12L8 0Z" fill="' + m.tepi + '"/>' +
      '<path d="M20 0h-5l-4 12h5L20 0Z" fill="#E4572E"/>' +
      '<circle cx="14" cy="26" r="11" fill="' + m.warna + '" stroke="' + m.tepi + '" stroke-width="2.5"/>' +
      '<text x="14" y="31" text-anchor="middle" font-family="system-ui,sans-serif" font-weight="800" font-size="14" fill="' + m.tepi + '">' + peringkat + "</text>" +
      "</svg>"
    );
  }

  function gambarPodium(data) {
    var box = document.getElementById("gmPodiumBangku");
    if (!box) return;
    var uid = Number(sessionStorage.getItem("userid"));
    var juara = (data && data.ok && data.atas) ? data.atas.slice(0, 3) : [];

    if (!juara.length) {
      box.innerHTML = '<p class="gm-podium-kosong">Belum ada data peringkat.</p>';
      return;
    }

    var urut = [2, 1, 3];
    var html = "";
    urut.forEach(function (peringkat) {
      var r = juara[peringkat - 1];
      if (!r) return;
      var m = MEDALI[peringkat];
      html +=
        '<div class="gm-juara gm-juara--' + peringkat + (r.userid === uid ? " gm-juara--saya" : "") + '">' +
        '<span class="gm-medali">' + medaliSvg(peringkat) + "</span>" +
        '<span class="gm-juara-avatar" aria-hidden="true">' + avatarMini(r.avatar) + "</span>" +
        '<span class="gm-juara-nama">' + esc(r.nama) + (r.userid === uid ? " (kamu)" : "") + "</span>" +
        '<span class="gm-juara-poin">' + r.poin + " poin</span>" +
        '<span class="gm-juara-bangku" style="background:' + m.warna + '" aria-hidden="true">' + peringkat + "</span>" +
        "</div>";
    });
    box.innerHTML = html;
  }
})();
