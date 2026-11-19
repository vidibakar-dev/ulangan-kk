-- Tambah kolom foto untuk soal (migrasi fitur "soal bergambar").
-- Jalankan di Supabase Dashboard > SQL Editor > New query > Run.
alter table soal add column if not exists gambar text;
