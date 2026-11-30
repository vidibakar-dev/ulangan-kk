-- ============================================================
--  Tambah kolom `kelas` pada tabel ulangan
--
--  Kenapa: halaman "Buat Ulangan" sudah punya pilihan Kelas
--  (10/11/12 x RPL/TITL/TKJ/DKV/MP/BR), tetapi dulu nilainya tidak
--  pernah disimpan karena kolomnya tidak ada. Berkas ini menambahkannya.
--
--  Cara pakai: buka Supabase -> SQL Editor -> tempel isi berkas ini -> Run.
--  Aman dijalankan berulang (pakai IF NOT EXISTS).
--
--  Selama migrasi ini belum dijalankan, aplikasi TETAP BISA membuat
--  ulangan - hanya pilihan kelasnya yang tidak tersimpan (api/ulangan.php
--  otomatis mengulang tanpa kolom `kelas` kalau penyimpanan gagal).
-- ============================================================

alter table public.ulangan
  add column if not exists kelas varchar(40);

comment on column public.ulangan.kelas is
  'Kelas sasaran ulangan, contoh: "11 RPL". Kosong = semua kelas.';

-- Pastikan PostgREST langsung mengenali kolom baru.
notify pgrst, 'reload schema';