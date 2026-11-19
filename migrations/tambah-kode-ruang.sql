-- Kode ruang: ujian hanya bisa dibuka siswa lewat kode (seperti join code Quizizz).
-- Jika kode_ruang terisi, ujian tidak muncul di daftar siswa sampai selesai.
-- Kode yang sama tidak boleh dipakai dua ulangan (unique index parsial).
-- Jalankan di Supabase SQL editor. Aman diulang (if not exists).
alter table ulangan
  add column if not exists kode_ruang text;

create unique index if not exists idx_ulangan_kode_ruang
  on ulangan (kode_ruang)
  where kode_ruang is not null;
