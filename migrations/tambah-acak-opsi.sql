alter table ulangan
  add column if not exists acak_opsi boolean not null default false;
