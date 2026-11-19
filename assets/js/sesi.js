// jaga session: response api {ok:false,pesan:'belum login'} -> toast + redirect login.
// set window.SESI_URL_LOGIN sebelum script ini kalau halaman punya tujuan login khusus.
(function () {
  var asli = window.fetch;
  var sudahRedirect = false;

  window.fetch = function () {
    var args = arguments;
    return asli.apply(this, args).then(function (res) {
      try {
        if (res && res.ok && (res.headers.get("content-type") || "").indexOf("json") !== -1) {
          res
            .clone()
            .json()
            .then(function (data) {
              if (data && data.ok === false && data.pesan === "belum login" && !sudahRedirect) {
                sudahRedirect = true;
                if (window.Notifikasi) {
                  window.Notifikasi.gagal("Sesi kamu berakhir. Silakan login ulang.");
                }
                setTimeout(function () {
                  window.location.href = window.SESI_URL_LOGIN || "login-siswa.php";
                }, 1400);
              }
            })
            .catch(function () {});
        }
      } catch (err) {}
      return res;
    });
  };
})();
