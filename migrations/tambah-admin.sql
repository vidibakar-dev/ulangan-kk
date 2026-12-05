create extension if not exists pgcrypto;
set search_path = public, extensions;
alter type peran_user add value if not exists 'admin';
commit;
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
revoke all on function buat_guru(text, text)  from public;
revoke all on function buat_guru(text, text)  from anon, authenticated;
revoke all on function buat_admin(text, text) from public;
revoke all on function buat_admin(text, text) from anon, authenticated;
grant execute on function login_user(text, text, text, text) to anon, authenticated;
insert into users (nama, kelas, password, password_hash, peran)
select 'Admin Utama', null, '', crypt('admin123', gen_salt('bf', 10)), 'admin'
where not exists (select 1 from users where peran = 'admin');
