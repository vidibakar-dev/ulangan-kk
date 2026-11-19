# Ujianku

Ulangan harian online: guru menyusun soal, siswa mengerjakan lewat browser,
nilai dihitung otomatis dan tersimpan di satu database (Supabase).

- **PHP 8** (tanpa framework) + **Apache** untuk produksi
- Frontend: HTML/CSS/JS vanilla, 3 tema (Ceria/Quizizz, Natural, Gelap)
- Data & file upload: Supabase (Postgres + Storage)

---

## Link publik

**Sekarang (tunnel dari laptop):** lihat isi `url-publik.txt` (berubah tiap tunnel restart).

Aktif selama laptop menyala dan `jalankan-publik.ps1` berjalan. Link
`trycloudflare.com` berubah setiap tunnel dijalankan ulang.

**Permanen:** deploy ke Render — lihat [DEPLOY.md](DEPLOY.md).

---

## Jalankan di lokal

```powershell
# 1. isi kredensial server
copy config.contoh.php config.php
#    lalu ganti 'key' dengan service_role key Supabase

# 2. jalankan
C:\Users\alokg\php\php.exe -S 127.0.0.1:8000 router.php
```

Buka <http://127.0.0.1:8000/landing.php>.

Kredensial juga bisa lewat environment variable (dipakai saat hosting):

| Variable | Isi |
|---|---|
| `SUPABASE_URL` | `https://<project>.supabase.co` |
| `SUPABASE_KEY` | **service_role** key (bukan anon) |

Urutan yang dibaca `koneksi.php`: env var → `config.php` → `.env`
(khusus `SUPABASE_SERVICE_KEY`).

---

## Database

Jalankan **sekali** di Supabase SQL Editor:

1. `rebuild-database.sql` — untuk database baru (skema lengkap), **atau**
2. `migrations/tambah-admin.sql` — untuk database yang sudah ada, menambah
   role `admin` + RPC `buat_guru()` / `buat_admin()`.

Akun admin pertama: **Admin Utama / admin123** — segera ganti setelah login.

---

## Deploy (Render, gratis)

Repo ini sudah punya `Dockerfile` + `render.yaml`.

1. Render → **New → Web Service** → hubungkan GitHub → pilih repo ini.
2. Runtime **Docker**, Plan **Free**, Region **Singapore**.
3. Environment Variables:
   - `SUPABASE_URL`
   - `SUPABASE_KEY` (service_role)
4. Create. Link jadi `https://ujianku-xxxx.onrender.com`.

Detail lengkap + alternatif (InfinityFree, Cloudflare Tunnel, Docker lokal):
**[DEPLOY.md](DEPLOY.md)**.

---

## Halaman

| URL | Untuk |
|---|---|
| `landing.php` | halaman depan |
| `login-siswa.php` | masuk siswa |
| `login-guru.php` | masuk guru |
| `login-admin.php` | masuk admin |
| `siswa.php` | dashboard siswa |
| `guru.php` | dashboard guru |
| `admin.php` | kelola akun guru & siswa |

## Keamanan

- `service_role` hanya di server (env var), tidak pernah di browser/repo.
- RPC `buat_guru` / `buat_admin` di-`REVOKE` dari `anon` & `authenticated`.
- `.htaccess` memblokir akses langsung ke `*.sql`, `*.md`, `.env`,
  `config.php`, `data/`, dan `migrations/` saat berjalan di Apache.