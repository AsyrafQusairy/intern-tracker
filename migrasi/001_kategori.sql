-- Migrasi 001: tambah kategori internship pada permohonan.
-- Untuk database yang dicipta SEBELUM kategori wujud. Jalankan SEKALI sahaja:
--   phpMyAdmin > pilih database intern_tracker > tab SQL > tampal > Go
-- Data sedia ada tidak berubah; permohonan lama mendapat kategori NULL ("Tiada kategori").
-- Pemasangan baharu tidak perlukan fail ini: database.sql sudah mengandungi lajur ini.

ALTER TABLE applications
  ADD COLUMN kategori VARCHAR(40) NULL AFTER trek;
