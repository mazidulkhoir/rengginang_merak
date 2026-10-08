-- ============================================================
-- Database: db_rengginang_merak
-- Cocok untuk XAMPP (Apache + MySQL / MariaDB) + phpMyAdmin
-- Cara import: phpMyAdmin > Import > pilih file ini > Go
-- Foto produk disimpan sebagai FILE di folder assets/,
-- kolom foto_url hanya menyimpan path (mis. assets/xxx.jpg)
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_rengginang_merak
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE db_rengginang_merak;

-- ---------- Tabel kategori (1NF: kategori dipisah, tidak multi-value) ----------
CREATE TABLE IF NOT EXISTS kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------- Tabel produk ----------
CREATE TABLE IF NOT EXISTS produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  berat_gram INT NOT NULL DEFAULT 250,
  harga DECIMAL(10,2) NOT NULL DEFAULT 0,
  deskripsi TEXT NULL,
  foto_url VARCHAR(255) NOT NULL DEFAULT 'assets/new-logo.png',
  stok INT NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_produk_kategori (kategori_id),
  INDEX idx_produk_aktif (aktif)
) ENGINE=InnoDB;

-- ---------- Tabel pelanggan ----------
CREATE TABLE IF NOT EXISTS pelanggan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  no_wa VARCHAR(20) NOT NULL,
  alamat TEXT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Tabel pesanan ----------
CREATE TABLE IF NOT EXISTS pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pelanggan_id INT NOT NULL,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tanggal_kebutuhan DATE NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  dp DECIMAL(10,2) NOT NULL DEFAULT 0,
  pembayaran DECIMAL(10,2) NOT NULL DEFAULT 0,
  kembalian DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('baru','diproses','selesai','batal','booking','pos') NOT NULL DEFAULT 'baru',
  catatan TEXT NULL,
  bukti_pembayaran VARCHAR(255) NULL,
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (pelanggan_id)
    REFERENCES pelanggan (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_pesanan_status (status),
  INDEX idx_pesanan_tanggal (tanggal)
) ENGINE=InnoDB;

