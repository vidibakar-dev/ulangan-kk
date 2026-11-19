-- ============================================================
--  TAMBAH ROLE "admin" + PEMBUATAN AKUN GURU
--  Jalankan SEKALI di Supabase SQL Editor. Aman diulang.
-- ============================================================
--  Apa yang dilakukan file ini:
--   1. Tambah nilai 'admin' ke enum peran_user.
--   2. Tambah RPC buat_guru()  -> bikin akun guru (password di-hash bcrypt).
--   3. Tambah RPC buat_admin() -> bikin akun admin (buat bootstrap admin lain).
--   4. Bikin akun admin pertama (nama: Admin Utama, password: admin123).
--
--  Catatan keamanan:
--   - RPC buat_guru / buat_admin TIDAK digrant ke anon/authenticated dan
--     di-REVOKE dari public. Hanya server PHP (service_role) yang boleh
--     memanggilnya, lewat api/admin.php. Jadi pemakai publishable key dari
--     browser tetap tidak bisa bikin akun guru/admin sendiri.
--   - Login admin tetap lewat fungsi login_user() yang sudah ada, cukup
--     dipanggil dengan p_peran = 'admin'.
-- ============================================================

create extension if not exists pgcrypto;
-- pgcrypto ada di schema "extensions" (bukan public). Masukkan ke search_path
-- supaya crypt()/gen_salt() di bawah ini bisa ditemukan.
set search_path = public, extensions;

-- ------------------------------------------------------------
-- 1. enum peran: guru, siswa, admin
-- ------------------------------------------------------------
-- CATATAN: ALTER TYPE ... ADD VALUE tidak boleh dipakai di transaksi
-- yang SAMA dengan pemakaian nilainya ("unsafe use of new value").
-- Baris commit; ini memisahkan transaksinya supaya aman di SQL Editor.
alter type peran_user add value if not exists 'admin';
commit;

-- ------------------------------------------------------------
-- 2. buat akun guru (dipanggil api/admin.php)
-- ------------------------------------------------------------
create or replace function buat_guru(
  p_nama     text,
  p_password text
)
returns table (userid integer, nama varchar, kelas varchar, peran peran_user)
language sql
security definer
set search_path = public, extensions
as $$
  insert into users (nama, kelas, password, password_hash, peran)
  values (trim(p_nama), null, '', crypt(p_password, gen_salt('bf', 10)), 'guru')
  returning userid, nama, kelas, peran;
$$;

-- ------------------------------------------------------------
-- 3. buat akun admin (dipakai kalau mau nambah admin lagi)
-- ------------------------------------------------------------
create or replace function buat_admin(
  p_nama     text,
  p_password text
)
returns table (userid integer, nama varchar, kelas varchar, peran peran_user)
language sql
security definer
set search_path = public, extensions
as $$
  insert into users (nama, kelas, password, password_hash, peran)
  values (trim(p_nama), null, '', crypt(p_password, gen_salt('bf', 10)), 'admin')
  returning userid, nama, kelas, peran;
$$;

-- ------------------------------------------------------------
-- 3b. KUNCI AKSES RPC
-- ------------------------------------------------------------
-- PostgreSQL otomatis memberi EXECUTE ke PUBLIC untuk fungsi baru, dan
-- Supabase memberi default privilege ke anon/authenticated. Jadi "tidak
-- digrant" saja TIDAK cukup -> wajib di-revoke eksplisit, supaya publishable
-- key dari browser tidak bisa bikin akun guru/admin.
revoke all on function buat_guru(text, text)  from public;
revoke all on function buat_guru(text, text)  from anon, authenticated;
revoke all on function buat_admin(text, text) from public;
revoke all on function buat_admin(text, text) from anon, authenticated;

-- pastikan fungsi login tetap bisa dipakai halaman login (anon key)
grant execute on function login_user(text, text, text, text) to anon, authenticated;

-- ------------------------------------------------------------
-- 4. akun admin pertama (hanya kalau belum ada admin sama sekali)
--    >>> GANTI PASSWORDNYA SETELAH MASUK! <<<
-- ------------------------------------------------------------
insert into users (nama, kelas, password, password_hash, peran)
select 'Admin Utama', null, '', crypt('admin123', gen_salt('bf', 10)), 'admin'
where not exists (select 1 from users where peran = 'admin');

-- ============================================================
--  UJI CEPAT (jalankan satu-satu, harus berhasil):
--    a) select userid, nama, peran from users where peran = 'admin';
--    b) select * from login_user('admin', 'Admin Utama', null, 'admin123');
--    c) select * from buat_guru('Guru Contoh', 'guru123');
--    d) -- HARUS false: anon tidak boleh bikin guru
--       select has_function_privilege('anon',
--              'buat_guru(text,text)', 'execute');
--    e) -- HARUS false juga
--       select has_function_privilege('authenticated',
--              'buat_admin(text,text)', 'execute');
-- ============================================================
