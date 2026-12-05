create table if not exists avatar_siswa (
  userid bigint primary key,
  warna text not null default 'kuning',
  topi text not null default 'pesta'
);
