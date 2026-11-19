# Penjelasan Semua Fitur Ujianku — Per Bagian

Dokumen ini dipisah per peran supaya tiap pemandu tinggal menjelaskan bagiannya sendiri.

---

# BAGIAN 1 — UMUM: LANDING, LOGIN, KEAMANAN

*Untuk pemandu bagian pembuka.*

## 1.1 Landing (`landing.php`)

Halaman profil aplikasi sebelum login — satu-satunya halaman publik.

- **Dua jalur masuk jelas**: tombol "Masuk sebagai siswa" → `login-siswa.php`, "Masuk sebagai guru" → `login-guru.php`.
- **Konten**: hero ("Ulangan harian, tanpa bagi-bagi file"), pratinjau tampilan ujian, penjelasan dua peran, alur ulangan (guru susun → siswa kerjakan → nilai otomatis), tombol masuk.
- **SEO & media sosial**: `meta description`, Open Graph (`og:title/description/image/url`), `twitter:card` — `og:url`/`og:image` dibuat dinamis PHP dari host server, jadi link yang dibagikan tidak salah saat domain berganti.
- **PWA**: `manifest.json` + ikon PNG → aplikasi bisa di-install ke layar HP seperti aplikasi asli.
- **404 bermerek** (`404.php`) + `.htaccess` (larangan akses folder, kompresi, cache).

## 1.2 Login (`login-guru.php`, `login-siswa.php`, `login-admin.php`, `login.js`, `aksi_login.php`)

**Alur 4 langkah:**

```
Form login (peran, nama, kelas [siswa], password)
   ↓ login.js — cek pertama ke database (fungsi SQL login_user)
   ↓ cocok → umpan balik cepat ke pengguna
form dikirim ke server → aksi_login.php cek ULANG
   ↓ sukses → sesi PHP dibuat ($_SESSION userid/nama/kelas/peran)
   ↓ redirect: guru → guru.php  |  siswa → siswa.php  |  admin → admin.php
```

**Poin penting yang bisa ditekankan:**
1. **Verifikasi ganda** — browser hanya untuk kecepatan tampilan; **server-lah yang berhak membuat sesi**. Mematikan JS pun login tetap jalan (submit biasa).
2. **Tiga peran berbeda form** — siswa wajib isi kelas (nama siswa bisa sama antar kelas); guru & admin cukup nama + password.
3. **Ganti password** ada di profil siswa (`profil.php`) dan dashboard guru (`guru.php` bagian Akun) — wajib password lama, ada meter kekuatan.
4. **Logout** → `logout.php` → sesi dihapus.

## 1.3 Keamanan (5 lapis)

| Lapis | Cara kerja | File |
|---|---|---|
| Cegah brute-force | 5 login gagal per akun / 15 menit → terkunci sementara; reset saat sukses | `aksi_login.php` |
| Otorisasi halaman | Baris pertama tiap halaman cek sesi + peran; salah peran → dilempar ke login | `guru.php:4`, `siswa.php:4` |
| Otorisasi API | Tiap endpoint `api/*.php` cek peran sesi — siswa tidak bisa panggil fitur guru walau tahu URL | `api/*.php` |
| Keamanan database | Tabel `users` **dilarang dibaca publik**; hanya fungsi SQL `login_user` yang dipanggil, dan fungsi itu tidak pernah mengembalikan password | `login_rpc.sql` |
| Ganti password aman | Verifikasi password lama di server + validasi minimum + meter kekuatan | `api/profil.php` |

**Saran jawaban bila ditanya kelemahan:**
- *"Password masih plaintext?"* → "Ya, itu kelemahan yang saya akui; rencananya hash Argon2/`crypt()` di fungsi SQL lalu migrasi data lama."
- *"Kunci API Supabase di browser?"* → "Itu *publishable key* memang publik; yang menjaga data adalah hak tabel yang dicabut + fungsi login yang hanya mengembalikan data aman."

---

# BAGIAN 2 — GURU

*Untuk pemandu bagian guru. Alur cerita: Buat → Susun Soal → Atur Jadwal → Pantau Hasil.*

## 2.1 Dashboard (`guru.php`)

- Sapaan personal + **3 statistik**: jumlah ulangan, jumlah soal, jumlah siswa (dihitung langsung dari database).
- **Fitur Guru** (kartu tautan): Susun Soal, Jadwal Ulangan, Hasil & Analitik.
- **Akun & Keamanan**: ganti password (wajib password lama + meter kekuatan) dan **Unduh Backup Data** (`api/backup.php`, JSON semua tabel — password sengaja tidak ikut).

## 2.2 Buat Ulangan (`buat_ulangan.php`)

- Isi: nama, mata pelajaran (dropdown dari database), **tanggal/waktu mulai & selesai** (`datetime-local`), durasi, kelas, deskripsi.
- **Durasi otomatis**: begitu waktu mulai & selesai diisi, durasi terhitung sendiri (mis. 08:00–09:00 = 60 menit) — **tetap bisa diubah manual** guru (misal jendela 1 jam, durasi 45 menit).
- Validasi: selesai harus setelah mulai, durasi > 0.
- Setelah tersimpan → langsung ke halaman susun soal.

