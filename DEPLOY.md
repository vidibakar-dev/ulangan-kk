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

## Opsi 2 — InfinityFree / ByetHost (gratis, tanpa Docker, upload FTP)

Cocok kalau tidak mau pakai GitHub. Dapat subdomain gratis seperti
`https://ujianku.rf.gd`.

1. Daftar di <https://infinityfree.com> → **Create Account** → pilih subdomain.
2. Buka **Control Panel → Online File Manager** (atau FTP pakai FileZilla).
3. Upload **isi folder proyek** ke `htdocs/` (bukan folder proyeknya):
   - semua `*.php`, `*.css`, `*.js`, `*.html`
   - folder `assets/`, `api/`
   - **jangan** upload `node_modules/`, `audit2/`, `migrations/`, `*.sql`, `_*.mjs`
4. Karena InfinityFree tidak punya Environment Variables, buat `config.php` di server:
   ```php
   <?php
   return [
     'url' => 'https://daxzuykbvufbgjhiltxu.supabase.co',
     'key' => 'SERVICE_ROLE_KEY_DI_SINI',
   ];
   ```
   (isi `key` dengan service_role, bukan anon)
5. Set **PHP version 8.2+** di Control Panel → PHP Configuration.
6. Buka domainnya. Kalau muncul halaman "bot protection", klik lanjut sekali.

Keterbatasan: kadang ada halaman anti-bot, batas CPU harian, dan tidak ada SSH.
Untuk pemakaian kelas biasanya cukup.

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
- [ ] Login admin jalan → **ganti password `admin123`**
- [ ] Login guru & siswa jalan
- [ ] Buat ulangan → tambah soal → kerjakan sebagai siswa → nilai muncul
- [ ] Upload foto soal (masuk ke Supabase Storage, aman saat server restart)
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

---

### Keamanan

- `service_role` **hanya** di Environment Variables hosting, jangan pernah di JavaScript
  atau repo.
- `.htaccess` baru memblokir akses langsung ke `*.sql`, `*.md`, `.env`, `config.php`,
  `data/`, dan `migrations/` saat berjalan di Apache.
- RPC `buat_guru` / `buat_admin` sudah di-`REVOKE` dari `anon`/`authenticated`.