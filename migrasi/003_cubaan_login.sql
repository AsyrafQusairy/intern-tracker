-- Migrasi 003: jadual untuk had cubaan log masuk.
-- Untuk database yang dicipta SEBELUM had cubaan wujud. Jalankan SEKALI sahaja, selepas 002:
--   phpMyAdmin > pilih database intern_tracker > tab SQL > tampal > Go
-- Tanpa jadual ini, halaman log masuk akan gagal. Data sedia ada tidak berubah.
-- Pemasangan baharu tidak perlukan fail ini: database.sql sudah mengandungi jadual ini.

CREATE TABLE cubaan_login (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  tarikh DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_tarikh (email, tarikh),
  INDEX idx_ip_tarikh (ip, tarikh)
);
