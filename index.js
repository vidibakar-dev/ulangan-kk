import { db } from "./db.js";
const { data, error } = await db.from("mapel").select("*");
if (error) {
  console.error("Gagal:", error.message);
} else {
  console.log("Berhasil! Data:", data);
}