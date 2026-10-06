<?php
// copy file ini jadi config.php.
// key di sini khusus server (php), jangan disebar.
// pakai service_role key (dashboard > settings > api)
// biar php bisa baca semua tabel. anon key ditolak rls.
// config.php tidak ikut ke git.
return [
  'url' => 'https://daxzuykbvufbgjhiltxu.supabase.co',
  'key' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImRheHp1eWtidnVmYmdqaGlsdHh1Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3OTA1NTQyNjAsImV4cCI6MjEwNjEzMDI2MH0.mFkgXmCFgiBR-NTrUKGcKAMZEE5iHf88A7Ah_6wuQb8',
];
