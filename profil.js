// Halaman profil siswa: pratinjau + pilih maskot + statistik.
(function () {
  "use strict";

  var NAMA_WARNA = {
    kuning: "Kuning",
    hijau: "Hijau",
    biru: "Biru",
    pink: "Pink",
    ungu: "Ungu"
  };

  var NAMA_TOPI = {
    tanpa: "Tanpa topi",
    pesta: "Topi pesta",
    tidur: "Topi tidur",
    bintang: "Bintang",
    kacamata: "Kacamata bintang",
    mahkota: "Mahkota",
    headphone: "Headphone",
    sihir: "Topi penyihir"
  };

  var HARGA = { kacamata: 50, mahkota: 100, headphone: 150, sihir: 200 };

  var pilihan = { warna: "kuning", topi: "pesta" };
  var milik = { tanpa: true, pesta: true, tidur: true, bintang: true };
  var saldo = 0;

  function el(id) {
    return document.getElementById(id);
  }

  function gambarUlang() {
    if (typeof AvatarSVG === "undefined") return;
    el("pratinjauAvatar").innerHTML =
      AvatarSVG.buat({ warna: pilihan.warna, topi: pilihan.topi, ekspresi: "senang" });
    gambarTopi();
  }

  function gambarTopi() {
    var wadah = el("pilihTopi");
    Array.prototype.forEach.call(wadah.querySelectorAll(".mini"), function (m, i) {
      var topi = AvatarSVG.TOPI[i];
      m.innerHTML = topi
        ? AvatarSVG.buat({ warna: pilihan.warna, topi: topi, ekspresi: "senang" })
        : "";
    });
  }

  var pendengarTerpasang = false;

  function bangunOpsi() {
    var wadahWarna = el("pilihWarna");
    var wadahTopi = el("pilihTopi");
    wadahWarna.innerHTML = "";
    wadahTopi.innerHTML = "";
    Object.keys(AvatarSVG.WARNA).forEach(function (kunci) {
      var label = document.createElement("label");
      label.className = "pilihan";
      label.innerHTML =
        '<input type="radio" name="warna" value="' + kunci + '"' +
        (kunci === pilihan.warna ? " checked" : "") + ">" +
        '<span class="titik" style="background:' + AvatarSVG.WARNA[kunci] + '" aria-hidden="true"></span>' +
        "<span>" + NAMA_WARNA[kunci] + "</span>";
      wadahWarna.appendChild(label);
    });

    var wadahTopi = el("pilihTopi");
    AvatarSVG.TOPI.forEach(function (kunci) {
      if (!milik[kunci]) return; // terkunci: beli dulu di toko bawah
      var label = document.createElement("label");
      label.className = "pilihan";
      label.innerHTML =
        '<input type="radio" name="topi" value="' + kunci + '"' +
        (kunci === pilihan.topi ? " checked" : "") + ">" +
        '<span class="mini" aria-hidden="true"></span>' +
        "<span>" + NAMA_TOPI[kunci] + "</span>";
      wadahTopi.appendChild(label);
    });

    if (!pendengarTerpasang) {
      pendengarTerpasang = true;
      document.getElementById("formAvatar").addEventListener("change", function (e) {
        var t = e.target;
        if (t.name === "warna" && NAMA_WARNA[t.value]) {
          pilihan.warna = t.value;
          gambarUlang();
        } else if (t.name === "topi" && NAMA_TOPI[t.value]) {
          pilihan.topi = t.value;
          gambarUlang();
        }
      });
    }
  }

  function gambarSaldo() {
    el("saldoKoin").textContent = saldo;
  }

  function gambarToko(daftar) {
    var wadah = el("daftarToko");
    wadah.innerHTML = "";
    (daftar || []).forEach(function (b) {
      var punya = !!b.milik;
      var baris = document.createElement("div");
      baris.className = "toko-baris";
      baris.innerHTML =
        '<span class="mini mini--toko" aria-hidden="true">' +
        AvatarSVG.buat({ warna: pilihan.warna, topi: b.item, ekspresi: "senang" }) +
        "</span>" +
        '<span class="toko-nama">' + NAMA_TOPI[b.item] + "</span>" +
        (punya
          ? '<span class="toko-milik">Milikmu</span>'
          : '<button type="button" class="toko-beli" data-item="' + b.item + '">Beli &bull; ' + b.harga + "</button>");
      wadah.appendChild(baris);
    });
    Array.prototype.forEach.call(wadah.querySelectorAll(".toko-beli"), function (btn) {
      btn.addEventListener("click", function () { beli(btn.getAttribute("data-item")); });
    });
  }

  async function beli(item) {
    var harga = HARGA[item] || 0;
    var yakin = window.Notifikasi && Notifikasi.konfirmasi
      ? await Notifikasi.konfirmasi("Beli " + NAMA_TOPI[item] + " seharga " + harga + " koin?", { judul: "Beli aksesori?" })
      : confirm("Beli " + NAMA_TOPI[item] + " seharga " + harga + " koin?");
    if (!yakin) return;
    try {
      const res = await fetch("api/profil.php?aksi=beli", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ item: item })
      });
      const hasil = await res.json();
      if (!hasil.ok) throw new Error(hasil.pesan || "gagal");
      milik[item] = true;
      if (typeof hasil.koin === "number") {
        saldo = hasil.koin;
        gambarSaldo();
      }
      // pakai langsung + tandai dimiliki di kustomizer
      pilihan.topi = item;
      try {
        sessionStorage.setItem("avatar_saya", JSON.stringify(pilihan));
      } catch (err) { /* abaikan */ }
      muatUlangOpsi();
      gambarUlang();
      muatToko();
      if (window.Notifikasi) Notifikasi.sukses(NAMA_TOPI[item] + " dibeli dan dipakai!");
    } catch (err) {
      if (window.Notifikasi) {
        Notifikasi.gagal("Gagal membeli: " + err.message);
      }
    }
  }

  function muatUlangOpsi() {
    el("pilihTopi").innerHTML = "";
    el("pilihWarna").innerHTML = "";
    bangunOpsi();
    gambarUlang();
  }

  async function muatToko() {
    try {
      const res = await fetch("api/profil.php?aksi=toko");
      const hasil = await res.json();
      if (!hasil.ok) return;
      if (typeof hasil.koin === "number") {
        saldo = hasil.koin;
        gambarSaldo();
      }
      (hasil.toko || []).forEach(function (b) {
        if (b.milik) milik[b.item] = true;
      });
      gambarToko(hasil.toko);
    } catch (e) {
      const wadah = el("daftarToko");
      if (wadah) wadah.innerHTML = '<p class="progres__kosong">Toko belum bisa dimuat.</p>';
    }
  }

  async function muat() {
    try {
      const res = await fetch("api/profil.php?aksi=info");
      const hasil = await res.json();
      if (!hasil.ok) return;
      if (hasil.data.avatar) {
        pilihan = {
          warna: NAMA_WARNA[hasil.data.avatar.warna] ? hasil.data.avatar.warna : "kuning",
          topi: NAMA_TOPI[hasil.data.avatar.topi] ? hasil.data.avatar.topi : "pesta"
        };
      }
      el("pratinjauKelas").textContent = hasil.data.kelas || "-";
      el("statIkut").textContent = hasil.data.ikut;
      el("statRata").textContent = hasil.data.rata2 == null ? "—" : hasil.data.rata2;
      el("statBaik").textContent = hasil.data.terbaik == null ? "—" : hasil.data.terbaik;
      if (typeof hasil.data.koin === "number") {
        saldo = hasil.data.koin;
        gambarSaldo();
      }
    } catch (e) { /* offline: pakai bawaan */ }
    // tampilkan maskot + pilihan dulu (jangan nunggu toko yang lambat),
    // supaya bagian atas profil tidak kosong kelamaan.
    if (!milik[pilihan.topi]) pilihan.topi = "pesta";
    bangunOpsi();
    gambarUlang();
    await muatToko();
  }

  async function simpan(e) {
    e.preventDefault();
    const tombol = el("btnSimpanAvatar");
    tombol.disabled = true;
    try {
      const res = await fetch("api/profil.php?aksi=simpan", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(pilihan)
      });
      const hasil = await res.json();
      if (!hasil.ok) throw new Error(hasil.pesan || "gagal");
      try {
        sessionStorage.setItem("avatar_saya", JSON.stringify(pilihan));
      } catch (err) { /* abaikan */ }
      if (window.Notifikasi) {
        Notifikasi.sukses(hasil.tersimpan ? "Maskot tersimpan!" : "Maskot dipakai di perangkat ini.");
      }
    } catch (err) {
      if (window.Notifikasi) {
        Notifikasi.gagal("Gagal menyimpan: " + err.message);
      }
    }
    tombol.disabled = false;
  }

  document.addEventListener("DOMContentLoaded", function () {
    if (typeof AvatarSVG === "undefined") return;
    muat();
    document.getElementById("formAvatar").addEventListener("submit", simpan);
  });
})();

