-- Jalankan di Supabase SQL Editor (Dashboard > SQL Editor > New query > Run).
-- Fitur anti-curang: pelanggaran siswa dicatat per user+ulangan,
-- guru bisa set batasnya, dan saat batas tercapai ujian selesai otomatis.

-- 1) Pelanggaran: tambah kaitan ke siswa & ulangan
--    (kolom lama: id, created_at, nama_siswa, kelas, jenis_pelanggaran)
alter table "Pelanggaran"
  add column if not exists userid bigint,
  add column if not exists ulanganid bigint;

-- 2) Ulangan: batas pelanggaran yang disetel guru (default 5 kali)
alter table ulangan
  add column if not exists maks_pelanggaran integer not null default 5;
