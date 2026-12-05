alter table ulangan
  add column if not exists kode_ruang text;
create unique index if not exists idx_ulangan_kode_ruang
  on ulangan (kode_ruang)
  where kode_ruang is not null;