// ==========================================
// GRAFIK PROGRES NILAI (SVG buatan sendiri)
// ==========================================

(function () {

  const WARNA_MAPEL = ["#FFD60A", "#1F9D55", "#4C7BD9", "#E4572E", "#9B5DE5", "#00B4D8"];

  function warnaMapel(nama) {
    let h = 0;
    for (let i = 0; i < nama.length; i++) h = (h * 31 + nama.charCodeAt(i)) >>> 0;
    return WARNA_MAPEL[h % WARNA_MAPEL.length];
  }

  function pendek(teks, maks) {
    teks = String(teks || "-");
    return teks.length > maks ? teks.slice(0, maks - 3) + "..." : teks;
  }

  function gambarProgres(riwayat) {
    const wadah = document.getElementById("progresNilai");
    if (!wadah) return;
    wadah.innerHTML = "";

    if (!riwayat.length) {
      const p = document.createElement("p");
      p.className = "progres__kosong";
      p.textContent = "Belum ada nilai. Selesaikan ulangan pertamamu, grafiknya langsung muncul di sini.";
      wadah.appendChild(p);
      return;
    }

    const H = 250;
    // lebar menyesuaikan ruang yang tersedia (tidak melar/terpotong di HP)
    // dan melebar bila titiknya banyak (boleh digeser horizontal).
    const wadahW = Math.max(260, (wadah.clientWidth || 640) - 28);
    const W = Math.max(wadahW, 170 + riwayat.length * 78);
    const kiri = 36, kanan = 14, atas = 22, bawah = 52;
    const lebar = W - kiri - kanan;
    const tinggi = H - atas - bawah;

    const xs = riwayat.map((_, i) =>
      riwayat.length === 1 ? kiri + lebar / 2 : kiri + (i * lebar) / (riwayat.length - 1));
    const ys = riwayat.map((r) => atas + ((100 - Math.max(0, Math.min(100, r.nilai))) / 100) * tinggi);

    const ns = "http://www.w3.org/2000/svg";
    const svg = document.createElementNS(ns, "svg");
    svg.setAttribute("viewBox", `0 0 ${W} ${H}`);
    svg.setAttribute("width", String(W));
    svg.setAttribute("height", String(H));
    svg.setAttribute("role", "img");
    svg.setAttribute("aria-label",
      "Grafik progres nilai dari " + riwayat.length + " ulangan, terakhir " + riwayat[riwayat.length - 1].nilai);

    function garis(x1, y1, x2, y2) {
      const l = document.createElementNS(ns, "line");
      l.setAttribute("x1", x1); l.setAttribute("y1", y1);
      l.setAttribute("x2", x2); l.setAttribute("y2", y2);
      l.setAttribute("class", "progres-garis");
      svg.appendChild(l);
    }

    [0, 50, 100].forEach((v) => {
      const y = atas + ((100 - v) / 100) * tinggi;
      garis(kiri, y, W - kanan, y);
      const t = document.createElementNS(ns, "text");
      t.setAttribute("x", kiri - 8); t.setAttribute("y", y + 4);
      t.setAttribute("text-anchor", "end");
      t.setAttribute("class", "progres-label");
      t.textContent = v;
      svg.appendChild(t);
    });

    const poli = document.createElementNS(ns, "polyline");
    poli.setAttribute("points", xs.map((x, i) => `${x},${ys[i]}`).join(" "));
    poli.setAttribute("class", "progres-line");
    svg.appendChild(poli);

    const sembunyiLabel = riwayat.length > 8;

    riwayat.forEach((r, i) => {
      const warna = warnaMapel(r.mapel || "-");

      const c = document.createElementNS(ns, "circle");
      c.setAttribute("cx", xs[i]); c.setAttribute("cy", ys[i]);
      c.setAttribute("r", 6);
      c.setAttribute("fill", warna);
      c.setAttribute("class", "progres-titik");
      const judul = document.createElementNS(ns, "title");
      judul.textContent = `${r.nama} (${r.mapel}) — nilai ${r.nilai}`;
      c.appendChild(judul);
      svg.appendChild(c);

      const skor = document.createElementNS(ns, "text");
      skor.setAttribute("x", xs[i] + (i === 0 ? 10 : 0));
      skor.setAttribute("y", ys[i] - 12);
      skor.setAttribute("text-anchor", i === 0 ? "start" : "middle");
      skor.setAttribute("class", "progres-skor");
      skor.textContent = r.nilai;
      svg.appendChild(skor);

      if (!sembunyiLabel || i % 2 === 0) {
        const lb = document.createElementNS(ns, "text");
        lb.setAttribute("x", xs[i]); lb.setAttribute("y", H - 26);
        lb.setAttribute("text-anchor", "middle");
        lb.setAttribute("class", "progres-label");
        lb.textContent = pendek(r.nama, 12);
        svg.appendChild(lb);
      }

      if (r.mapel) {
        const mp = document.createElementNS(ns, "text");
        mp.setAttribute("x", xs[i]); mp.setAttribute("y", H - 11);
        mp.setAttribute("text-anchor", "middle");
        mp.setAttribute("class", "progres-label");
        mp.setAttribute("opacity", "0.75");
        mp.textContent = pendek(r.mapel, 10);
        svg.appendChild(mp);
      }
    });

    wadah.appendChild(svg);

    const legendaMap = {};
    riwayat.forEach((r) => { if (r.mapel) legendaMap[r.mapel] = warnaMapel(r.mapel); });
    if (Object.keys(legendaMap).length) {
      const leg = document.createElement("div");
      leg.className = "progres-legenda";
      Object.entries(legendaMap).forEach(([nama, warna]) => {
        const s = document.createElement("span");
        const i = document.createElement("i");
        i.style.background = warna;
        s.appendChild(i);
        s.appendChild(document.createTextNode(nama));
        leg.appendChild(s);
      });
      wadah.appendChild(leg);
    }
  }

  document.addEventListener("DOMContentLoaded", async () => {
    const wadah = document.getElementById("progresNilai");
    if (!wadah) return;
    try {
      const res = await fetch("api/profil.php?aksi=progres");
      const hasil = await res.json();
      if (!hasil.ok) throw new Error(hasil.pesan || "gagal");
      gambarProgres(hasil.riwayat || []);
    } catch (e) {
      const p = document.createElement("p");
      p.className = "progres__kosong";
      p.textContent = "Grafik belum bisa dimuat.";
      wadah.innerHTML = "";
      wadah.appendChild(p);
    }
  });

})();
