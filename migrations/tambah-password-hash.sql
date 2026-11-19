-- ============================================================
-- KEAMANAN PASSWORD: pindah dari teks biasa ke hash bcrypt.
-- Jalankan SEKALI di Supabase SQL editor. Aman diulang.
-- ============================================================
-- Apa yang dilakukan file ini:
--   1. Aktifkan pgcrypto (untuk fungsi crypt / bcrypt).
--   2. Tambah kolom users.password_hash.
--   3. Isi password_hash semua akun lama dari kolom password,
--      lalu KOSONGKAN kolom password (teks biasa dihapus total).
--   4. Ganti fungsi login_user agar mencocokkan hash.
--   5. Tambah fungsi buat_siswa & ubah_password (password otomatis
--      di-hash di database, PHP tidak pernah mengirim hash sendiri).
-- ============================================================

create extension if not exists pgcrypto;

alter table users
  add column if not exists password_hash text;

-- 1x hashing untuk semua akun lama (bcrypt, cost 10)
update users
   set password_hash = crypt(password, gen_salt('bf', 10))
 where (password_hash is null or password_hash = '')
   and password is not null
   and password <> '';

-- teks biasa tidak disimpan lagi
update users set password = '' where password <> '';

-- ------------------------------------------------------------
-- login: cocokkan bcrypt hash. baris lama yang belum ke-hash
-- (hash kosong) masih dicocokkan teks biasa sebagai jaring
-- pengaman, tapi setelah migrasi di atas semua baris sudah hash.
-- ------------------------------------------------------------
create or replace function login_user(
  p_peran    text,
  p_nama     text,
  p_kelas    text default null,
  p_password text default null
)
returns table (userid integer, nama varchar, kelas varchar, peran peran_user)
language sql
security definer
set search_path = public
as $$
  select u.userid, u.nama, u.kelas, u.peran
  from users u
  where u.peran::text = p_peran
    and lower(u.nama) = lower(trim(p_nama))
    and (
      -- jalur utama: bcrypt hash
      (u.password_hash is not null and u.password_hash <> ''
        and u.password_hash = crypt(p_password, u.password_hash))
      -- jaring pengaman baris lama yang belum ke-hash
      or (coalesce(u.password_hash, '') = '' and u.password = p_password)
    )
    and (
      p_peran <> 'siswa'
      or lower(trim(coalesce(u.kelas, ''))) = lower(trim(coalesce(p_kelas, '')))
    )
  limit 1;
$$;

grant execute on function login_user(text, text, text, text) to anon, authenticated;

-- ------------------------------------------------------------
-- buat akun siswa: password di-hash di sisi database.
-- dipakai api/akun.php (service_role). balikin baris akun barunya.
-- ------------------------------------------------------------
create or replace function buat_siswa(
  p_nama     text,
  p_kelas    text,
  p_password text
)
returns table (userid integer, nama varchar, kelas varchar, peran peran_user)
language sql
security definer
set search_path = public
as $$
  insert into users (nama, kelas, password, password_hash, peran)
  values (p_nama, p_kelas, '', crypt(p_password, gen_salt('bf', 10)), 'siswa')
  returning userid, nama, kelas, peran;
$$;

-- ------------------------------------------------------------
-- ubah password akun (reset oleh guru / ganti sendiri).
-- ------------------------------------------------------------
create or replace function ubah_password(
  p_userid   integer,
  p_password text
)
returns table (hasil boolean)
language sql
security definer
set search_path = public
as $$
  update users
     set password_hash = crypt(p_password, gen_salt('bf', 10)),
         password = ''
   where userid = p_userid;
  select true;
$$;

-- ------------------------------------------------------------
-- verifikasi password satu akun (untuk "ganti password sendiri").
-- balikin true kalau p_password cocok.
-- ------------------------------------------------------------
create or replace function cek_password(
  p_userid   integer,
  p_password text
)
returns table (hasil boolean)
language sql
security definer
set search_path = public
as $$
  select coalesce((
    select (password_hash is not null and password_hash <> ''
              and password_hash = crypt(p_password, password_hash))
        or (coalesce(password_hash, '') = '' and password = p_password)
    from users
    where userid = p_userid
  ), false) as hasil;
$$;

-- ------------------------------------------------------------
-- Uji cepat setelah dijalankan (harus mengembalikan 1 baris):
-- select * from login_user('siswa', 'Steve', 'XI RPL 2', 'siswa123');
--
-- Pastikan semua password lama sudah ter-hash (harus 0):
-- select count(*) from users where coalesce(password_hash,'') = '';
-- ------------------------------------------------------------
