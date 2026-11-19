-- fungsi login, jalanin sekali di sql editor.
-- CATATAN: versi terbaru pakai hash bcrypt (aman). Kalau database kamu
-- masih versi lama (password teks biasa), jalankan
-- migrations/tambah-password-hash.sql — file itu sudah berisi
-- login_user versi hash + migrasi data + fungsi buat_siswa/ubah_password.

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
    and (
      (u.password_hash is not null and u.password_hash <> ''
        and u.password_hash = crypt(p_password, u.password_hash))
      or (coalesce(u.password_hash, '') = '' and u.password = p_password)
    )
    and (
      p_peran <> 'siswa'
      or lower(trim(coalesce(u.kelas, ''))) = lower(trim(coalesce(p_kelas, '')))
    )
  limit 1;
$$;

-- boleh dipanggil anon
grant execute on function login_user(text, text, text, text) to anon, authenticated;

-- kunci baca tabel users dari anon
revoke select on table users from anon;

-- Uji cepat setelah dijalankan (harus mengembalikan 1 baris Steve):
-- select * from login_user('siswa', 'Steve', 'XI RPL 2', 'siswa123');
