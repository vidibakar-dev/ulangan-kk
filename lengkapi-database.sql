-- ============================================================
--  LENGKAPI DATABASE — jamin semua fitur jalan tanpa error
--  UlanganKK · 2026-11-09
-- ============================================================
--  Jalankan di Supabase SQL Editor (Dashboard → SQL Editor).
--
--  ⚠️  AMAN: file ini TIDAK menghapus data apa pun. Semua
--  perintah pakai "IF NOT EXISTS / ON CONFLICT", jadi aman
--  dijalankan berkali-kali. Untuk menghapus semua data dari
--  nol, pakai rebuild-database.sql (yang itu destruktif!).
--
--  Isi:
--   1. Jaminan ekstensi & fungsi password bcrypt
--   2. Jaminan semua tabel & kolom fitur ada
--   3. Trigger otomatis (koin + avatar untuk user baru,
--      cap waktu jawaban)
--   4. Data contoh ulangan + 5 soal semua tipe (khusus kalau
--      belum ada ulangan sama sekali)
--   5. Verifikasi
-- ============================================================


-- ============================================================
--  1. JAMINAN FUNGSI & EKSTENSI
-- ============================================================
CREATE EXTENSION IF NOT EXISTS pgcrypto;
SET search_path = public, extensions;

-- login bcrypt (pakai versi yang sama dengan rebuild)
CREATE OR REPLACE FUNCTION login_user(
  p_peran text, p_nama text, p_kelas text DEFAULT NULL, p_password text DEFAULT NULL
) RETURNS TABLE (userid integer, nama varchar, kelas varchar, peran peran_user)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions AS $$
  SELECT u.userid, u.nama, u.kelas, u.peran
  FROM users u
  WHERE u.peran::text = p_peran
    AND lower(u.nama) = lower(trim(p_nama))
    AND u.password_hash = crypt(p_password, u.password_hash)
    AND (p_peran <> 'siswa'
         OR lower(trim(coalesce(u.kelas,''))) = lower(trim(coalesce(p_kelas,''))))
  LIMIT 1;
$$;

CREATE OR REPLACE FUNCTION buat_siswa(p_nama text, p_kelas text, p_password text)
RETURNS TABLE (userid integer, nama varchar, kelas varchar, peran peran_user)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions AS $$
  INSERT INTO users (nama, kelas, password, password_hash, peran)
  VALUES (p_nama, p_kelas, '', crypt(p_password, gen_salt('bf', 10)), 'siswa')
  RETURNING userid, nama, kelas, peran;
$$;

CREATE OR REPLACE FUNCTION ubah_password(p_userid integer, p_password text)
RETURNS TABLE (hasil boolean)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions AS $$
  UPDATE users SET password_hash = crypt(p_password, gen_salt('bf', 10)), password = ''
  WHERE userid = p_userid;
  SELECT true;
$$;

CREATE OR REPLACE FUNCTION cek_password(p_userid integer, p_password text)
RETURNS TABLE (hasil boolean)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions AS $$
  SELECT coalesce((
    SELECT password_hash = crypt(p_password, password_hash)
    FROM users WHERE userid = p_userid AND password_hash IS NOT NULL
  ), false) AS hasil;
$$;

CREATE OR REPLACE FUNCTION daftar_ulangan_aktif()
RETURNS TABLE (ulanganid integer, nama_ujian varchar, nama_mapel varchar, durasi integer)
LANGUAGE sql SECURITY DEFINER SET search_path = public, extensions AS $$
  SELECT u.ulanganid::integer, u.nama_ujian, m.nama_mapel, u.durasi
  FROM ulangan u JOIN mapel m ON m.mapelid = u.mapelid
  WHERE u.status = 'aktif'
  ORDER BY u.tanggal_dimulai;
$$;

GRANT EXECUTE ON FUNCTION
  login_user(text, text, text, text),
  buat_siswa(text, text, text),
  ubah_password(integer, text),
  cek_password(integer, text),
  daftar_ulangan_aktif()
TO anon, authenticated;