## 2.3 Susun Soal (`kelola_soal.php`, `soal_pgesy.php`)

- **5 tipe soal**: Pilihan Ganda, Pilihan Ganda Kompleks (bisa lebih dari satu kunci), Isian Singkat, Benar-Salah, Essay.
- **Foto soal** bisa diunggah + pratinjau.
- **Impor CSV massal** (template tersedia, satu baris satu soal).
- **Salin soal antar-ulangan**: pilih ulangan asal → centang soal mana yang mau disalin (bisa semua) → kirim ke ulangan lain.
- **Duplikat ulangan** (dari halaman pilih ulangan): seluruh ulangan + soal + kunci terduplikat jadi ulangan baru.
- Edit/hapus soal, urutkan nomor.

## 2.4 Atur Jadwal (`jadwal_ulangan.php`)

- Waktu mulai/selesai + **durasi otomatis dari selisih jam** (bisa override manual).
- **Batas pelanggaran anti-curang** (1–100): kena batas → ujian siswa otomatis selesai.
- **Mode Game (Quizizz)**: satu soal per layar, timer per soal, poin kecepatan, streak, leaderboard — nilai akhir dihitung dari poin.
- **Acak soal**: urutan soal berbeda tiap siswa.
- **Buka pembahasan**: izinkan siswa melihat soal, jawaban mereka, dan kunci di halaman hasil.
- **Status aktif/nonaktif**: ujian hanya muncul di daftar siswa saat aktif.
- Durasi otomatis juga berlaku di sini (ubah jam → durasi ikut, kecuali sudah diedit manual).

## 2.5 Hasil & Analitik (`hasil_ulangan.php`)

- **Tabel hasil seluruh siswa**: nama, kelas, nilai, benar/salah/kosong, status selesai.
- **Filter kelas** + hitungan tampil ("menampilkan X dari Y").
- **Histogram sebaran nilai** (bin 0–10 … 90–100) — melihat kelas Anda sebarannya bagaimana.
- **Analisis butir soal per soal**: % benar + **analisis pilihan** — berapa siswa memilih tiap opsi (distractor mana yang menjebak), rata-rata waktu per soal.
- **Koreksi essay**: baca jawaban uraian per siswa, beri nilai 0–100 + komentar → nilai ujian dihitung ulang otomatis.
- **Ekspor CSV** per butir soal.
- **Cetak** (`@media print`, tombol cetak tidak ikut tercetak).
- Buka dari menu mana pun lewat `pilih_ulangan.php` (pilih ulangan dulu, baru tujuan).

---

# BAGIAN 3 — SISWA

*Untuk pemandu bagian siswa. Alur cerita: Masuk → Pilih Ujian → Kerjakan → Lihat Hasil → Profil & Koin.*

## 3.1 Beranda Siswa (`siswa.php`)

- Sapaan + chip kelas + tombol ke profil.
- **Daftar ulangan aktif**: tiap kartu menampilkan nama ujian, mapel, jadwal, durasi, jumlah soal.
- Tombol **"Kerjakan"** → masuk ujian; **"Latihan Ulang"** → mode latihan (khusus yang sudah selesai).
- Kalau belum ada ulangan aktif: pesan "Belum ada ulangan aktif. Tanya gurumu…"
- Gagal memuat (offline): kartu galat + tombol muat ulang.

## 3.2 Mengerjakan Ujian (`ulangan.php`)

- **Satu soal per layar**, timer mundur di header (sticky), status kritis otomatis merah + denyut saat sisa ≤ 5 menit + pengumuman ke pembaca layar.
- **Mode Fokus (fullscreen)** — tombol di header, teks berubah jadi "Keluar Fokus".
- **Shortcut keyboard**: `←`/`→` pindah soal, `1–5` langsung pilih opsi, `R` tandai ragu-ragu (mengabaikan tombol saat mengetik).
- **Tandai ragu-ragu** + daftar navigasi soal (belum dijawab / ditandai).
- Konfirmasi sebelum selesai; jawaban disimpan ke server, **nilai dihitung di server dari kunci** (browser tidak pernah menerima kunci saat ujian biasa).
- **Tombol fokus + timer + banner mode latihan** di header yang sama rapi dengan desain aplikasi.

### Mode Game (Quizizz) — kalau guru mengaktifkan
- Hitung mundur 3-2-1 → layar soal ala Quizizz dengan **timer per soal**.
- **Poin kecepatan** (makin cepat makin banyak, cap 100/soal) + **pengali streak** (×1.5 sejak 3 beruntun, ×2 sejak 5).
- **Umpan balik langsung**: confetti saat benar, nada suara (bisa dimatikan), kartu "Poin digandakan!".
- **Peringkat sementara** real-time (polling) + **podium peringkat akhir** dengan medali emas/perak/perunggu, avatar siswa tampil di papan.
- Nilai akhir dihitung dari total poin.

