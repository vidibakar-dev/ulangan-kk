alter table ulangan
  add column if not exists acak_soal boolean not null default false;
