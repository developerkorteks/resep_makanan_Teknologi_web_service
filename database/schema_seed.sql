CREATE DATABASE IF NOT EXISTS komunitas_resep
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE komunitas_resep;

-- 1. Tabel Users (F1, F2, F3)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'moderator', 'anggota') NOT NULL DEFAULT 'anggota',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Resep (F4 - Resource Utama)
CREATE TABLE IF NOT EXISTS resep (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  kategori VARCHAR(60) NOT NULL,
  asal_negara VARCHAR(80) NOT NULL DEFAULT 'Indonesia',
  bahan TEXT NOT NULL,
  langkah TEXT NOT NULL,
  status_moderasi ENUM('aktif', 'ditinjau', 'arsip') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_resep_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_resep_judul (judul),
  INDEX idx_resep_kategori (kategori)
) ENGINE=InnoDB;

-- 3. Tabel Ulasan (F4 & F2 - Resource Kedua berelasi ke resep & users)
CREATE TABLE IF NOT EXISTS ulasan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  resep_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  komentar TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ulasan_resep FOREIGN KEY (resep_id) REFERENCES resep(id) ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_ulasan_resep (resep_id),
  INDEX idx_ulasan_user (user_id)
) ENGINE=InnoDB;

-- 4. Tabel Log API (F5)
CREATE TABLE IF NOT EXISTS log_api (
  id INT AUTO_INCREMENT PRIMARY KEY,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  method VARCHAR(10) NOT NULL,
  path VARCHAR(255) NOT NULL,
  status INT NOT NULL,
  ip VARCHAR(45) NOT NULL,
  username VARCHAR(60) NULL,
  durasi_ms INT NOT NULL DEFAULT 0,
  keterangan VARCHAR(255) NULL,
  INDEX idx_log_status (status),
  INDEX idx_log_username (username),
  INDEX idx_log_waktu (waktu)
) ENGINE=InnoDB;

-- 5. Tabel Login Attempts (F3 - Rate Limiting)
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip_address VARCHAR(45) NOT NULL,
  username VARCHAR(60) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempts_lookup (ip_address, username, attempted_at)
) ENGINE=InnoDB;

-- 6. Tabel Cache API Pihak Ketiga (F6 - Fallback)
CREATE TABLE IF NOT EXISTS api_cache (
  cache_key VARCHAR(120) PRIMARY KEY,
  payload_json MEDIUMTEXT NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================================
-- Data Awal (Seed): Semua akun uji menggunakan password: Password123!
-- ============================================================================
INSERT INTO users (nama, username, email, password_hash, role) VALUES
('Nabil Ulil Albab (Admin)', 'admin_nabil', 'admin@komunitasresep.id', '$2y$12$W2tl1Mgk.15nxsf54tGFXudB4NRDkVbv9I0w7ZLJRD5dhB/rOuNdi', 'admin'),
('Sari Moderator', 'mod_sari', 'moderator@komunitasresep.id', '$2y$12$W2tl1Mgk.15nxsf54tGFXudB4NRDkVbv9I0w7ZLJRD5dhB/rOuNdi', 'moderator'),
('Budi Anggota', 'budi_masak', 'budi@komunitasresep.id', '$2y$12$W2tl1Mgk.15nxsf54tGFXudB4NRDkVbv9I0w7ZLJRD5dhB/rOuNdi', 'anggota'),
('Citra Anggota', 'citra_dapur', 'citra@komunitasresep.id', '$2y$12$W2tl1Mgk.15nxsf54tGFXudB4NRDkVbv9I0w7ZLJRD5dhB/rOuNdi', 'anggota');

INSERT INTO resep (user_id, judul, kategori, asal_negara, bahan, langkah, status_moderasi) VALUES
(3, 'Rendang Daging Padang', 'Makanan Utama', 'Indonesia', '500g daging sapi, 500ml santan kental, serai, daun jeruk, lengkuas, bumbu halus cabai-bawang', '1. Tumis bumbu halus dan rempah.\n2. Masukkan daging dan santan.\n3. Masak api kecil hingga mengering dan berminyak.', 'aktif'),
(4, 'Nasi Goreng Kampung', 'Makanan Utama', 'Indonesia', '2 piring nasi putih, 2 butir telur, terasi, bawang merah, bawang putih, cabai rawit, kecap manis', '1. Tumis bumbu halus dan terasi.\n2. Orak-arik telur.\n3. Masukkan nasi dan kecap, aduk rata hingga harum.', 'aktif'),
(3, 'Beef Wellington Klasik', 'Makanan Utama', 'United Kingdom', '500g tenderloin sapi, puff pastry, jamur champignon, mustard, kuning telur', '1. Panggang singkat daging.\n2. Balut dengan tumisan jamur dan puff pastry.\n3. Panggang oven 200C selama 25 menit.', 'aktif');

INSERT INTO ulasan (resep_id, user_id, rating, komentar) VALUES
(1, 4, 5, 'Bumbunya meresap sempurna, sangat otentik!'),
(2, 3, 4, 'Praktis untuk sarapan pagi, terasinya bikin gurih.');

INSERT INTO api_cache (cache_key, payload_json) VALUES
('country_indonesia', '{"nama_umum":"Indonesia","nama_resmi":"Republic of Indonesia","ibu_kota":"Jakarta","wilayah":"Asia / South-Eastern Asia","populasi":273523621,"mata_uang":"IDR (Indonesian rupiah)","bendera_png":"https://flagcdn.com/w320/id.png","bendera_svg":"https://flagcdn.com/id.svg"}'),
('country_united_kingdom', '{"nama_umum":"United Kingdom","nama_resmi":"United Kingdom of Great Britain and Northern Ireland","ibu_kota":"London","wilayah":"Europe / Northern Europe","populasi":67215293,"mata_uang":"GBP (British pound)","bendera_png":"https://flagcdn.com/w320/gb.png","bendera_svg":"https://flagcdn.com/gb.svg"}');
