-- =============================================================
-- Skema Tahap B: sistem pemantauan stok & transaksi toko
--   1. distribusi      : riwayat restock (pengiriman barang ke toko)
--   2. penjualan_toko  : laporan penjualan toko (tercatat/diverifikasi/batal)
--   3. retur_toko      : retur penjualan & retur stok (layak/rusak)
--   4. produk_toko     : + kolom harga_terkonfirmasi (default 0; baris lama
--                        termasuk data uji Rp10 TIDAK diubah)
-- Idempoten: aman dijalankan ulang.
-- Nilai transaksi historis memakai harga_sepakatan_snapshot,
-- sehingga perubahan harga berikutnya tidak mengubah historis.
-- =============================================================

CREATE TABLE IF NOT EXISTS `distribusi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(24) NOT NULL DEFAULT '',
  `toko_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `harga_sepakatan_snapshot` decimal(10,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL,
  `status` enum('dicatat','batal') NOT NULL DEFAULT 'dicatat',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_distribusi_no` (`no_transaksi`),
  KEY `idx_distribusi_toko` (`toko_id`),
  KEY `idx_distribusi_produk` (`produk_id`),
  KEY `idx_distribusi_tanggal` (`tanggal`),
  CONSTRAINT `fk_distribusi_toko` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_distribusi_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `penjualan_toko` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(24) NOT NULL DEFAULT '',
  `toko_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `qty_terjual` int(11) NOT NULL DEFAULT 0,
  `harga_sepakatan_snapshot` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('tercatat','diverifikasi','batal') NOT NULL DEFAULT 'tercatat',
  `verified_at` datetime DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penjualan_toko_no` (`no_transaksi`),
  KEY `idx_penjualan_toko_toko` (`toko_id`),
  KEY `idx_penjualan_toko_produk` (`produk_id`),
  KEY `idx_penjualan_toko_tanggal` (`tanggal`),
  CONSTRAINT `fk_penjualan_toko_toko` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_penjualan_toko_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `retur_toko` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(24) NOT NULL DEFAULT '',
  `toko_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `penjualan_toko_id` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `jenis` enum('penjualan','stok') NOT NULL DEFAULT 'stok',
  `kondisi` enum('layak','rusak') NOT NULL DEFAULT 'layak',
  `nilai_potongan` decimal(12,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL,
  `status` enum('tercatat','diverifikasi','batal') NOT NULL DEFAULT 'tercatat',
  `verified_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_retur_toko_no` (`no_transaksi`),
  KEY `idx_retur_toko_toko` (`toko_id`),
  KEY `idx_retur_toko_produk` (`produk_id`),
  KEY `idx_retur_toko_penjualan` (`penjualan_toko_id`),
  KEY `idx_retur_toko_tanggal` (`tanggal`),
  CONSTRAINT `fk_retur_toko_toko` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_toko_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Kolom konfirmasi harga: semua baris lama mulai dari 0 (tidak terkonfirmasi),
-- termasuk data uji harga Rp10 (toko 14 x produk 16) yang tidak diubah nilainya.
ALTER TABLE `produk_toko`
  ADD COLUMN IF NOT EXISTS `harga_terkonfirmasi` tinyint(1) NOT NULL DEFAULT 0 AFTER `harga_sepakatan`;

-- =============================================================
-- Revisi Tahap B: koreksi stok toko.
-- Dipilih sebagai solusi minimal karena tabel transaksi toko yang ada
-- (distribusi/penjualan_toko/retur_toko) masing-masing punya makna fisik
-- (kirim / terjual / kembali) yang tidak boleh ditimpa oleh koreksi manual.
-- Setiap koreksi tercatat: tanggal, +/- perubahan, alasan wajib, dan admin.
-- Stok pusat TIDAK berubah oleh koreksi (tidak ada perpindahan barang fisik).
-- Produk mitra: hanya varian Matang 150 gram (dicocokkan dari nama + berat).
-- =============================================================

CREATE TABLE IF NOT EXISTS `koreksi_stok_toko` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(24) NOT NULL DEFAULT '',
  `toko_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `perubahan` int(11) NOT NULL DEFAULT 0,
  `alasan` varchar(255) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `admin_nama` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_koreksi_stok_toko_no` (`no_transaksi`),
  KEY `idx_koreksi_stok_toko_toko` (`toko_id`),
  KEY `idx_koreksi_stok_toko_produk` (`produk_id`),
  KEY `idx_koreksi_stok_toko_tanggal` (`tanggal`),
  CONSTRAINT `fk_koreksi_stok_toko_toko` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_koreksi_stok_toko_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =============================================================
-- Tahap G1: pembayaran piutang mitra.
-- Satu baris per penerimaan kas dari toko; pembatalan menandai
-- status='batal' (baris tetap ada untuk audit, tidak pernah dihapus).
-- Pembayaran bukan omzet; basis laporan arus kas = kolom tanggal.
-- Saldo piutang = SUM(penjualan_toko.subtotal diverifikasi)
--               - SUM(retur_toko.nilai_potongan penjualan diverifikasi)
--               - SUM(pembayaran_toko.jumlah tercatat).
-- =============================================================

CREATE TABLE IF NOT EXISTS `pembayaran_toko` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(24) NOT NULL DEFAULT '',
  `toko_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `metode` varchar(50) NOT NULL DEFAULT 'tunai',
  `catatan` varchar(255) DEFAULT NULL,
  `status` enum('tercatat','batal') NOT NULL DEFAULT 'tercatat',
  `admin_id` int(11) NOT NULL,
  `admin_nama` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pembayaran_toko_no` (`no_transaksi`),
  KEY `idx_pembayaran_toko_toko` (`toko_id`),
  KEY `idx_pembayaran_toko_tanggal` (`tanggal`),
  KEY `idx_pembayaran_toko_status` (`status`),
  CONSTRAINT `fk_pembayaran_toko_toko` FOREIGN KEY (`toko_id`) REFERENCES `toko` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
