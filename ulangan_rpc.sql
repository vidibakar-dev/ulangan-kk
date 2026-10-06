-- daftar ulangan aktif untuk dashboard siswa.
-- jalanin sekali di supabase > sql editor.
create or replace function daftar_ulangan_aktif()
returns table (ulanganid integer, nama_ujian varchar, nama_mapel varchar, durasi integer)
language sql security definer set search_path = public
as $$
  select u.ulanganid, u.nama_ujian, m.nama_mapel, u.durasi
  from ulangan u join mapel m on m.mapelid = u.mapelid
  where u.status::text = 'aktif'
  order by u.tanggal_dimulai;
$$;

grant execute on function daftar_ulangan_aktif() to anon, authenticated;

-- tes (harus keluar daftar / kosong kalau belum ada yang aktif):
-- select * from daftar_ulangan_aktif();
