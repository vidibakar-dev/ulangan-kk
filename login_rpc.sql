-- ============================================================
-- RPC login untuk Ujianku
-- Jalankan di Supabase Dashboard > SQL Editor > Run.
--
-- Tujuan: halaman login (anon) TIDAK membaca tabel "users"
-- langsung, sehingga password tidak bisa diunduh siapa pun.
-- Anon hanya boleh memanggil fungsi ini; fungsi yang mencocokkan
-- dan mengembalikan akun tanpa kolom password.
-- ============================================================

create or replace function login_user(
  p_peran   text,
  p_nama    text,
  p_kelas   text default null,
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
    and u.password = p_password
    and (
      p_peran <> 'siswa'
      or lower(trim(coalesce(u.kelas, ''))) = lower(trim(coalesce(p_kelas, '')))
    )
  limit 1;
$$;

-- Anon & user login boleh memanggil fungsi ini.
grant execute on function login_user(text, text, text, text) to anon, authenticated;

-- (Opsional, disarankan) Tutup akses baca tabel users dari anon.
-- RLS biasanya sudah memblokir, tapi ini mengunci lebih rapat.
revoke select on table users from anon;

-- Uji cepat setelah dijalankan (harus mengembalikan 1 baris Steve):
-- select * from login_user('siswa', 'Steve', 'XI RPL 2', 'siswa123');