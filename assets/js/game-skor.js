// Skor murni mode game (Quizizz-style). Dipakai game-mode.js di browser
// dan test-game-skor.js di node. Angka harus identik dengan aturan:
// poin = round(100 x sisa waktu), streak >=3 x1.5, >=5 x2, cap 100/soal,
// nilai = round(total poin / jumlah soal).
(function (global) {
  "use strict";

  function detikPerSoal(durasiMenit, jumlahSoal) {
    var totalDetik = Math.max(1, Number(durasiMenit) || 60) * 60;
    var hitung = Math.round(totalDetik / Math.max(1, Number(jumlahSoal) || 1));
    return Math.min(90, Math.max(15, hitung));
  }

  function multiplier(streak) {
    if (streak >= 5) return 2;
    if (streak >= 3) return 1.5;
    return 1;
  }

  function poinSoal(detikTerpakai, detikTotal, streakSesudahBenar) {
    var total = Math.max(1, Number(detikTotal) || 0);
    var terpakai = Math.max(0, Number(detikTerpakai) || 0);
    var sisa = Math.max(0, (total - terpakai) / total);
    var dasar = Math.round(100 * sisa);
    return Math.min(100, Math.round(dasar * multiplier(streakSesudahBenar)));
  }

  function nilaiDariPoin(totalPoin, jumlahSoal) {
    var n = Number(jumlahSoal) || 0;
    if (n <= 0) return 0;
    return Math.min(100, Math.max(0, Math.round((Number(totalPoin) || 0) / n)));
  }

  var api = { detikPerSoal: detikPerSoal, multiplier: multiplier, poinSoal: poinSoal, nilaiDariPoin: nilaiDariPoin };

  if (typeof module !== "undefined" && module.exports) {
    module.exports = api;
  }
  global.GameSkor = api;
})(typeof window !== "undefined" ? window : globalThis);
