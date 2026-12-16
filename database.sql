CREATE DATABASE intern_tracker CHARACTER SET utf8mb4;
USE intern_tracker;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  syarikat VARCHAR(150) NOT NULL,
  -- Nilai yang dibenarkan disenaraikan dalam JENIS_SYARIKAT (db.php). NULL = tiada maklumat.
  jenis_syarikat VARCHAR(30),
  trek VARCHAR(100),
  -- Nilai yang dibenarkan disenaraikan dalam KATEGORI (db.php). NULL = tiada kategori.
  kategori VARCHAR(40),
  link VARCHAR(500),
  tarikh_tutup DATE,
  tarikh_apply DATE,
  status ENUM('Belum apply','Dah apply','Interview','Offer','Reject')
    NOT NULL DEFAULT 'Belum apply',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  status_lama VARCHAR(20),
  status_baru VARCHAR(20) NOT NULL,
  tarikh DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

-- Cubaan log masuk yang GAGAL, untuk had cubaan (had_login.php).
-- Tiada FOREIGN KEY ke users: email yang tidak wujud juga direkodkan.
CREATE TABLE cubaan_login (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  tarikh DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_tarikh (email, tarikh),
  INDEX idx_ip_tarikh (ip, tarikh)
);
