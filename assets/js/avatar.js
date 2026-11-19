// Builder stiker avatar siswa (dipakai halaman profil, mode game, leaderboard).
// Pilihan: warna badan (5) + topi (4). Tanpa dependensi.
var AvatarSVG = (function () {
  "use strict";

  var WARNA = {
    kuning: "#FFD60A",
    hijau: "#34D399",
    biru: "#60A5FA",
    pink: "#F9A8D4",
    ungu: "#C4B5FD"
  };

  var TOPI = ["tanpa", "pesta", "tidur", "bintang", "mahkota", "headphone", "sihir", "kacamata"];
  var EKSPRESI = ["senang", "sedih", "ngantuk"];

  var HARGA = { kacamata: 50, mahkota: 100, headphone: 150, sihir: 200 };

  function normalkan(opsi) {
    opsi = opsi || {};
    return {
      warna: WARNA[opsi.warna] ? opsi.warna : "kuning",
      topi: TOPI.indexOf(opsi.topi) >= 0 ? opsi.topi : "pesta",
      ekspresi: EKSPRESI.indexOf(opsi.ekspresi) >= 0 ? opsi.ekspresi : "senang"
    };
  }

  function badan(warna, ekspresi) {
    var w = WARNA[warna] || WARNA.kuning;
    var lengan;
    if (ekspresi === "senang") {
      lengan =
        '<path d="M36 122 C20 116 12 102 14 86" fill="none" stroke="#fff" stroke-width="26" stroke-linecap="round"/>' +
        '<path d="M36 122 C20 116 12 102 14 86" fill="none" stroke="' + w + '" stroke-width="14" stroke-linecap="round"/>' +
        '<path d="M184 122 C200 116 208 102 206 86" fill="none" stroke="#fff" stroke-width="26" stroke-linecap="round"/>' +
        '<path d="M184 122 C200 116 208 102 206 86" fill="none" stroke="' + w + '" stroke-width="14" stroke-linecap="round"/>';
    } else {
      lengan =
        '<ellipse cx="26" cy="146" rx="10" ry="14" fill="' + w + '" stroke="#fff" stroke-width="5"/>' +
        '<ellipse cx="194" cy="146" rx="10" ry="14" fill="' + w + '" stroke="#fff" stroke-width="5"/>';
    }
    return (
      lengan +
      '<path d="M110 30 C158 30 192 68 192 114 C192 160 154 182 110 182 C66 182 28 160 28 114 C28 68 62 30 110 30 Z" ' +
      'fill="' + w + '" stroke="#fff" stroke-width="10" stroke-linejoin="round" style="paint-order:stroke"/>'
    );
  }

  function topiEl(topi) {
    if (topi === "pesta") {
      return (
        '<polygon points="110,4 90,46 130,46" fill="#FF5C8A" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>' +
        '<circle cx="110" cy="8" r="8" fill="#fff"/>' +
        '<circle cx="103" cy="30" r="3.5" fill="#fff"/><circle cx="117" cy="32" r="3.5" fill="#fff"/>'
      );
    }
    if (topi === "tidur") {
      return (
        '<path d="M92 32 C70 30 58 44 56 64 C72 58 88 48 96 40 Z" fill="#A78BFA" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>' +
        '<circle cx="56" cy="64" r="7" fill="#fff"/>'
      );
    }
    if (topi === "bintang") {
      return '<path d="M168 22l4.5 9.5 10.5 1.5-7.6 7.4 1.8 10.4-9.2-4.8-9.2 4.8 1.8-10.4-7.6-7.4 10.5-1.5z" fill="#fff" stroke="#111" stroke-width="4" stroke-linejoin="round"/>';
    }
    if (topi === "mahkota") {
      return (
        '<polygon points="78,44 84,16 100,34 110,10 120,34 136,16 142,44" fill="#FFC300" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>' +
        '<rect x="78" y="40" width="64" height="12" rx="6" fill="#FFC300" stroke="#fff" stroke-width="5"/>' +
        '<circle cx="110" cy="30" r="5" fill="#FF5C8A" stroke="#fff" stroke-width="3"/>'
      );
    }
    if (topi === "headphone") {
      return (
        '<path d="M52 78 Q58 18 110 18 Q162 18 168 78" fill="none" stroke="#fff" stroke-width="16" stroke-linecap="round"/>' +
        '<path d="M52 78 Q58 18 110 18 Q162 18 168 78" fill="none" stroke="#8B5CF6" stroke-width="9" stroke-linecap="round"/>' +
        '<rect x="38" y="66" width="24" height="38" rx="12" fill="#2D2A32" stroke="#fff" stroke-width="5"/>' +
        '<rect x="158" y="66" width="24" height="38" rx="12" fill="#2D2A32" stroke="#fff" stroke-width="5"/>'
      );
    }
    if (topi === "sihir") {
      return (
        '<ellipse cx="110" cy="46" rx="34" ry="9" fill="#4C1D95" stroke="#fff" stroke-width="5"/>' +
        '<path d="M92 44 L118 4 L126 42 Z" fill="#7C3AED" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>' +
        '<circle cx="118" cy="4" r="6" fill="#FFD60A" stroke="#fff" stroke-width="3"/>' +
        '<path d="M102 30l1.8 3.8 4.2.6-3 3 .7 4.2-3.7-2-3.7 2 .7-4.2-3-3 4.2-.6z" fill="#FFD60A"/>'
      );
    }
    return "";
  }

  // Kacamata digambar setelah wajah (menutupi mata).
  function lapisWajah(topi) {
    if (topi !== "kacamata") return "";
    return (
      '<path d="M71 88l3.5 7 7.5 1-5.4 5.3 1.3 7.5-6.9-3.6-6.9 3.6 1.3-7.5-5.4-5.3 7.5-1z" fill="#111"/>' +
      '<path d="M149 88l3.5 7 7.5 1-5.4 5.3 1.3 7.5-6.9-3.6-6.9 3.6 1.3-7.5-5.4-5.3 7.5-1z" fill="#111"/>' +
      '<path d="M88 96h34" stroke="#111" stroke-width="5" stroke-linecap="round"/>'
    );
  }

  function wajah(ekspresi) {
    if (ekspresi === "sedih") {
      return (
        '<path d="M180 62 c8 10 12 16 12 22 a12 12 0 1 1 -24 0 c0 -6 4 -12 12 -22" fill="#7CD4FF" stroke="#fff" stroke-width="5" stroke-linejoin="round"/>' +
        '<path d="M68 100 L90 90" stroke="#111" stroke-width="7" stroke-linecap="round"/>' +
        '<path d="M152 100 L130 90" stroke="#111" stroke-width="7" stroke-linecap="round"/>' +
        '<path d="M88 142 Q110 128 132 142" fill="none" stroke="#111" stroke-width="7" stroke-linecap="round"/>' +
        '<ellipse cx="62" cy="120" rx="9" ry="6" fill="#E8734A" opacity=".55"/>' +
        '<ellipse cx="158" cy="120" rx="9" ry="6" fill="#E8734A" opacity=".55"/>'
      );
    }
    if (ekspresi === "ngantuk") {
      return (
        '<path d="M70 106 h22" stroke="#111" stroke-width="7" stroke-linecap="round"/>' +
        '<path d="M128 106 h22" stroke="#111" stroke-width="7" stroke-linecap="round"/>' +
        '<circle cx="110" cy="136" r="6" fill="none" stroke="#111" stroke-width="5"/>' +
        '<text x="158" y="66" class="gm-z gm-z1" font-size="30" font-weight="900">Z</text>' +
        '<text x="176" y="44" class="gm-z gm-z2" font-size="22" font-weight="900">Z</text>' +
        '<text x="190" y="26" class="gm-z gm-z3" font-size="16" font-weight="900">Z</text>'
      );
    }
    return (
      '<ellipse cx="62" cy="118" rx="9" ry="6" fill="#FF9F43" opacity=".65"/>' +
      '<ellipse cx="158" cy="118" rx="9" ry="6" fill="#FF9F43" opacity=".65"/>' +
      '<path d="M72 96 q11 -15 22 0" fill="none" stroke="#111" stroke-width="7" stroke-linecap="round"/>' +
      '<path d="M126 96 q11 -15 22 0" fill="none" stroke="#111" stroke-width="7" stroke-linecap="round"/>' +
      '<path d="M86 122 Q110 152 134 122 Q110 134 86 122 Z" fill="#7C2D12"/>' +
      '<ellipse cx="110" cy="135" rx="9" ry="5.5" fill="#FF8FA3"/>' +
      '<path d="M20 44l2.5 6 6 2.5-6 2.5-2.5 6-2.5-6-6-2.5 6-2.5z" fill="#fff"/>' +
      '<path d="M196 150l2 5 5 2-5 2-2 5-2-5-5-2 5-2z" fill="#fff"/>'
    );
  }

  function buat(opsi) {
    var o = normalkan(opsi);
    return (
      '<svg viewBox="0 0 220 205" aria-hidden="true" focusable="false">' +
      badan(o.warna, o.ekspresi) + topiEl(o.topi) + wajah(o.ekspresi) + lapisWajah(o.topi) +
      "</svg>"
    );
  }

  return { WARNA: WARNA, TOPI: TOPI, EKSPRESI: EKSPRESI, HARGA: HARGA, normalkan: normalkan, buat: buat };
})();