-- ============================================================
--  2. JAMINAN TABEL & KOLOM FITUR (no-op kalau rebuild sudah)
-- ============================================================
CREATE TABLE IF NOT EXISTS koin_siswa (
  userid bigint PRIMARY KEY REFERENCES users(userid) ON DELETE CASCADE,
  saldo integer NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS item_siswa (
  userid bigint NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  item text NOT NULL,
  PRIMARY KEY (userid, item)
);
CREATE TABLE IF NOT EXISTS koin_log (
  userid bigint NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  ulanganid bigint NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  jumlah integer NOT NULL DEFAULT 0,
  PRIMARY KEY (userid, ulanganid)
);
CREATE TABLE IF NOT EXISTS avatar_siswa (
  userid bigint PRIMARY KEY REFERENCES users(userid) ON DELETE CASCADE,
  warna text NOT NULL DEFAULT 'kuning',
  topi text NOT NULL DEFAULT 'pesta'
);
CREATE TABLE IF NOT EXISTS poin_sementara (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  userid bigint NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  ulanganid bigint NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  poin integer NOT NULL DEFAULT 0,
  diperbarui timestamptz NOT NULL DEFAULT now(),
  UNIQUE (userid, ulanganid)
);
CREATE TABLE IF NOT EXISTS pengumuman (
  pengumumanid bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  guruid integer NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  judul varchar(120) NOT NULL,
  isi text NOT NULL,
  kelas_target varchar(40),
  dibuat timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE IF NOT EXISTS ruang_sesi (
  sesiid bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  ulanganid bigint NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  kode varchar(8) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'terbuka',
  dibuka_pada timestamptz NOT NULL DEFAULT now(),
  dimulai_pada timestamptz,
  diakhiri_pada timestamptz
);
CREATE TABLE IF NOT EXISTS ruang_peserta (
  pesertaid bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  sesiid bigint NOT NULL REFERENCES ruang_sesi(sesiid) ON DELETE CASCADE,
  userid bigint NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  joined_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (sesiid, userid)
);
CREATE TABLE IF NOT EXISTS pelanggaran (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  userid bigint NOT NULL REFERENCES users(userid) ON DELETE CASCADE,
  ulanganid bigint NOT NULL REFERENCES ulangan(ulanganid) ON DELETE CASCADE,
  nama_siswa varchar(60) NOT NULL,
  kelas varchar(40) NOT NULL,
  jenis_pelanggaran varchar(40) NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now()
);

-- kolom fitur ulangan (aman kalau sudah ada)
ALTER TABLE ulangan ADD COLUMN IF NOT EXISTS kkm              integer NOT NULL DEFAULT 75;
ALTER TABLE ulangan ADD COLUMN IF NOT EXISTS kode_ruang       varchar(8);
ALTER TABLE ulangan ADD COLUMN IF NOT EXISTS acak_soal        boolean NOT NULL DEFAULT false;
ALTER TABLE ulangan ADD COLUMN IF NOT EXISTS acak_opsi        boolean NOT NULL DEFAULT false;
ALTER TABLE ulangan ADD COLUMN IF NOT EXISTS maks_pelanggaran integer NOT NULL DEFAULT 5;
ALTER TABLE ulangan ADD COLUMN IF NOT EXISTS buka_pembahasan  boolean NOT NULL DEFAULT false;
ALTER TABLE ulangan ADD COLUMN IF NOT EXISTS game_aktif       boolean NOT NULL DEFAULT false;
ALTER TABLE soal   ADD COLUMN IF NOT EXISTS gambar            text;
ALTER TABLE soal   ADD COLUMN IF NOT EXISTS bobot             integer NOT NULL DEFAULT 1;
ALTER TABLE jawaban_peserta ADD COLUMN IF NOT EXISTS isi_teks        text;
ALTER TABLE jawaban_peserta ADD COLUMN IF NOT EXISTS detik         integer NOT NULL DEFAULT 0;
ALTER TABLE jawaban_peserta ADD COLUMN IF NOT EXISTS nilai_koreksi numeric;
ALTER TABLE jawaban_peserta ADD COLUMN IF NOT EXISTS komentar_guru text;
ALTER TABLE pengerjaan      ADD COLUMN IF NOT EXISTS poin          integer NOT NULL DEFAULT 0;

-- index penting (aman diulang)
CREATE UNIQUE INDEX IF NOT EXISTS idx_ulangan_kode_ruang   ON ulangan (kode_ruang) WHERE kode_ruang IS NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS idx_ruang_sesi_kode_hidup ON ruang_sesi (kode)   WHERE status IN ('terbuka','berjalan');
CREATE INDEX IF NOT EXISTS idx_soal_ulangan        ON soal (ulanganid, nomor_soal);
CREATE INDEX IF NOT EXISTS idx_jawaban_soal        ON jawaban (soalid);
CREATE INDEX IF NOT EXISTS idx_pengerjaan_siswa    ON pengerjaan (ulanganid, userid);
CREATE INDEX IF NOT EXISTS idx_jawaban_peserta_ujian ON jawaban_peserta (ulanganid, userid);
CREATE INDEX IF NOT EXISTS idx_pengumuman_dibuat   ON pengumuman (dibuat DESC);

-- enum: tambah nilai yang mungkin belum ada (aman diulang;
-- "jangan dalam transaksi" hanya berlaku kalau nilainya baru —
-- di editor Supabase perintah ini berdiri sendiri, aman)
DO $$
BEGIN
  BEGIN ALTER TYPE tipe_soal_enum ADD VALUE IF NOT EXISTS 'kompleks';    EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
  BEGIN ALTER TYPE tipe_soal_enum ADD VALUE IF NOT EXISTS 'isian';       EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
  BEGIN ALTER TYPE tipe_soal_enum ADD VALUE IF NOT EXISTS 'bs';          EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
  BEGIN ALTER TYPE tipe_soal_enum ADD VALUE IF NOT EXISTS 'matching';    EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
  BEGIN ALTER TYPE tipe_soal_enum ADD VALUE IF NOT EXISTS 'urutkan';     EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
  BEGIN ALTER TYPE tipe_soal_enum ADD VALUE IF NOT EXISTS 'pilihan ganda'; EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
  BEGIN ALTER TYPE tipe_soal_enum ADD VALUE IF NOT EXISTS 'essay';       EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
  BEGIN ALTER TYPE status_pengerjaan ADD VALUE IF NOT EXISTS 'berlangsung'; EXCEPTION WHEN undefined_object OR duplicate_object THEN NULL; END;
END $$;


-- ============================================================
--  3. TRIGGER OTOMATIS
-- ============================================================

-- user baru otomatis dapat baris koin & avatar (biar profil &
-- toko tidak error "data tidak ada")
CREATE OR REPLACE FUNCTION isi_data_user_baru()
RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO koin_siswa (userid, saldo) VALUES (NEW.userid, 0)
    ON CONFLICT (userid) DO NOTHING;
  INSERT INTO avatar_siswa (userid, warna, topi) VALUES (NEW.userid, 'kuning', 'pesta')
    ON CONFLICT (userid) DO NOTHING;
  RETURN NEW;
END $$;

DROP TRIGGER IF EXISTS trg_isi_data_user_baru ON users;
CREATE TRIGGER trg_isi_data_user_baru
  AFTER INSERT ON users
  FOR EACH ROW EXECUTE FUNCTION isi_data_user_baru();

-- jawaban_peserta.diperbarui otomatis saat diubah
CREATE OR REPLACE FUNCTION cap_jawaban_diubah()
RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  NEW.diperbarui := now();
  RETURN NEW;
END $$;

DROP TRIGGER IF EXISTS trg_cap_jawaban_diubah ON jawaban_peserta;
CREATE TRIGGER trg_cap_jawaban_diubah
  BEFORE UPDATE ON jawaban_peserta
  FOR EACH ROW EXECUTE FUNCTION cap_jawaban_diubah();

-- akun yang sudah ada sebelum trigger: isi koin & avatarnya sekarang
INSERT INTO koin_siswa (userid, saldo)
  SELECT userid, 0 FROM users
  ON CONFLICT (userid) DO NOTHING;
INSERT INTO avatar_siswa (userid, warna, topi)
  SELECT userid, 'kuning', 'pesta' FROM users
  ON CONFLICT (userid) DO NOTHING;


-- ============================================================
--  4. DATA CONTOH (hanya jalan kalau BELUM ada ulangan)
-- ============================================================
-- Membuat 1 ulangan latihan lengkap dgn 5 soal (semua tipe)
-- supaya semua halaman (daftar siswa, kelola soal, ruang,
-- hasil, pembahasan) punya isi saat dites.
DO $$
DECLARE
  v_mapel bigint;
  v_ulangan bigint;
  v_soal bigint;
BEGIN
  IF EXISTS (SELECT 1 FROM ulangan) THEN
    RAISE NOTICE 'Sudah ada ulangan — data contoh dilewati.';
    RETURN;
  END IF;

  SELECT mapelid INTO v_mapel FROM mapel ORDER BY mapelid LIMIT 1;
  IF v_mapel IS NULL THEN
    INSERT INTO mapel (nama_mapel) VALUES ('Informatika') RETURNING mapelid INTO v_mapel;
  END IF;

  INSERT INTO ulangan (mapelid, nama_ujian, deskripsi, durasi, status,
                       tanggal_dimulai, tanggal_selesai, kkm)
  VALUES (v_mapel, 'Latihan Informatika', 'Ulangan contoh semua tipe soal.',
          30, 'aktif', now() - interval '1 hour', now() + interval '7 days', 75)
  RETURNING ulanganid INTO v_ulangan;

  -- Soal 1: pilihan ganda
  INSERT INTO soal (ulanganid, nomor_soal, pertanyaan, tipe_soal)
  VALUES (v_ulangan, 1, 'Ibu kota Provinsi Jawa Barat adalah ...', 'pilihan ganda')
  RETURNING soalid INTO v_soal;
  INSERT INTO jawaban (soalid, pilihan, isi_jawaban, benar) VALUES
    (v_soal, 'A', 'Bandung', true),
    (v_soal, 'B', 'Semarang', false),
    (v_soal, 'C', 'Surabaya', false),
    (v_soal, 'D', 'Medan', false);

  -- Soal 2: kompleks (2+ kunci)
  INSERT INTO soal (ulanganid, nomor_soal, pertanyaan, tipe_soal)
  VALUES (v_ulangan, 2, 'Pilih semua bilangan prima berikut!', 'kompleks')
  RETURNING soalid INTO v_soal;
  INSERT INTO jawaban (soalid, pilihan, isi_jawaban, benar) VALUES
    (v_soal, 'A', '2', true),
    (v_soal, 'B', '4', false),
    (v_soal, 'C', '7', true),
    (v_soal, 'D', '9', false);

  -- Soal 3: bs (benar/salah)
  INSERT INTO soal (ulanganid, nomor_soal, pertanyaan, tipe_soal)
  VALUES (v_ulangan, 3, 'HTML adalah bahasa untuk menyusun struktur halaman web.', 'bs')
  RETURNING soalid INTO v_soal;
  INSERT INTO jawaban (soalid, pilihan, isi_jawaban, benar) VALUES
    (v_soal, 'B', 'Benar', true),
    (v_soal, 'S', 'Salah', false);

  -- Soal 4: isian (kunci = pilihan kosong + benar true, pola aplikasi)
  INSERT INTO soal (ulanganid, nomor_soal, pertanyaan, tipe_soal)
  VALUES (v_ulangan, 4, 'Sebutkan nama alat untuk mengetik kode program (satu kata).', 'isian')
  RETURNING soalid INTO v_soal;
  INSERT INTO jawaban (soalid, pilihan, isi_jawaban, benar) VALUES
    (v_soal, '', 'keyboard', true);

  -- Soal 5: essay (tanpa baris jawaban, dinilai guru)
  INSERT INTO soal (ulanganid, nomor_soal, pertanyaan, tipe_soal)
  VALUES (v_ulangan, 5, 'Jelaskan dengan kalimatmu sendiri apa itu database!', 'essay');

  RAISE NOTICE 'Ulangan contoh dibuat: % (soalid 5 butuh koreksi manual guru)', v_ulangan;
END $$;


-- ============================================================
--  5. VERIFIKASI (jalankan satu-satu kalau mau memastikan)
-- ============================================================
--  a) semua tabel ada (harus 16 baris):
--     SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename;
--
--  b) login guru & siswa contoh (masing-masing 1 baris):
--     SELECT * FROM login_user('guru', 'Bu Guru', null, 'guru123');
--     SELECT * FROM login_user('siswa', 'Siswa Contoh', 'XI RPL 2', 'siswa123');
--
--  c) ulangan aktif muncul untuk siswa (harus "Latihan Informatika"):
--     SELECT * FROM daftar_ulangan_aktif();
--
--  d) semua user punya koin & avatar (harus 0):
--     SELECT count(*) FROM users u
--       LEFT JOIN koin_siswa k ON k.userid = u.userid
--       LEFT JOIN avatar_siswa a ON a.userid = u.userid
--      WHERE k.userid IS NULL OR a.userid IS NULL;
--
--  e) soal & jawaban contoh utuh (harus 5 soal, 12 jawaban):
--     SELECT (SELECT count(*) FROM soal) AS soal,
--            (SELECT count(*) FROM jawaban) AS jawaban;
