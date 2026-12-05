alter table if exists public.jawaban_peserta
  add column if not exists isi_teks text,
  add column if not exists nilai_koreksi numeric,
  add column if not exists komentar_guru text;
