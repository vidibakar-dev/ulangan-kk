-- Status 'berlangsung' untuk pengerjaan (fitur autosave & resume per jawaban).
-- Saat siswa mulai membuka ujian, baris dibuat dengan status 'berlangsung';
-- berubah jadi 'selesai' saat dikirim. Tanpa ini, catatan resume server-side
-- tidak bisa dibuat (kode tetap jalan tanpa migrasi, resume lokal saja).
-- Jalankan di Supabase SQL editor. Aman diulang (if not exists).
alter type status_pengerjaan add value if not exists 'berlangsung';
