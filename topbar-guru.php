<?php
// navbar guru bersama — dipakai halaman turunan guru.
// variabel opsional: $gtop_sorot ('soal'|'jadwal'|'hasil')
$sorot = $gtop_sorot ?? '';
$sub = function ($kode) use ($sorot) { return $sorot === $kode ? ' aria-current="page"' : ''; };
?>
<header class="gtop">
  <div class="gtop__in">
    <a class="gtop__brand" href="guru.php">
      <span class="gtop__mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/>
          <path d="M22 10v6"/>
          <path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>
        </svg>
      </span>
      <span class="gtop__name">Ujianku</span>
    </a>
    <nav class="gtop__nav" aria-label="Navigasi guru">
      <a href="kelola_soal.php" class="gtop__hide-m"<?php echo $sub('soal'); ?>>Kelola Soal</a>
      <a href="jadwal_ulangan.php" class="gtop__hide-m"<?php echo $sub('jadwal'); ?>>Jadwal</a>
      <a href="hasil_ulangan.php" class="gtop__hide-m"<?php echo $sub('hasil'); ?>>Hasil</a>
      <a href="guru.php">Dasbor</a>
      <a href="logout.php" class="gtop__out">Log Out</a>
    </nav>
  </div>
</header>
