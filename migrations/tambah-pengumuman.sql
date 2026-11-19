-- ============================================================
-- Papan Pengumuman: guru menulis pengumuman, siswa melihatnya
-- di dasbor. Jalankan sekali di Supabase SQL editor. Aman diulang.
-- ============================================================
-- kelas_target NULL = semua kelas. Isi teks kelas = khusus kelas itu
-- (pencocokan tidak peduli huruf besar/kecil, dilakukan di PHP).
-- ============================================================

create table if not exists pengumuman (
  pengumumanid bigint generated always as identity primary key,
  guruid       integer not null,
  judul        varchar(120) not null,
  isi          text not null,
  kelas_target varchar(40),
  dibuat       timestamptz not null default now()
);

-- RLS: aplikasi PHP memakai service_role (bebas RLS),
-- kebijakan ini hanya pengaman kalau ada akses langsung browser.
alter table pengumuman enable row level security;

drop policy if exists "pengumuman bisa dibaca yang login" on pengumuman;
create policy "pengumuman bisa dibaca yang login"
  on pengumuman for select
  to authenticated
  using (true);

-- index bantu urutan terbaru dulu
create index if not exists idx_pengumuman_dibuat
  on pengumuman (dibuat desc);
