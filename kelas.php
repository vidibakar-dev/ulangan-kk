<?php
if (!function_exists('daftar_kelas')) {
  function daftar_kelas(): array {
    $data = [
      'RPL'  => ['X' => 2, 'XI' => 3],
      'TKJ'  => ['X' => 6, 'XI' => 7],
      'TITL' => ['X' => 5, 'XI' => 4],
      'MP'   => ['X' => 2, 'XI' => 3],
      'BR'   => ['X' => 2, 'XI' => 2],
      'DKV'  => ['X' => 3, 'XI' => 3],
    ];
    $hasil = [];
    foreach ($data as $jurusan => $tingkat) {
      foreach ($tingkat as $tk => $jumlah) {
        for ($i = 1; $i <= $jumlah; $i++) {
          $hasil[$jurusan][] = $tk . ' ' . $jurusan . ' ' . $i;
        }
      }
    }
    $hasil['TKJ'][] = 'X TKJ AXIOO';
    $hasil['TKJ'][] = 'XI TKJ AXIOO';
    return $hasil;
  }
  function kelas_options(string $kosong = 'Pilih kelas', string $terpilih = ''): string {
    $out = '';
    if ($kosong !== '') {
      $out .= '<option value=""' . ($terpilih === '' ? ' selected' : '') . '>'
            . htmlspecialchars($kosong) . '</option>';
    }
    foreach (daftar_kelas() as $jurusan => $daftar) {
      $out .= '<optgroup label="' . htmlspecialchars($jurusan) . '">';
      foreach ($daftar as $k) {
        $out .= '<option value="' . htmlspecialchars($k, ENT_QUOTES) . '"'
              . ($terpilih === $k ? ' selected' : '') . '>'
              . htmlspecialchars($k, ENT_QUOTES) . '</option>';
      }
      $out .= '</optgroup>';
    }
    return $out;
  }
  function kelas_datalist(): string {
    $out = '';
    foreach (daftar_kelas() as $daftar) {
      foreach ($daftar as $k) {
        $out .= '<option value="' . htmlspecialchars($k, ENT_QUOTES) . '"></option>';
      }
    }
    return $out;
  }
}