-- ---------- Tabel detail_pesanan (2NF/3NF: harga_satuan di-copy saat checkout) ----------
CREATE TABLE IF NOT EXISTS detail_pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  produk_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  harga_satuan DECIMAL(10,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_detail_pesanan FOREIGN KEY (pesanan_id)
    REFERENCES pesanan (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_produk FOREIGN KEY (produk_id)
    REFERENCES produk (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_detail_pesanan (pesanan_id),
  INDEX idx_detail_produk (produk_id)
) ENGINE=InnoDB;

-- ---------- Tabel stok_log (jejak perubahan stok produk & bahan baku) ----------
CREATE TABLE IF NOT EXISTS stok_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produk_id INT NULL,
  bahan_baku_id INT NULL,
  perubahan INT NOT NULL,
  keterangan VARCHAR(255) NULL,
  referensi_tabel VARCHAR(50) NULL,
  referensi_id INT NULL,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_stok_log_produk FOREIGN KEY (produk_id)
    REFERENCES produk (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_stok_log_bahan_baku FOREIGN KEY (bahan_baku_id)
    REFERENCES bahan_baku (id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_stok_log_produk (produk_id),
  INDEX idx_stok_log_bahan_baku (bahan_baku_id)
) ENGINE=InnoDB;

-- ---------- Tabel bahan baku ----------
CREATE TABLE IF NOT EXISTS bahan_baku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE,
  satuan VARCHAR(50) NOT NULL,
  stok DECIMAL(12,2) NOT NULL DEFAULT 0,
  deskripsi TEXT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bahan_baku_aktif (aktif)
) ENGINE=InnoDB;

-- ---------- Tabel detail bahan baku produk (relasi) ----------
CREATE TABLE IF NOT EXISTS detail_bahan_baku_produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produk_id INT NOT NULL,
  bahan_baku_id INT NOT NULL,
  qty_dibutuhkan DECIMAL(12,2) NOT NULL,
  satuan VARCHAR(50) NULL,
  CONSTRAINT fk_dbhp_produk FOREIGN KEY (produk_id)
    REFERENCES produk (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_dbhp_bahan_baku FOREIGN KEY (bahan_baku_id)
    REFERENCES bahan_baku (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_dbhp_produk (produk_id),
  INDEX idx_dbhp_bahan_baku (bahan_baku_id)
) ENGINE=InnoDB;

-- ---------- Data awal ----------
INSERT INTO kategori (nama) VALUES ('mentah'), ('matang')
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

-- id kategori: 1 = mentah, 2 = matang (sesuai urutan insert di atas)

INSERT INTO bahan_baku (nama, satuan, stok, deskripsi, aktif) VALUES
('Beras ketan', 'kg', 0, 'Beras ketang untuk pembuatan rengginang.', 1),
('Bumbu rempah', 'kg', 0, 'Bumbu rempah khas untuk cita rasa rengginang.', 1),
('Garam', 'kg', 0, 'Garam untuk pemberi rasa.', 1),
('Plastik', 'kg', 0, 'Plastik untuk kemasan rengginang.', 1),
('Stiker', 'lembar', 0, 'Stiker untuk label produk.', 1),
('Minyak', 'liter', 0, 'Minyak untuk proses penggorengan.', 1)
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

-- Hapus semua data produk lama sebelum insert ulang
DELETE FROM produk;

INSERT INTO produk (kategori_id, nama, berat_gram, harga, deskripsi, foto_url, stok, aktif) VALUES
(1, 'Rengginang Mentah', 250, 14000, 'Rengginang mentah, renyah dan gurih. Cocok untuk diolah sendiri.', 'assets/foto/mentah.jpeg', 50, 1),
(1, 'Rengginang Mentah', 500, 25000, 'Rengginang mentah 500gr, kemasan lebih besar.', 'assets/foto/mentah.jpeg', 40, 1),
(1, 'Rengginang Mentah', 1000, 45000, 'Rengginang mentah 1000gr, untuk stok besar.', 'assets/foto/mentah.jpeg', 30, 1),
(2, 'Rengginang Matang', 150, 8000, 'Rengginang matang, 150 gram / 10 biji. Langsung sajian.', 'assets/foto/matang.jpeg', 25, 1);

-- ---------- View katalog (JOIN produk + kategori) ----------
CREATE OR REPLACE VIEW v_katalog AS
SELECT
  p.id, p.nama, p.berat_gram, p.harga, p.deskripsi, p.foto_url, p.stok, p.aktif,
  k.nama AS kategori
FROM produk p
JOIN kategori k ON k.id = p.kategori_id
WHERE p.aktif = 1
ORDER BY k.nama, p.nama;

-- ---------- View pesanan lengkap (buat laporan + admin) ----------
CREATE OR REPLACE VIEW v_pesanan_lengkap AS
SELECT
  ps.id AS pesanan_id, ps.tanggal, ps.total, ps.status, ps.catatan,
  pl.nama AS pelanggan, pl.no_wa, pl.alamat
FROM pesanan ps
JOIN pelanggan pl ON pl.id = ps.pelanggan_id
ORDER BY ps.tanggal DESC;

-- ---------- Contoh query andalan (buat laporan Basis Data) ----------
-- Katalog: SELECT * FROM v_katalog WHERE kategori = 'matang';
-- Stok menipis: SELECT * FROM v_katalog WHERE stok <= 10;
-- Omzet selesai: SELECT SUM(total) AS omzet FROM pesanan WHERE status = 'selesai';
-- Detail 1 pesanan:
--   SELECT d.*, p.nama FROM detail_pesanan d JOIN produk p ON p.id = d.produk_id WHERE d.pesanan_id = 1;

-- ---------- View inventory (Tahap 7) ----------
CREATE OR REPLACE VIEW v_inventory_produk AS
SELECT p.id, p.nama, p.stok, k.nama AS kategori,
  CASE WHEN p.stok = 0 THEN 'habis' WHEN p.stok <= 5 THEN 'menipis' ELSE 'tersedia' END AS status_stok
FROM produk p
JOIN kategori k ON k.id = p.kategori_id
WHERE p.aktif = 1
ORDER BY p.stok ASC, p.nama;

CREATE OR REPLACE VIEW v_inventory_bahan_baku AS
SELECT id, nama, satuan, stok, deskripsi, aktif, tanggal_dibuat,
  CASE WHEN stok = 0 THEN 'habis' WHEN stok <= 5 THEN 'menipis' ELSE 'tersedia' END AS status_stok
FROM bahan_baku
WHERE aktif = 1
ORDER BY stok ASC, nama;
