create table if not exists ruang_sesi (
  sesiid bigint generated always as identity primary key,
  ulanganid bigint not null,
  kode text not null,
  status text not null default 'terbuka',
  dibuka_pada timestamptz not null default now(),
  dimulai_pada timestamptz,
  diakhiri_pada timestamptz
);
create unique index if not exists idx_ruang_sesi_kode_hidup
  on ruang_sesi (kode)
  where status in ('terbuka', 'berjalan');
create index if not exists idx_ruang_sesi_ulanganid
  on ruang_sesi (ulanganid);
create table if not exists ruang_peserta (
  pesertaid bigint generated always as identity primary key,
  sesiid bigint not null,
  userid bigint not null,
  joined_at timestamptz not null default now()
);
create unique index if not exists idx_ruang_peserta_unik
  on ruang_peserta (sesiid, userid);
create index if not exists idx_ruang_peserta_sesi
  on ruang_peserta (sesiid);
