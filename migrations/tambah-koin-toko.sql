-- Koin dan koleksi aksesori siswa.
-- Jalankan di Supabase SQL editor.
create table if not exists koin_siswa (
  userid bigint primary key,
  saldo integer not null default 0
);

create table if not exists item_siswa (
  userid bigint not null,
  item text not null,
  primary key (userid, item)
);

-- Jejak pemberian koin (anti ganda untuk 1 ulangan).
create table if not exists koin_log (
  userid bigint not null,
  ulanganid bigint not null,
  jumlah integer not null,
  primary key (userid, ulanganid)
);
