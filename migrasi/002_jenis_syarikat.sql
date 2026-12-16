-- Migrasi 002: tambah jenis syarikat (tempat intern) pada permohonan.
-- Untuk database yang dicipta SEBELUM jenis syarikat wujud. Jalankan SEKALI sahaja, selepas 001:
--   phpMyAdmin > pilih database intern_tracker > tab SQL > tampal > Go
-- Data sedia ada tidak berubah; permohonan lama mendapat jenis_syarikat NULL ("Tiada maklumat").
-- Pemasangan baharu tidak perlukan fail ini: database.sql sudah mengandungi lajur ini.

ALTER TABLE applications
  ADD COLUMN jenis_syarikat VARCHAR(30) NULL AFTER syarikat;
