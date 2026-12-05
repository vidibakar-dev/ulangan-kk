alter table ulangan
  add column if not exists buka_pembahasan boolean not null default false;
create table if not exists jawaban_peserta (
  id bigint generated always as identity primary key,
  ulanganid bigint not null,
  userid bigint not null,
  soalid bigint not null,
  pilihan text not null,
  unique (ulanganid, userid, soalid)
);
create index if not exists idx_jawaban_peserta_ujian
  on jawaban_peserta (ulanganid, userid);
