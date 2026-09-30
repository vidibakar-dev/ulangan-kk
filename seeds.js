// ============================================================
// seeds.js - masukkan akun contoh ke tabel "users" di Supabase.
// Jalankan:  npm run seed
//
// Penting: anon key TIDAK boleh menulis (RLS). Script ini otomatis
// memakai SUPABASE_SERVICE_KEY kalau ada di .env; kalau tidak ada,
// ia pakai anon key dan tulis akan ditolak.
//
// Aman diulang: hanya menambah user yang belum ada (dicocokkan
// lewat nama + peran), tidak membuat duplikat.
// ============================================================

import { createClient } from "@supabase/supabase-js";

// --- daftar akun yang mau dipastikan ada ---
const AKUN_SEED = [
  { nama: "Bu Suci Miasih", password: "guru123",  kelas: "-",        peran: "guru"  },
  { nama: "Steve",          password: "siswa123", kelas: "XI RPL 2", peran: "siswa" }
];

const url = process.env.SUPABASE_URL;
const pakaiService = Boolean(process.env.SUPABASE_SERVICE_KEY);
const key = process.env.SUPABASE_SERVICE_KEY || process.env.SUPABASE_KEY;

if (!url || !key) {
  console.error("Gagal: SUPABASE_URL / SUPABASE_KEY belum ada di .env.");
  process.exit(1);
}

const db = createClient(url, key, { auth: { persistSession: false } });

console.log(pakaiService
  ? "Mode: service_role key (boleh menulis)."
  : "Mode: anon key - tulis kemungkinan ditolak RLS. Isi SUPABASE_SERVICE_KEY di .env untuk menulis.");

let ditambah = 0, dilewati = 0, gagal = 0;

for (const akun of AKUN_SEED) {
  const { data: ada, error: errCek } = await db
    .from("users")
    .select("userid")
    .eq("nama", akun.nama)
    .eq("peran", akun.peran)
    .limit(1);

  if (errCek) {
    console.error(`Gagal cek "${akun.nama}": ${errCek.message}`);
    gagal++;
    continue;
  }

  if (ada && ada.length) {
    console.log(`Lewati  "${akun.nama}" (${akun.peran}) - sudah ada.`);
    dilewati++;
    continue;
  }

  const { error: errInsert } = await db.from("users").insert(akun);
  if (errInsert) {
    console.error(`Gagal tambah "${akun.nama}": ${errInsert.message}`);
    if (errInsert.code === "42501") {
      console.error("  -> RLS menolak tulis. Tambahkan SUPABASE_SERVICE_KEY ke .env, atau jalankan seed_users.sql di SQL Editor.");
    }
    gagal++;
  } else {
    console.log(`Tambah  "${akun.nama}" (${akun.peran}) - berhasil.`);
    ditambah++;
  }
}

console.log(`\nSelesai. Ditambah: ${ditambah}, dilewati: ${dilewati}, gagal: ${gagal}.`);
process.exit(gagal ? 1 : 0);