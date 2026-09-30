-- ============================================================
-- Akun login Ujianku (tabel "users")
-- Jalankan di Supabase Dashboard > SQL Editor > Run.
-- Password disimpan apa adanya (tanpa hash), sesuai permintaan.
-- ============================================================

INSERT INTO users (nama, password, kelas, peran)
VALUES
  ('Bu Suci Miasih', 'guru123',  '-',         'guru'),
  ('Steve',          'siswa123', 'XI RPL 2',  'siswa');

-- Cek hasilnya:
SELECT userid, nama, kelas, peran FROM users ORDER BY userid;