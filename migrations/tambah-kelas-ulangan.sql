alter table public.ulangan
  add column if not exists kelas varchar(40);
comment on column public.ulangan.kelas is
  'Kelas sasaran ulangan, contoh: "11 RPL". Kosong = semua kelas.';
notify pgrst, 'reload schema';