# Deploy Ujianku agar punya link publik

## Kenapa bukan `pages.dev` (Cloudflare Pages)?

Cloudflare Pages, Netlify, Vercel, dan GitHub Pages **hanya menyajikan file statis**
(HTML/CSS/JS). Aplikasi ini butuh **PHP yang benar-benar berjalan di server**:

- `aksi_login.php` → session login
- `api/*.php` → baca/tulis Supabase pakai **service_role key**
- `profil.php`, `guru.php`, `admin.php` → render server-side

Jadi yang dibutuhkan: **hosting PHP 8 + Apache/Nginx + HTTPS**. Domain `*.onrender.com`,
`*.rf.gd`, atau domain sendiri — bukan `*.pages.dev`.

---

## Opsi 1 — Render.com (rekomendasi, gratis, PC boleh dimatikan)

Cocok kalau mau link permanen. Free tier: RAM 512 MB, **tidur setelah 15 menit idle**
(request pertama setelah tidur lambat 30–60 detik), lalu bangun sendiri.

### Langkah

1. **Push proyek ke GitHub** (repo private juga boleh):
   ```bash
   git add .
   git commit -m "siap deploy"
   git branch -M main
   git remote add origin https://github.com/USERNAME/ujianku.git
   git push -u origin main
   ```
   `config.php` dan `.env` otomatis tidak ikut (sudah ada di `.gitignore`).

2. Buka <https://render.com> → daftar (bisa pakai GitHub) → **New → Web Service**.

3. Pilih repo `ujianku`. Isi:
   - **Name**: `ujianku` (URL jadi `https://ujianku-xxxx.onrender.com`)
   - **Runtime**: `Docker`
   - **Plan**: `Free`
   - **Region**: `Singapore` (paling dekat Indonesia)
   - **Dockerfile Path**: `./Dockerfile`

4. Bagian **Environment Variables**, tambahkan:
   | Key | Value |
   |---|---|
   | `SUPABASE_URL` | `https://daxzuykbvufbgjhiltxu.supabase.co` |
   | `SUPABASE_KEY` | **service_role** key Supabase (bukan anon) |

   Ambil di Supabase → Project Settings → API → `service_role` (secret).

5. Klik **Create Web Service**. Tunggu build ±3–5 menit.

6. Buka URL-nya → `landing.php` harus tampil. Tes login siswa/guru/admin.

> Kalau tidak mau klik manual, repo sudah punya `render.yaml`: pakai **New → Blueprint**,
> lalu isi dua env var yang sama.

### Custom domain (opsional)
Render → Settings → Custom Domains → tambah `ujianku.namadomain.com`, lalu buat CNAME
sesuai instruksi. HTTPS otomatis.

---

## Opsi 2 — InfinityFree (gratis, tanpa Docker, upload FTP) — DIPILIH

Cocok kalau tidak mau pakai kartu kredit / GitHub. Dapat subdomain gratis
seperti `https://ujianku.rf.gd`. Yang disediakan: **PHP 8.4**, 5 GB disk,
bandwidth tanpa batas, free SSL, dan dukungan `.htaccess` penuh.

Kabar baik: aplikasi ini **tidak butuh MySQL**. Semua data ada di Supabase
dan diakses dari server lewat HTTPS keluar — dan koneksi keluar **diizinkan**
di InfinityFree. Jadi tidak perlu impor database apa pun.

### Langkah

