DO $$
DECLARE r record;
BEGIN
  FOR r IN SELECT quote_ident(tablename) AS t
           FROM pg_tables
           WHERE schemaname = 'public'
  LOOP
    EXECUTE format('DROP TABLE IF EXISTS public.%s CASCADE', r.t);
  END LOOP;
END $$;
DO $$
DECLARE r record;
BEGIN
  FOR r IN SELECT quote_ident(t.typname) AS n
           FROM pg_type t
           JOIN pg_namespace n ON n.oid = t.typnamespace
           WHERE n.nspname = 'public' AND t.typtype = 'e'
  LOOP
    EXECUTE format('DROP TYPE IF EXISTS public.%s CASCADE', r.n);
  END LOOP;
END $$;
DROP FUNCTION IF EXISTS public.login_user(text, text, text, text);
DROP FUNCTION IF EXISTS public.buat_siswa(text, text, text);
DROP FUNCTION IF EXISTS public.buat_guru(text, text);
DROP FUNCTION IF EXISTS public.buat_admin(text, text);
DROP FUNCTION IF EXISTS public.ubah_password(integer, text);
DROP FUNCTION IF EXISTS public.cek_password(integer, text);
DROP FUNCTION IF EXISTS public.daftar_ulangan_aktif();
CREATE TYPE peran_user         AS ENUM ('guru', 'siswa', 'admin');
CREATE TYPE tipe_soal_enum     AS ENUM ('pilihan ganda', 'kompleks', 'isian', 'bs', 'essay', 'matching', 'urutkan');
CREATE TYPE status_pengerjaan  AS ENUM ('berlangsung', 'selesai');
CREATE TABLE users (
  userid        integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nama          varchar(60)  NOT NULL,
  kelas         varchar(40),
  peran         peran_user   NOT NULL,
  password      text         NOT NULL DEFAULT '',
  password_hash text,
  dibuat        timestamptz  NOT NULL DEFAULT now()
);
CREATE INDEX idx_users_peran_kelas ON users (peran, kelas);
CREATE TABLE mapel (
  mapelid    integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nama_mapel varchar(80) NOT NULL UNIQUE
);
CREATE TABLE ulangan (
  ulanganid       bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  mapelid         bigint      NOT NULL REFERENCES mapel(mapelid) ON DELETE RESTRICT,
  nama_ujian      varchar(120) NOT NULL,
  deskripsi       text,
  tanggal_dimulai timestamptz,
  tanggal_selesai timestamptz,
  durasi          integer     NOT NULL DEFAULT 60,
  status          varchar(20) NOT NULL DEFAULT 'aktif',
  kkm             integer     NOT NULL DEFAULT 75,
  kode_ruang      varchar(8),
  acak_soal       boolean     NOT NULL DEFAULT false,
  acak_opsi       boolean     NOT NULL DEFAULT false,
  maks_pelanggaran integer    NOT NULL DEFAULT 5,
  buka_pembahasan boolean     NOT NULL DEFAULT false,
  game_aktif      boolean     NOT NULL DEFAULT false,
  dibuat          timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX idx_ulangan_kode_ruang
  ON ulangan (kode_ruang) WHERE kode_ruang IS NOT NULL;
CREATE INDEX idx_ulangan_mapel ON ulangan (mapelid);
CREATE TABLE soal (
  soalid     bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  ulanganid  bigint        NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  nomor_soal integer       NOT NULL,
  pertanyaan text          NOT NULL,
  tipe_soal  tipe_soal_enum NOT NULL DEFAULT 'pilihan ganda',
  gambar     text,
  bobot      integer       NOT NULL DEFAULT 1
);
CREATE INDEX idx_soal_ulangan ON soal (ulanganid, nomor_soal);
CREATE TABLE jawaban (
  jawabanid   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  soalid      bigint      NOT NULL REFERENCES soal(soalid) ON DELETE CASCADE,
  pilihan     varchar(10) NOT NULL,
  isi_jawaban text,
  benar       boolean     NOT NULL DEFAULT false
);
CREATE INDEX idx_jawaban_soal ON jawaban (soalid);
CREATE TABLE pengerjaan (
  pengerjaanid  bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  userid        bigint              NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  ulanganid     bigint              NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  nilai         numeric(5,2)        NOT NULL DEFAULT 0,
  poin          integer             NOT NULL DEFAULT 0,
  status        status_pengerjaan   NOT NULL DEFAULT 'berlangsung',
  waktu_mulai   timestamptz,
  waktu_selesai timestamptz
);
CREATE INDEX idx_pengerjaan_siswa ON pengerjaan (ulanganid, userid);
CREATE INDEX idx_pengerjaan_user  ON pengerjaan (userid);
CREATE TABLE jawaban_peserta (
  id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  ulanganid      bigint        NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  userid         bigint        NOT NULL REFERENCES users(userid)     ON DELETE CASCADE,
  soalid         bigint        NOT NULL REFERENCES soal(soalid)      ON DELETE CASCADE,
  pilihan        text          NOT NULL DEFAULT '',
  isi_teks       text,
  detik          integer       NOT NULL DEFAULT 0,
  nilai_koreksi  numeric(5,2),
  komentar_guru  text,
  diperbarui     timestamptz   NOT NULL DEFAULT now(),
  UNIQUE (ulanganid, userid, soalid)
);
CREATE INDEX idx_jawaban_peserta_ujian ON jawaban_peserta (ulanganid, userid);
CREATE TABLE pelanggaran (
  id                bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  userid            bigint      NOT NULL REFERENCES users(userid)     ON DELETE CASCADE,
  ulanganid         bigint      NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  nama_siswa        varchar(60) NOT NULL,
  kelas             varchar(40) NOT NULL,
  jenis_pelanggaran varchar(40) NOT NULL,
  created_at        timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX idx_pelanggaran_siswa ON pelanggaran (userid, ulanganid);
CREATE TABLE ruang_sesi (
  sesiid       bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  ulanganid    bigint      NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  kode         varchar(8)  NOT NULL,
  status       varchar(20) NOT NULL DEFAULT 'terbuka',
  dibuka_pada  timestamptz NOT NULL DEFAULT now(),
  dimulai_pada timestamptz,
  diakhiri_pada timestamptz
);
CREATE UNIQUE INDEX idx_ruang_sesi_kode_hidup
  ON ruang_sesi (kode) WHERE status IN ('terbuka', 'berjalan');
CREATE INDEX idx_ruang_sesi_ulangan ON ruang_sesi (ulanganid);
CREATE TABLE ruang_peserta (
  pesertaid bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  sesiid    bigint      NOT NULL REFERENCES ruang_sesi(sesiid) ON DELETE CASCADE,
  userid    bigint      NOT NULL REFERENCES users(userid)      ON DELETE CASCADE,
  joined_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (sesiid, userid)
);
CREATE TABLE poin_sementara (
  id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  userid     bigint      NOT NULL REFERENCES users(userid)     ON DELETE CASCADE,
  ulanganid  bigint      NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  poin       integer     NOT NULL DEFAULT 0,
  diperbarui timestamptz NOT NULL DEFAULT now(),
  UNIQUE (userid, ulanganid)
);
CREATE TABLE koin_siswa (
  userid bigint  PRIMARY KEY REFERENCES users(userid) ON DELETE CASCADE,
  saldo  integer NOT NULL DEFAULT 0
);
CREATE TABLE item_siswa (
  userid bigint NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  item   text   NOT NULL,
  PRIMARY KEY (userid, item)
);
CREATE TABLE koin_log (
  userid     bigint  NOT NULL REFERENCES users(userid)     ON DELETE CASCADE,
  ulanganid  bigint  NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  jumlah     integer NOT NULL DEFAULT 0,
  PRIMARY KEY (userid, ulanganid)
);
CREATE TABLE avatar_siswa (
  userid bigint PRIMARY KEY REFERENCES users(userid) ON DELETE CASCADE,
  warna  text   NOT NULL DEFAULT 'kuning',
  topi   text   NOT NULL DEFAULT 'pesta'
);
CREATE TABLE pengumuman (
  pengumumanid bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  guruid       integer      NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  judul        varchar(120) NOT NULL,
  isi          text         NOT NULL,
  kelas_target varchar(40),
  dibuat       timestamptz  NOT NULL DEFAULT now()
);
CREATE INDEX idx_pengumuman_dibuat ON pengumuman (dibuat DESC);
CREATE EXTENSION IF NOT EXISTS pgcrypto;
SET search_path = public, extensions;
CREATE OR REPLACE FUNCTION login_user(
  p_peran    text,
  p_nama     text,
  p_kelas    text default null,
  p_password text default null
)
RETURNS TABLE (userid integer, nama varchar, kelas varchar, peran peran_user)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions
AS $$
  SELECT u.userid, u.nama, u.kelas, u.peran
  FROM users u
  WHERE u.peran::text = p_peran
    AND lower(u.nama) = lower(trim(p_nama))
    AND u.password_hash = crypt(p_password, u.password_hash)
    AND (
      p_peran <> 'siswa'
      OR lower(trim(coalesce(u.kelas, ''))) = lower(trim(coalesce(p_kelas, '')))
    )
  LIMIT 1;
$$;
CREATE OR REPLACE FUNCTION buat_siswa(
  p_nama     text,
  p_kelas    text,
  p_password text
)
RETURNS TABLE (userid integer, nama varchar, kelas varchar, peran peran_user)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions
AS $$
  INSERT INTO users (nama, kelas, password, password_hash, peran)
  VALUES (p_nama, p_kelas, '', crypt(p_password, gen_salt('bf', 10)), 'siswa')
  RETURNING userid, nama, kelas, peran;
$$;
CREATE OR REPLACE FUNCTION buat_guru(
  p_nama     text,
  p_password text
)
RETURNS TABLE (userid integer, nama varchar, kelas varchar, peran peran_user)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions
AS $$
  INSERT INTO users (nama, kelas, password, password_hash, peran)
  VALUES (trim(p_nama), NULL, '', crypt(p_password, gen_salt('bf', 10)), 'guru')
  RETURNING userid, nama, kelas, peran;
$$;
CREATE OR REPLACE FUNCTION buat_admin(
  p_nama     text,
  p_password text
)
RETURNS TABLE (userid integer, nama varchar, kelas varchar, peran peran_user)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions
AS $$
  INSERT INTO users (nama, kelas, password, password_hash, peran)
  VALUES (trim(p_nama), NULL, '', crypt(p_password, gen_salt('bf', 10)), 'admin')
  RETURNING userid, nama, kelas, peran;
$$;
CREATE OR REPLACE FUNCTION ubah_password(
  p_userid   integer,
  p_password text
)
RETURNS TABLE (hasil boolean)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions
AS $$
  UPDATE users
     SET password_hash = crypt(p_password, gen_salt('bf', 10)),
         password = ''
   WHERE userid = p_userid;
  SELECT true;
$$;
CREATE OR REPLACE FUNCTION cek_password(
  p_userid   integer,
  p_password text
)
RETURNS TABLE (hasil boolean)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions
AS $$
  SELECT coalesce((
    SELECT password_hash = crypt(p_password, password_hash)
    FROM users
    WHERE userid = p_userid AND password_hash IS NOT NULL
  ), false) AS hasil;
$$;
CREATE OR REPLACE FUNCTION daftar_ulangan_aktif()
RETURNS TABLE (ulanganid integer, nama_ujian varchar, nama_mapel varchar, durasi integer)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions
AS $$
  SELECT u.ulanganid::integer, u.nama_ujian, m.nama_mapel, u.durasi
  FROM ulangan u
  JOIN mapel m ON m.mapelid = u.mapelid
  WHERE u.status = 'aktif'
  ORDER BY u.tanggal_dimulai;
$$;
GRANT EXECUTE ON FUNCTION login_user(text, text, text, text)         TO anon, authenticated;
GRANT EXECUTE ON FUNCTION buat_siswa(text, text, text)               TO anon, authenticated;
GRANT EXECUTE ON FUNCTION ubah_password(integer, text)               TO anon, authenticated;
GRANT EXECUTE ON FUNCTION cek_password(integer, text)                TO anon, authenticated;
GRANT EXECUTE ON FUNCTION daftar_ulangan_aktif()                     TO anon, authenticated;
REVOKE ALL ON FUNCTION buat_guru(text, text)  FROM public;
REVOKE ALL ON FUNCTION buat_guru(text, text)  FROM anon, authenticated;
REVOKE ALL ON FUNCTION buat_admin(text, text) FROM public;
REVOKE ALL ON FUNCTION buat_admin(text, text) FROM anon, authenticated;
DO $$
DECLARE r record;
BEGIN
  FOR r IN SELECT tablename FROM pg_tables WHERE schemaname = 'public'
  LOOP
    EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', r.tablename);
    EXECUTE format('DROP POLICY IF EXISTS "akun_login_bebas_baca" ON public.%I', r.tablename);
    EXECUTE format('CREATE POLICY "akun_login_bebas_baca" ON public.%I FOR SELECT TO authenticated USING (true)', r.tablename);
  END LOOP;
END $$;
INSERT INTO mapel (nama_mapel) VALUES
  ('Matematika'),
  ('Bahasa Indonesia'),
  ('Bahasa Inggris'),
  ('Informatika');
INSERT INTO users (nama, kelas, password, password_hash, peran)
VALUES ('Bu Guru', NULL, '', '$2a$10$abcdef0123456789abcdeeEmZCiW7699o8uFGRz40kVFIVccRgEca', 'guru');
INSERT INTO users (nama, kelas, password, password_hash, peran)
VALUES ('Siswa Contoh', 'XI RPL 2', '', crypt('siswa123', gen_salt('bf', 10)), 'siswa');
INSERT INTO users (nama, kelas, password, password_hash, peran)
VALUES ('Admin Utama', NULL, '', crypt('admin123', gen_salt('bf', 10)), 'admin');
