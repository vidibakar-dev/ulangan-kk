-- Acak urutan soal & opsi jawaban per siswa (anti-contek).
-- Jalankan di Supabase SQL editor.
alter table ulangan
  add column if not exists acak_soal boolean not null default false;
