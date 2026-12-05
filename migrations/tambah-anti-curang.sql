alter table "Pelanggaran"
  add column if not exists userid bigint,
  add column if not exists ulanganid bigint;
alter table ulangan
  add column if not exists maks_pelanggaran integer not null default 5;
