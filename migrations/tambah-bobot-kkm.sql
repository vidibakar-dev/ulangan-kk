alter table soal
  add column if not exists bobot integer not null default 1;
alter table ulangan
  add column if not exists kkm integer not null default 75;
