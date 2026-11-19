-- Acak opsi jawaban terpisah dari acak urutan soal.
-- acak_soal (lama): acak soal + opsi. acak_opsi (baru): hanya opsi, nomor soal tetap.
-- Jalankan di Supabase SQL editor. Aman diulang (if not exists).
alter table ulangan
  add column if not exists acak_opsi boolean not null default false;
