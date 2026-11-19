-- Mode game (Quizizz) — jalanin sekali di supabase > sql editor.
-- 1) game_aktif: guru bisa mengaktifkan mode game per ulangan.
-- 2) poin: total poin game tersimpan di pengerjaan (nilai tetap 0-100 dari poin).
-- 3) poin_sementara: poin live antar siswa untuk leaderboard antar soal.

alter table ulangan
  add column if not exists game_aktif boolean not null default false;

alter table pengerjaan
  add column if not exists poin integer not null default 0;

create table if not exists poin_sementara (
  id bigint generated always as identity primary key,
  userid bigint not null,
  ulanganid integer not null,
  poin integer not null default 0,
  diperbarui timestamptz not null default now()
);

create unique index if not exists poin_sementara_unik
  on poin_sementara (userid, ulanganid);

-- RLS terbuka seperti pola aplikasi ini (klien publishable key).
alter table poin_sementara enable row level security;
drop policy if exists "poin_baca" on poin_sementara;
drop policy if exists "poin_tulis" on poin_sementara;
create policy "poin_baca" on poin_sementara for select using (true);
create policy "poin_tulis" on poin_sementara for insert with check (true);
create policy "poin_ubah" on poin_sementara for update using (true);

-- tes: select * from daftar_ulangan_aktif();
