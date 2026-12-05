create table if not exists koin_siswa (
  userid bigint primary key,
  saldo integer not null default 0
);
create table if not exists item_siswa (
  userid bigint not null,
  item text not null,
  primary key (userid, item)
);
create table if not exists koin_log (
  userid bigint not null,
  ulanganid bigint not null,
  jumlah integer not null,
  primary key (userid, ulanganid)
);
