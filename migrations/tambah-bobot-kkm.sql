-- Tahap 6: bobot soal + KKM kelulusan.
-- bobot: porsi nilai soal terhadap nilai akhir (default 1). kkm: batas lulus (default 75).
-- Jalankan di Supabase SQL editor. Aman diulang (if not exists).
alter table soal
  add column if not exists bobot integer not null default 1;

alter table ulangan
  add column if not exists kkm integer not null default 75;
