-- Pembahasan untuk siswa (cek soal benar/salah + kunci).
-- Jalankan di Supabase SQL editor.

-- 1) Izin guru per ulangan: bolehkah siswa membuka pembahasan.
alter table ulangan
  add column if not exists buka_pembahasan boolean not null default false;

-- 2) Jawaban per soal per siswa (untuk pembahasan + nilai dihitung server).
-- Nama tabel: jawaban_peserta (jawaban_siswa sudah dipakai tabel lama lain).
create table if not exists jawaban_peserta (
  id bigint generated always as identity primary key,
  ulanganid bigint not null,
  userid bigint not null,
  soalid bigint not null,
  pilihan text not null,
  unique (ulanganid, userid, soalid)
);

create index if not exists idx_jawaban_peserta_ujian
  on jawaban_peserta (ulanganid, userid);