1. **Kemas dulu di lokal** (sekali per perubahan kode):
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\kemas-deploy.ps1
   ```
   Perintah ini membuat folder **`dist\`** berisi 78 berkas yang benar-benar
   dipakai. Semua yang berbahaya/tidak perlu (SQL, `.env`, `node_modules`,
   prototipe `.html`, skrip dev) **tidak ikut**.

   Kalau mau upload tanpa membawa `config.php` lokal (buat sendiri di server),
   tambahkan `-TanpaKunci`.

2. Daftar di <https://infinityfree.com> → **Create Account** → pilih subdomain
   (mis. `ujianku-kelas.rf.gd`). Akun jadi dalam beberapa menit.

3. **Control Panel → PHP Configuration** → pilih **PHP 8.4** (atau versi
   tertinggi yang tersedia). Jangan biarkan di 7.x.

4. **Control Panel → Online File Manager** (atau FTP pakai FileZilla).
   Masuk ke folder **`htdocs/`**, hapus isi bawaan, lalu upload:
   - cara cepat: zip isi `dist\` → upload satu `.zip` → klik **Extract**
   - cara manual: upload **isi** `dist\` (bukan foldernya) ke `htdocs/`

   Pastikan hasilnya: `htdocs/landing.php`, `htdocs/api/`, `htdocs/assets/`,
   `htdocs/.htaccess` (berkas titik sering tidak terlihat — aktifkan
   "show hidden files").

5. **Control Panel → SSL/TLS** → aktifkan **Free SSL**, tunggu sampai
   `https://domainmu` bisa dibuka tanpa peringatan. Setelah itu buka komentar
   blok "PAKSA HTTPS" di `.htaccess`.

6. **Login admin** dulu (`login-admin.php`, akun `Admin Utama`), lalu buka
   **`https://domainmu/cek-lingkungan.php`**. Semua baris harus **OK**.
   Kalau ada yang merah, halaman itu menyebut penyebabnya.
   Untuk menyalin hasilnya: `cek-lingkungan.php?teks=1`.

   (Halaman ini butuh sesi admin supaya siswa yang memegang link tidak bisa
   membaca info server. Kalau login admin sendiri bermasalah, ada tombol
   darurat `$BUKA_TANPA_LOGIN = true` di baris atas berkas itu.)

7. **Hapus `cek-lingkungan.php`** setelah semua hijau.

8. Tes alur penuh: login guru → buat ulangan → tambah soal → login siswa →
   kerjakan → lihat hasil di akun guru.

### Batasan InfinityFree yang WAJIB diketahui

| Hal | Dampak | Penanganan |
|---|---|---|
| **Security check `?i=1`** | Pengunjung non-browser (skrip, curl, aplikasi lain) diblokir dan diberi halaman HTML. | Tidak masalah: semua `api/*.php` dipanggil dari JavaScript di halaman yang sama, jadi lolos otomatis. |
| **Batas hit / CPU harian** | Polling cepat (ruang tunggu, papan peringkat) memakan banyak "hit". | Untuk kelas < 40 siswa aman. Kalau lebih, perpanjang interval polling (lihat catatan di bawah). |
| **Tidak ada cron** | Tidak ada tugas terjadwal. | Aplikasi tidak butuh cron. |
| **`data/coba_login.json`** | Bisa hilang saat maintenance host. | Hanya memengaruhi rate-limit login; data ujian tidak tersentuh. |
| **Pertama dibuka agak lambat** | Host "membangunkan" akun. | Normal, hanya sekali. |

> Kalau jumlah siswa banyak dan polling terasa membebani, perpanjang interval
> di `assets/js/game-mode.js` (papan peringkat) dan `ruang_siswa.php` (status
> ruang) dari ±1–2 detik menjadi ±5 detik. Itu memotong hit hingga 70% tanpa
> terasa oleh siswa.

---

## Opsi 3 — Cloudflare Tunnel (paling cepat, laptop harus nyala)

Proyek ini sudah punya `tunnel-cloudflare-http2.mjs` + `jalankan-publik.ps1`,
dan link aktif tersimpan di `url-publik.txt`.

```powershell
# terminal 1: server PHP
C:\Users\alokg\php\php.exe -S 127.0.0.1:8000 router.php

# terminal 2: tunnel publik
powershell -ExecutionPolicy Bypass -File .\jalankan-publik.ps1
```

- Link `https://xxx.trycloudflare.com` **berubah setiap tunnel dijalankan ulang**.
- Untuk link tetap: buat **named tunnel** di Cloudflare Zero Trust, arahkan ke
  `http://127.0.0.1:8000`, pasang di domain sendiri.
- Cocok untuk ujian di kelas: laptop guru menyala selama ujian.

---

## Tes lokal dengan Docker (opsional, sebelum deploy)

