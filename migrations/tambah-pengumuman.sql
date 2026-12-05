create table if not exists pengumuman (
  pengumumanid bigint generated always as identity primary key,
  guruid       integer not null,
  judul        varchar(120) not null,
  isi          text not null,
  kelas_target varchar(40),
  dibuat       timestamptz not null default now()
);
alter table pengumuman enable row level security;
drop policy if exists "pengumuman bisa dibaca yang login" on pengumuman;
create policy "pengumuman bisa dibaca yang login"
  on pengumuman for select
  to authenticated
  using (true);
create index if not exists idx_pengumuman_dibuat
  on pengumuman (dibuat desc);
