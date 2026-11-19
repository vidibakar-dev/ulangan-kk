-- Nilai tipe soal baru untuk enum tipe_soal_enum.
-- Jalankan di Supabase SQL editor (satu per baris, jangan dalam transaksi).
alter type tipe_soal_enum add value if not exists 'kompleks';
alter type tipe_soal_enum add value if not exists 'isian';
alter type tipe_soal_enum add value if not exists 'bs';
alter type tipe_soal_enum add value if not exists 'matching';
alter type tipe_soal_enum add value if not exists 'urutkan';
