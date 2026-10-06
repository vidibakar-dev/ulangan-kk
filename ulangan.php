<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ulangan Harian</title>

  <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
  <script src="login.js"></script>

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: Arial, sans-serif;
      background: #fff9d9;
      color: #111;
      min-height: 100vh;
    }

    header {
      background: #ffd60a;
      border-bottom: 3px solid #111;
      padding: 18px 6%;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
    }

    .logo {
      font-size: 24px;
      font-weight: 900;
    }

    .timer {
      background: #111;
      color: #ffd60a;
      padding: 10px 18px;
      border-radius: 10px;
      font-size: 20px;
      font-weight: bold;
    }

    .container {
      width: 90%;
      max-width: 1100px;
      margin: 35px auto;
    }

    .info {
      background: white;
      border: 2px solid #111;
      box-shadow: 7px 7px 0 #111;
      border-radius: 15px;
      padding: 20px;
      margin-bottom: 30px;
    }

    .info h1 {
      font-size: 28px;
      margin-bottom: 8px;
    }

    .info p {
      color: #555;
      margin-top: 4px;
    }

    .question-box {
      background: white;
      border: 2px solid #111;
      border-radius: 15px;
      padding: 28px;
      box-shadow: 7px 7px 0 #111;
    }

    .nomor {
      font-weight: bold;
      margin-bottom: 15px;
      color: #555;
    }

    .pertanyaan {
      font-size: 22px;
      font-weight: bold;
      line-height: 1.5;
      margin-bottom: 25px;
    }

    .pilihan {
      display: flex;
      flex-direction: column;
      gap: 13px;
    }

    .jawaban {
      border: 2px solid #111;
      border-radius: 10px;
      padding: 15px;
      cursor: pointer;
      background: #fff;
      transition: 0.2s;
    }

    .jawaban:hover {
      background: #fff5a8;
    }

    .jawaban.selected {
      background: #ffd60a;
      font-weight: bold;
    }

    .jawaban input {
      display: none;
    }

    .navigasi {
      margin-top: 25px;
      display: flex;
      justify-content: space-between;
      gap: 15px;
    }

    button {
      border: 2px solid #111;
      background: #ffd60a;
      padding: 13px 22px;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
      font-size: 15px;
    }

    button:hover {
      transform: translateY(-2px);
    }

    button:disabled {
      opacity: 0.5;
      cursor: not-allowed;
      transform: none;
    }

    .ragu {
      background: white;
    }

    .selesai {
      background: #111;
      color: white;
    }

    .nomor-soal {
      margin-top: 30px;
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .nomor-btn {
      width: 42px;
      height: 42px;
      padding: 0;
      background: white;
    }

    .nomor-btn.active {
      background: #ffd60a;
    }

    .nomor-btn.dijawab {
      background: #bdf5cf;
    }

    .loading {
      text-align: center;
      padding: 50px;
      font-size: 20px;
      font-weight: bold;
    }

    .error {
      background: #ffe1e1;
      border: 2px solid #c00;
      padding: 20px;
      border-radius: 10px;
      color: #900;
      margin-bottom: 20px;
    }

    .tidak-ada-jawaban {
      background: #fff0f0;
      border: 2px solid #c00;
      color: #900;
      padding: 15px;
      border-radius: 10px;
      font-weight: bold;
    }

    @media (max-width: 700px) {
      header {
        flex-direction: column;
        align-items: flex-start;
      }

      .info {
        flex-direction: column;
        align-items: flex-start;
      }

      .pertanyaan {
        font-size: 18px;
      }

      .timer {
        align-self: stretch;
        text-align: center;
      }

      .navigasi {
        flex-direction: column;
      }
    }
  </style>
</head>

<body>

<header>
  <div class="logo">Ujianku</div>
  <div class="timer" id="timer">60:00</div>
</header>

<div class="container">

  <div class="info">
    <h1 id="judulUlangan">Ulangan Harian</h1>

    <p id="namaSiswa">
      Siswa: -
    </p>

    <p id="kelasSiswa">
      Kelas: -
    </p>
  </div>

  <!-- LOADING -->
  <div id="loading" class="loading">
    Memuat soal...
  </div>

  <!-- ERROR -->
  <div
    id="error"
    class="error"
    style="display:none;"
  ></div>

  <!-- AREA UJIAN -->
  <div
    id="areaUjian"
    style="display:none;"
  >

    <div class="question-box">

      <div
        class="nomor"
        id="nomorSoal"
      >
        Soal 1 dari 0
      </div>

      <div
        class="pertanyaan"
        id="pertanyaan"
      >
        -
      </div>

      <div
        class="pilihan"
        id="pilihan"
      >
      </div>

      <div class="navigasi">

        <button
          id="btnSebelum"
          onclick="soalSebelumnya()"
        >
          ← Sebelumnya
        </button>

        <button
          class="ragu"
          onclick="tandaiRagu()"
        >
          Ragu-ragu
        </button>

        <button
          id="btnSelanjutnya"
          onclick="soalBerikutnya()"
        >
          Selanjutnya →
        </button>

        <button
          id="btnSelesai"
          class="selesai"
          onclick="selesaiUjian()"
          style="display:none;"
        >
          Selesai
        </button>

      </div>

    </div>

    <div
      class="nomor-soal"
      id="nomorNavigasi"
    ></div>

  </div>

</div>


<script>

  // ==========================================
  // VARIABEL
  // ==========================================

  let semuaSoal = [];

  let nomorSekarang = 0;

  let jawabanSiswa = {};

  let soalRagu = {};

  let waktuTersisa = 60 * 60;

  let timerInterval = null;


  // ==========================================
  // AMBIL ULANGAN ID
  // ==========================================

  const params = new URLSearchParams(
    window.location.search
  );

  let ulanganid = params.get("ulanganid");


  // Kalau URL tidak membawa ID,
  // coba ambil dari sessionStorage

  if (!ulanganid) {

    ulanganid =
      sessionStorage.getItem("ulanganid");

  }


  // Kalau ada ID, simpan ke sessionStorage

  if (ulanganid) {

    sessionStorage.setItem(
      "ulanganid",
      ulanganid
    );

  }


  // ==========================================
  // SAAT HALAMAN DIBUKA
  // ==========================================

  document.addEventListener(
    "DOMContentLoaded",
    async function () {

      const nama =
        sessionStorage.getItem(
          "nama_siswa"
        );

      const kelas =
        sessionStorage.getItem(
          "kelas"
        );


      document.getElementById(
        "namaSiswa"
      ).textContent =
        "Siswa: " + (nama || "-");


      document.getElementById(
        "kelasSiswa"
      ).textContent =
        "Kelas: " + (kelas || "-");


      // ======================================
      // SIMPAN WAKTU MULAI
      // HANYA DI SESSION STORAGE
      // ======================================

      const waktuMulai =
        sessionStorage.getItem(
          "waktu_mulai"
        );


      if (!waktuMulai) {

        sessionStorage.setItem(
          "waktu_mulai",
          new Date().toISOString()
        );

      }


      // ======================================
      // CEK ID ULANGAN
      // ======================================

      if (!ulanganid) {

        tampilError(
          "ID ulangan tidak ditemukan."
        );

        return;

      }


      // ======================================
      // AMBIL SOAL
      // ======================================

      await ambilSoal();

    }
  );


  // ==========================================
  // AMBIL SOAL DARI SUPABASE
  // ==========================================

  async function ambilSoal() {

    try {

      if (
        typeof window.getSupabase !==
        "function"
      ) {

        throw new Error(
          "Supabase belum terhubung. Pastikan login.js benar."
        );

      }


      const supabase =
        window.getSupabase();


      // ======================================
      // AMBIL DATA SOAL
      // ======================================

      const {
        data: dataSoal,
        error: errorSoal
      } = await supabase

        .from("soal")

        .select(`
          soalid,
          ulanganid,
          pertanyaan,
          tipe_soal,
          nomor_soal
        `)

        .eq(
          "ulanganid",
          Number(ulanganid)
        )

        .eq(
          "tipe_soal",
          "pilihan ganda"
        )

        .order(
          "nomor_soal",
          {
            ascending: true
          }
        );


      if (errorSoal) {

        throw errorSoal;

      }


      // ======================================
      // CEK SOAL
      // ======================================

      if (
        !dataSoal ||
        dataSoal.length === 0
      ) {

        tampilError(
          "Belum ada soal untuk ulangan ini."
        );

        return;

      }


      // ======================================
      // AMBIL ID SOAL
      // ======================================

      const daftarSoalId =
        dataSoal.map(
          function (soal) {

            return soal.soalid;

          }
        );


      // ======================================
      // AMBIL JAWABAN
      // ======================================

      const {
        data: dataJawaban,
        error: errorJawaban
      } = await supabase

        .from("jawaban")

        .select(`
          jawabanid,
          soalid,
          pilihan,
          isi_jawaban,
          benar
        `)

        .in(
          "soalid",
          daftarSoalId
        )

        .order(
          "jawabanid",
          {
            ascending: true
          }
        );


      if (errorJawaban) {

        throw errorJawaban;

      }


      // ======================================
      // GABUNG SOAL + JAWABAN
      // ======================================

      semuaSoal =
        dataSoal.map(
          function (soal) {

            const jawabanUntukSoal =
              (dataJawaban || []).filter(
                function (item) {

                  return String(
                    item.soalid
                  ) === String(
                    soal.soalid
                  );

                }
              );


            return {

              soalid:
                soal.soalid,

              ulanganid:
                soal.ulanganid,

              pertanyaan:
                soal.pertanyaan,

              tipe_soal:
                soal.tipe_soal,

              nomor_soal:
                soal.nomor_soal,

              jawaban:
                jawabanUntukSoal

            };

          }
        );


      console.log(
        "SEMUA SOAL:",
        semuaSoal
      );

      console.log(
        "SEMUA JAWABAN:",
        dataJawaban
      );


      // ======================================
      // TAMPILKAN UJIAN
      // ======================================

      document.getElementById(
        "loading"
      ).style.display = "none";


      document.getElementById(
        "error"
      ).style.display = "none";


      document.getElementById(
        "areaUjian"
      ).style.display = "block";


      buatNomorNavigasi();

      tampilkanSoal();

      mulaiTimer();

    }

    catch (error) {

      console.error(
        "Gagal mengambil soal:",
        error
      );


      tampilError(
        "Gagal mengambil soal: " +
        error.message
      );

    }

  }


  // ==========================================
  // TAMPILKAN SOAL
  // ==========================================

  function tampilkanSoal() {

    const soal =
      semuaSoal[
        nomorSekarang
      ];


    if (!soal) {

      return;

    }


    document.getElementById(
      "nomorSoal"
    ).textContent =
      "Soal " +
      (nomorSekarang + 1) +
      " dari " +
      semuaSoal.length;


    document.getElementById(
      "pertanyaan"
    ).textContent =
      soal.pertanyaan;


    const pilihanContainer =
      document.getElementById(
        "pilihan"
      );


    pilihanContainer.innerHTML = "";


    const daftarPilihan =
      Array.isArray(
        soal.jawaban
      )
        ? [...soal.jawaban]
        : [];


    // ======================================
    // TIDAK ADA JAWABAN
    // ======================================

    if (
      daftarPilihan.length === 0
    ) {

      pilihanContainer.innerHTML = `
        <div class="tidak-ada-jawaban">
          Pilihan jawaban belum ditemukan.
        </div>
      `;

    }


    // ======================================
    // ADA JAWABAN
    // ======================================

    else {

      daftarPilihan.sort(
        function (a, b) {

          return String(
            a.pilihan
          ).localeCompare(
            String(
              b.pilihan
            )
          );

        }
      );


      daftarPilihan.forEach(
        function (itemJawaban) {

          const label =
            document.createElement(
              "label"
            );


          label.className =
            "jawaban";


          // Cek jawaban yang sudah dipilih

          if (
            jawabanSiswa[
              soal.soalid
            ] ===
            itemJawaban.pilihan
          ) {

            label.classList.add(
              "selected"
            );

          }


          label.innerHTML = `
            <input
              type="radio"
              name="jawaban"
              value="${escapeHTML(
                itemJawaban.pilihan
              )}"
            >

            <strong>
              ${escapeHTML(
                itemJawaban.pilihan
              )}.
            </strong>

            ${escapeHTML(
              itemJawaban.isi_jawaban
            )}
          `;


          label.addEventListener(
            "click",
            function () {

              pilihJawaban(
                soal.soalid,
                itemJawaban.pilihan
              );

            }
          );


          pilihanContainer.appendChild(
            label
          );

        }
      );

    }


    // ======================================
    // TOMBOL SEBELUMNYA
    // ======================================

    document.getElementById(
      "btnSebelum"
    ).disabled =
      nomorSekarang === 0;


    // ======================================
    // TOMBOL SELANJUTNYA / SELESAI
    // ======================================

    if (
      nomorSekarang ===
      semuaSoal.length - 1
    ) {

      document.getElementById(
        "btnSelanjutnya"
      ).style.display =
        "none";


      document.getElementById(
        "btnSelesai"
      ).style.display =
        "inline-block";

    }

    else {

      document.getElementById(
        "btnSelanjutnya"
      ).style.display =
        "inline-block";


      document.getElementById(
        "btnSelesai"
      ).style.display =
        "none";

    }


    updateNomorNavigasi();

  }


  // ==========================================
  // PILIH JAWABAN
  // ==========================================

  function pilihJawaban(
    soalid,
    pilihan
  ) {

    jawabanSiswa[
      soalid
    ] = pilihan;


    tampilkanSoal();

  }


  // ==========================================
  // BUAT NOMOR SOAL
  // ==========================================

  function buatNomorNavigasi() {

    const container =
      document.getElementById(
        "nomorNavigasi"
      );


    container.innerHTML = "";


    semuaSoal.forEach(
      function (soal, index) {

        const button =
          document.createElement(
            "button"
          );


        button.className =
          "nomor-btn";


        button.textContent =
          index + 1;


        button.addEventListener(
          "click",
          function () {

            nomorSekarang =
              index;

            tampilkanSoal();

          }
        );


        container.appendChild(
          button
        );

      }
    );

  }


  // ==========================================
  // UPDATE NOMOR SOAL
  // ==========================================

  function updateNomorNavigasi() {

    const buttons =
      document.querySelectorAll(
        ".nomor-btn"
      );


    buttons.forEach(
      function (button, index) {

        button.classList.remove(
          "active"
        );

        button.classList.remove(
          "dijawab"
        );


        if (
          index ===
          nomorSekarang
        ) {

          button.classList.add(
            "active"
          );

        }


        const id =
          semuaSoal[
            index
          ].soalid;


        if (
          jawabanSiswa[id]
        ) {

          button.classList.add(
            "dijawab"
          );

        }

      }
    );

  }


  // ==========================================
  // SOAL SEBELUMNYA
  // ==========================================

  function soalSebelumnya() {

    if (
      nomorSekarang > 0
    ) {

      nomorSekarang--;

      tampilkanSoal();

    }

  }


  // ==========================================
  // SOAL BERIKUTNYA
  // ==========================================

  function soalBerikutnya() {

    if (
      nomorSekarang <
      semuaSoal.length - 1
    ) {

      nomorSekarang++;

      tampilkanSoal();

    }

  }


  // ==========================================
  // RAGU-RAGU
  // ==========================================

  function tandaiRagu() {

    const soal =
      semuaSoal[
        nomorSekarang
      ];


    if (!soal) {

      return;

    }


    soalRagu[
      soal.soalid
    ] =
      !soalRagu[
        soal.soalid
      ];


    if (
      nomorSekarang <
      semuaSoal.length - 1
    ) {

      nomorSekarang++;

      tampilkanSoal();

    }

  }


  // ==========================================
  // TIMER
  // ==========================================

  function mulaiTimer() {

    waktuTersisa =
      60 * 60;


    tampilkanTimer();


    timerInterval =
      setInterval(
        function () {

          waktuTersisa--;

          tampilkanTimer();


          if (
            waktuTersisa <= 0
          ) {

            clearInterval(
              timerInterval
            );


            alert(
              "Waktu ulangan telah habis."
            );


            selesaiUjian();

          }

        },
        1000
      );

  }


  // ==========================================
  // TAMPILKAN TIMER
  // ==========================================

  function tampilkanTimer() {

    const menit =
      Math.floor(
        waktuTersisa / 60
      );


    const detik =
      waktuTersisa % 60;


    document.getElementById(
      "timer"
    ).textContent =
      String(menit)
        .padStart(2, "0") +
      ":" +
      String(detik)
        .padStart(2, "0");

  }


  // ==========================================
  // SELESAI UJIAN
  // ==========================================

  async function selesaiUjian() {

    const jumlahDijawab =
      Object.keys(
        jawabanSiswa
      ).length;


    const yakin =
      confirm(
        "Kamu sudah menjawab " +
        jumlahDijawab +
        " dari " +
        semuaSoal.length +
        " soal.\n\n" +
        "Yakin ingin menyelesaikan ulangan?"
      );


    if (!yakin) {

      return;

    }


    try {

      // ======================================
      // STOP TIMER
      // ======================================

      clearInterval(
        timerInterval
      );


      // ======================================
      // CEK SUPABASE
      // ======================================

      if (
        typeof window.getSupabase !==
        "function"
      ) {

        throw new Error(
          "Supabase belum terhubung."
        );

      }


      const supabase =
        window.getSupabase();


      // ======================================
      // AMBIL USER ID
      // ======================================

      const userid =
        sessionStorage.getItem(
          "userid"
        );


      if (!userid) {

        alert(
          "Data siswa tidak ditemukan. Silakan login kembali."
        );

        return;

      }


      // ======================================
      // CEK ULANGAN ID
      // ======================================

      if (!ulanganid) {

        alert(
          "ID ulangan tidak ditemukan."
        );

        return;

      }


      // ======================================
      // HITUNG JAWABAN BENAR
      // ======================================

      let jumlahBenar = 0;


      semuaSoal.forEach(
        function (soal) {

          const jawabanDipilih =
            jawabanSiswa[
              soal.soalid
            ];


          if (!jawabanDipilih) {

            return;

          }


          const jawabanBenar =
            soal.jawaban.find(
              function (jawaban) {

                return (
                  jawaban.benar === true
                );

              }
            );


          if (
            jawabanBenar &&
            jawabanDipilih ===
            jawabanBenar.pilihan
          ) {

            jumlahBenar++;

          }

        }
      );


      // ======================================
      // HITUNG NILAI
      // ======================================

      let nilai = 0;


      if (
        semuaSoal.length > 0
      ) {

        nilai =
          Math.round(
            (
              jumlahBenar /
              semuaSoal.length
            ) * 100
          );

      }


      console.log(
        "Jumlah benar:",
        jumlahBenar
      );


      console.log(
        "Nilai:",
        nilai
      );


      // ======================================
      // CEK PENGERJAAN
      // ======================================

      const {
        data: pengerjaanLama,
        error: errorCari
      } = await supabase

        .from("pengerjaan")

        .select(
          "pengerjaanid"
        )

        .eq(
          "ulanganid",
          Number(ulanganid)
        )

        .eq(
          "userid",
          Number(userid)
        )

        .maybeSingle();


      if (errorCari) {

        throw errorCari;

      }


      // ======================================
      // KALAU SUDAH ADA
      // UPDATE
      // ======================================

      if (pengerjaanLama) {

        const {
          error: errorUpdate
        } = await supabase

          .from("pengerjaan")

          .update({

            nilai:
              nilai,

            status:
              "selesai"

          })

          .eq(
            "pengerjaanid",
            pengerjaanLama.pengerjaanid
          );


        if (errorUpdate) {

          throw errorUpdate;

        }

      }


      // ======================================
      // KALAU BELUM ADA
      // INSERT
      // ======================================

      else {

        const {
          error: errorInsert
        } = await supabase

          .from("pengerjaan")

          .insert([

            {

              userid:
                Number(userid),

              ulanganid:
                Number(ulanganid),

              nilai:
                nilai,

              status:
                "selesai"

            }

          ]);


        if (errorInsert) {

          throw errorInsert;

        }

      }


      // ======================================
      // SIMPAN KE SESSION STORAGE
      // ======================================

      sessionStorage.setItem(
        "jawaban_siswa",
        JSON.stringify(
          jawabanSiswa
        )
      );


      sessionStorage.setItem(
        "soal_ujian",
        JSON.stringify(
          semuaSoal
        )
      );


      sessionStorage.setItem(
        "ulanganid",
        ulanganid
      );


      sessionStorage.setItem(
        "nilai",
        nilai
      );


      sessionStorage.setItem(
        "jumlah_benar",
        jumlahBenar
      );


      sessionStorage.setItem(
        "waktu_tersisa",
        waktuTersisa
      );


      // ======================================
      // PINDAH KE HALAMAN HASIL
      // ======================================

      window.location.href =
        "hasil_ulangan.html?ulanganid=" +
        encodeURIComponent(
          ulanganid
        );

    }


    catch (error) {

      console.error(
        "Gagal menyimpan hasil ulangan:",
        error
      );


      alert(
        "Gagal menyimpan hasil ulangan:\n" +
        error.message
      );

    }

  }


  // ==========================================
  // ESCAPE HTML
  // ==========================================

  function escapeHTML(
    text
  ) {

    const div =
      document.createElement(
        "div"
      );


    div.textContent =
      text ?? "";


    return div.innerHTML;

  }


  // ==========================================
  // ERROR
  // ==========================================

  function tampilError(
    pesan
  ) {

    document.getElementById(
      "loading"
    ).style.display =
      "none";


    const error =
      document.getElementById(
        "error"
      );


    error.style.display =
      "block";


    error.textContent =
      pesan;

  }

</script>

</body>
</html>