-- ============================================================
-- Rengginang Merak — Schema toko mitra & harga kesepakatan
-- File ini HANYA membuat tabel BARU. Tidak mengubah tabel lama.
-- BELUM dijalankan. Jalankan setelah mendapat persetujuan.
-- ============================================================
--
-- CATATAN:
-- - File ini TIDAK membuat, mengubah, atau menghapus tabel/data lama.
-- - Sebelum menjalankan, pilih database yang sesuai di phpMyAdmin,
--   atau sesuaikan baris USE di bawah dengan nama database Anda.
-- - Tabel `toko` dan `produk_toko` belum ada di database.sql.
-- ============================================================

-- Opsional: aktifkan dan sesuaikan dengan nama database Anda.
-- USE namadatabase_anda;

-- ---------- Tabel toko (master mitra penjualan) ----------
CREATE TABLE IF NOT EXISTS toko (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nama           VARCHAR(100) NOT NULL,
  kontak_person  VARCHAR(100) NULL,
  no_wa          VARCHAR(20)  NULL,
  alamat         TEXT         NULL,
  catatan        TEXT         NULL,
  jenis_kerja_sama ENUM('titip_jual','jual_putus','keduanya') NOT NULL DEFAULT 'titip_jual',
  aktif          TINYINT(1)   NOT NULL DEFAULT 1,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_toko_aktif (aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- Tabel harga kesepakatan produk per toko ----------
-- Harga ini TIDAK menimpa produk.harga (harga default katalog).
CREATE TABLE IF NOT EXISTS produk_toko (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  toko_id         INT NOT NULL,
  produk_id       INT NOT NULL,
  harga_sepakatan DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_produk_toko (toko_id, produk_id),
  CONSTRAINT fk_produk_toko_toko
    FOREIGN KEY (toko_id) REFERENCES toko (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_produk_toko_produk
    FOREIGN KEY (produk_id) REFERENCES produk (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- Penjelasan:
-- - produk_toko.harga_sepakatan = harga yang berlaku untuk toko
--   tersebut pada transaksi BARU.
-- - Riwayat harga pada transaksi restok disimpan di tabel
--   distribusi_produk (Part 8) sebagai snapshot, sehingga perubahan
--   harga baru tidak mengubah transaksi lama.
-- ============================================================
