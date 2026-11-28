-- ============================================================
-- Rengginang Merak — Schema tabel admin (BUKAN perubahan database lama)
-- File ini HANYA membuat tabel `admin` untuk autentikasi panel admin.
-- BELUM dijalankan. Jalankan setelah mendapat persetujuan.
-- ============================================================
--
-- CATATAN:
-- - File ini TIDAK membuat, mengubah, atau menghapus tabel/data lama.
-- - Sebelum menjalankan, pilih database yang sesuai di phpMyAdmin,
--   atau sesuaikan baris USE di bawah dengan nama database Anda.
-- - Tabel `admin` belum ada di database.sql, sehingga tidak ada duplikasi.
-- ============================================================

-- Opsional: aktifkan dan sesuaikan dengan nama database Anda.
-- USE namadatabase_anda;

CREATE TABLE IF NOT EXISTS admin (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- Cara penggunaan:
-- 1. Buat akun admin lewat halaman admin/setup_admin.php
--    (password akan disimpan sebagai hash, bukan teks biasa).
-- 2. Setelah akun berhasil dibuat, hapus file setup_admin.php.
-- ============================================================
