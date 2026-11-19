-- Waktu pengerjaan per soal (detik) untuk analitik guru.
-- Jalankan di Supabase SQL editor.
alter table jawaban_peserta
  add column if not exists detik integer not null default 0;