### Mode Latihan
- Banner "Mode Latihan" — **kunci jawaban terbuka**, nilai dihitung lokal, **jawaban tidak disimpan** ke server. Untuk mengulang belajar tanpa merusak nilai resmi.

### Anti-Curang (`anti-curang.js`)
- Mendeteksi: pindah tab/jendela, salin teks, screenshot/print, buka DevTools, jendela mengambang.
- Tiap pelanggaran → modal peringatan + dicatat ke server; **mencapai batas (diatur guru) → ujian otomatis selesai**.

## 3.3 Hasil Siswa (`hasil_ulangan.php` mode siswa)

- **Kartu nilai**: nilai, benar/salah/kosong, status, waktu selesai.
- **Pembahasan** (jika guru mengizinkan): tiap soal ditampilkan kembali dengan pilihanmu, kunci yang benar, dan warna penanda (benar/salah) — plus **ekspor CSV analisis butir** untuk guru.
- Kalau ada essay: nilai koreksi + komentar guru tampil di kartu.

## 3.4 Profil (`profil.php`)

- **Maskot avatar**: pilih warna badan + topi (SVG), pratinjau langsung; topi premium harus dibeli dulu di toko.
- **Statistik**: jumlah ujian diikuti, rata-rata nilai, nilai terbaik.
- **Progres nilai**: grafik perkembangan nilai tiap ujian.
- **Toko Aksesori**: koin didapat dari menyelesaikan ujian (dinilai dari nilai — makin tinggi makin banyak, sekali per ujian, anti-ganda), dibelanjakan untuk aksesori topi; saldo & riwayat tersimpan di database (`koin_siswa`, `koin_log`).
- **Keamanan**: ganti password (wajib password lama, minimal 6 karakter, ada meter kekuatan).

## 3.5 PWA

- Semua halaman punya manifest + ikon → siswa bisa menambahkan Ujianku ke layar utama HP dan membukanya seperti aplikasi.

---

# BAGIAN 4 — ADMIN

*Untuk pengelola akun. Alur cerita: Login admin → buat akun guru → buat/rapikan akun siswa.*

## 4.1 Login Admin (`login-admin.php`)

- Halaman masuk khusus peran **admin**, terpisah dari guru & siswa (tapi satu fungsi login yang sama, `login_user`).
- Setelah masuk → `admin.php`. Salah password tetap kena rate-limit 5x / 15 menit.

## 4.2 Dashboard Admin (`admin.php`)

- **3 statistik**: jumlah guru, jumlah siswa (per kelas), dan rekap peran.
- **Akun Guru** (`#akun-guru`): buat akun guru (single atau banyak sekaligus, format `Nama` / `Nama | Password`), daftar akun guru, reset password, hapus akun.
- **Akun Siswa** (`#akun-siswa`): sama seperti di dashboard guru — buat (format `Nama | Kelas` / `Nama | Kelas | Password`), reset password, hapus akun.
- **Keamanan**: ganti password admin sendiri (wajib password lama + meter kekuatan) dan **Unduh Backup Data** (JSON semua tabel, password tidak ikut).

## 4.3 API & Keamanannya (`api/admin.php`, `migrations/tambah-admin.sql`)

- Semua aksi akun (`daftar` / `buat` / `reset` / `hapus`) lewat `api/admin.php` dan **hanya boleh** dipanggil sesi peran `admin`.
- Endpoint hanya bisa mengurus akun **guru & siswa** — tidak bisa menambah/menghapus sesama admin.
- Password selalu di-hash **bcrypt di database** (RPC `buat_guru` / `buat_siswa` / `ubah_password`), PHP tidak pernah menyimpan/mengirim hash.
- RPC `buat_guru` & `buat_admin` **sengaja tidak digrant** ke anon/authenticated → publishable key dari browser tetap tidak bisa bikin akun guru/admin.

---

# SARAN PEMBAGIAN PEMANDU (3 orang · +1 opsional)

| Orang | Bagian | Durasi cerita |
|---|---|---|
| 1 | **Umum**: landing, login, keamanan 5 lapis | ± 5 menit |
| 2 | **Guru**: buat ulangan → susun soal → jadwal → hasil & analitik | ± 10 menit |
| 3 | **Siswa**: daftar → kerjakan (termasuk mode game) → hasil → profil & koin | ± 10 menit |
| 4 *(opsional)* | **Admin**: kelola akun guru & siswa | ± 3 menit |

**Titik temu yang boleh disinggung siapa saja** (agar nyambung):
- Nilai dihitung **di server** dari kunci — bukan oleh browser (integritas ujian).
- Anti-curang membatasi siswa dari dua sisi: teknis (deteksi pelanggaran) dan akun (rate-limit login).
- Semua data di satu database Supabase (PostgreSQL), PHP sebagai lapisan server.
