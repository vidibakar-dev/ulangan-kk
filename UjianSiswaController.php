<?php

require_once __DIR__ . '/koneksi.php';

class UjianSiswaController
{
    // Data daftar ujian
    public function index()
    {
        $baris = sb_ambil('ulangan', 'select=ulanganid,nama_ujian,tanggal_dimulai,tanggal_selesai,durasi,status,mapel(nama_mapel)&order=tanggal_dimulai');
        if (!$baris) return [];

        $ujian = [];
        foreach ($baris as $r) {
            $soal = sb_ambil('soal', 'ulanganid=eq.' . (int) $r['ulanganid'] . '&select=soalid');
            $ujian[] = [
                'id' => $r['ulanganid'],
                'nama' => $r['nama_ujian'],
                'mapel' => $r['mapel']['nama_mapel'] ?? '',
                'tanggal' => substr($r['tanggal_dimulai'] ?? '', 0, 10),
                'jam' => substr($r['tanggal_dimulai'] ?? '', 11, 5) . ' - ' . substr($r['tanggal_selesai'] ?? '', 11, 5),
                'jumlah_soal' => $soal ? count($soal) : 0,
                'durasi' => $r['durasi'],
                'status' => $r['status'],
            ];
        }

        return $ujian;
    }


    // Data soal ujian
    public function kerjakan($id)
    {
        $baris = sb_ambil('soal', 'ulanganid=eq.' . (int) $id . '&select=soalid,pertanyaan&order=nomor_soal');
        if (!$baris) return [];

        $soal = [];
        foreach ($baris as $r) {
            $jw = sb_ambil('jawaban', 'soalid=eq.' . (int) $r['soalid'] . '&select=pilihan,isi_jawaban&order=pilihan');
            $pilihan = [];
            if ($jw) {
                foreach ($jw as $j) {
                    $pilihan[$j['pilihan']] = $j['isi_jawaban'];
                }
            }
            $soal[] = [
                'id' => $r['soalid'],
                'pertanyaan' => $r['pertanyaan'],
                'pilihan' => $pilihan,
            ];
        }

        return $soal;
    }
}