```powershell
docker build -t ujianku .
docker run --rm -p 8080:8080 `
  -e SUPABASE_URL="https://daxzuykbvufbgjhiltxu.supabase.co" `
  -e SUPABASE_KEY="SERVICE_ROLE_KEY" `
  ujianku
```
Buka <http://localhost:8080/landing.php>.

---

## Checklist setelah online

- [ ] `migrations/tambah-admin.sql` sudah dijalankan di Supabase
- [ ] Buka `cek-lingkungan.php` → **semua baris OK**, lalu hapus berkasnya
- [ ] Login admin jalan → **ganti password `admin123`**
- [ ] Login guru & siswa jalan
- [ ] Buat ulangan → tambah soal → kerjakan sebagai siswa → nilai muncul
- [ ] Upload foto soal (masuk ke Supabase Storage, aman saat server restart)
- [ ] Mode gelap dicek di HP (tombol tema di kanan atas) — semua halaman
- [ ] Link dibagikan ke siswa

Catatan: `data/coba_login.json` (rate-limit login) hilang setiap server restart di
hosting. Itu wajar dan tidak memengaruhi data ujian.

---

## Troubleshooting

| Gejala | Penyebab / solusi |
|---|---|
| `Application failed to respond` | Container belum listen di `$PORT`. Dockerfile sudah mengatur; cek log Render. |
| Halaman 500 "Supabase belum dikonfigurasi" | Env var `SUPABASE_URL` / `SUPABASE_KEY` belum diisi. |
| Data kosong / 401 / RLS error | `SUPABASE_KEY` masih **anon**. Ganti ke **service_role**. |
| CSS/JS tidak muncul | Folder `assets/` belum ter-upload / path salah. |
| Request pertama lambat 30–60 detik | Normal di Render free tier (bangun dari tidur). |
| `build failed` di Render | Pastikan `Dockerfile` ada di root repo dan tidak ikut `.dockerignore`. |
| Upload foto gagal | Bucket `soal-foto` dibuat otomatis; pastikan service_role valid. |
| **InfinityFree**: muncul tulisan *"This site requires Javascript to work"* | Itu security check host. Buka lewat browser biasa (JS aktif), jangan lewat curl/skrip. Klik sekali untuk lolos. |
| **InfinityFree**: halaman 403 saat dipanggil alat/API dari luar | Normal — host memblokir akses programatik dari luar. Aplikasi ini memanggil API-nya dari halaman sendiri, jadi tetap jalan. |
| **InfinityFree**: 500 setelah upload `.htaccess` | Biasanya `php_value` di `.htaccess` saat hosting pakai PHP-FPM. Berkas `.htaccess` proyek ini sudah tidak memakainya — jangan tambahkan. |
| **InfinityFree**: login gagal / balik ke halaman login | SSL belum aktif tapi `.htaccess` sudah memaksa HTTPS, atau `Secure` cookie dipasang di http. Aktifkan SSL dulu, baru buka blok "PAKSA HTTPS". |
| **InfinityFree**: satu akun ke-lock "terkunci" padahal password benar | Rate-limit 5 percobaan salah / 15 menit. Tunggu, atau hapus `data/coba_login.json` lewat File Manager. |

---

### Keamanan

- `service_role` **hanya** di `config.php` server (atau Environment Variables), jangan
  pernah di JavaScript atau repo. `config.php` tidak ikut git.
- **Session diperkeras terpusat di `sesi.php`**: cookie `HttpOnly` + `SameSite=Lax` +
  `Secure` (otomatis saat HTTPS), `use_strict_mode` (tahan session fixation), session
  id diputar ulang saat login, batas diam 8 jam. Diuji: 22/24 uji `cek-lingkungan.php`.
- `.htaccess` memblokir akses langsung ke `*.sql`, `*.md`, `.env`, `config.php`,
  `sesi.php`, `koneksi.php`, `_koreksi.php`, `data/`, `migrations/`, dan berkas dev.
- RPC `buat_guru` / `buat_admin` sudah di-`REVOKE` dari `anon`/`authenticated`.
- **Belum ada**: token CSRF (kerangkanya sudah disiapkan di `sesi.php`) dan validasi
  skor di sisi server. Keduanya langkah berikutnya.