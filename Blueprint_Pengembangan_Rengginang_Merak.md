# BLUEPRINT PENGEMBANGAN APLIKASI WEB

**Rengginang Merak**

## 1. Latar Belakang Ide

Ide awal yang dikembangkan adalah website landing page Rengginang Merak. Website tersebut sebelumnya berfungsi sebagai media pengenalan usaha, menampilkan informasi usaha, produk, lokasi, WhatsApp, Instagram, dan TikTok. Untuk tugas ini, website tidak dibuat ulang dari awal, tetapi dikembangkan secara bertahap menjadi aplikasi web yang dapat mendukung proses bisnis Rengginang Merak.

## 2. Tujuan Pengembangan

- Mengembangkan landing page menjadi website yang lebih interaktif dan berguna untuk kegiatan penjualan.
- Memudahkan pelanggan melihat produk dan melakukan pemesanan.
- Menyediakan dasar untuk pengembangan QR ordering, kasir/POS, booking, stok, dan laporan keuangan.
- Membangun sistem secara bertahap agar setiap fitur dapat diuji sebelum masuk ke tahap berikutnya.

## 3. Prinsip Pengembangan

Pengembangan dilakukan bertahap. Sistem tidak langsung dibuat kompleks. Setiap tahap menambahkan satu kelompok fitur yang mempunyai hubungan dengan tahap sebelumnya.

| Tahap Pengembangan | Fokus |
|---|---|
| 1 Landing Page | Profil usaha, informasi, kontak, lokasi, sosial media |
| 2 Katalog Produk | Daftar produk, detail, foto, harga, kategori |
| 3 QR Ordering | Scan QR → langsung menuju katalog |
| 4 Pemesanan | Keranjang, jumlah produk, checkout sederhana |
| 5 Booking / Pre-Order | Pemesanan jumlah besar dan pembayaran booking |
| 6 POS / Kasir | Transaksi penjualan langsung dan struk |
| 7 Stok & Bahan Baku | Stok produk, bahan baku, produksi |
| 8 Laporan Keuangan | Penjualan, pengeluaran, laba rugi dan laporan lainnya |

## 4. Gambaran Arsitektur Bertahap

Arsitektur dirancang sederhana pada tahap awal dan dapat dikembangkan ketika kebutuhan sistem bertambah.

| Pelanggan | Website / PWA | Data & Fitur |
|---|---|---|
| Pengunjung | Landing Page | Informasi usaha |
| Pengunjung | Katalog | Produk & detail produk |
| Pelanggan | QR Ordering | Akses katalog melalui QR |
| Pelanggan | Pemesanan | Keranjang & checkout |
| Pelanggan/Admin | Booking | Pre-order & pembayaran booking |
| Kasir | POS | Transaksi langsung |
| Admin | Inventory | Stok & bahan baku |
| Owner/Admin | Accounting | Laporan keuangan |

## 5. Alur Utama Pengembangan

Landing Page → Katalog Produk → QR Code → Pemesanan → Booking/Pre-Order → POS → Stok & Bahan Baku → Laporan Keuangan

## 6. Fitur per Tahap

**Tahap 1 – Landing Page:** Profil, foto produk, WhatsApp, lokasi, Instagram, TikTok.

**Tahap 2 – Katalog:** Kategori mentah/matang, foto, nama, deskripsi, berat, harga, tombol pesan.

**Tahap 3 – QR Ordering:** QR Code yang membuka halaman katalog.

**Tahap 4 – Pemesanan:** Keranjang, jumlah, data pelanggan, konfirmasi pesanan.

**Tahap 5 – Booking:** Form booking, tanggal kebutuhan, jumlah, DP/pembayaran yang dapat diatur admin.

**Tahap 6 – POS:** Kasir, pencarian/scan barcode, total pembayaran, struk.

**Tahap 7 – Inventory:** Stok produk, bahan baku, supplier, pembelian, produksi, penyesuaian stok.

**Tahap 8 – Keuangan:** Jurnal, buku besar, neraca saldo, laba rugi, neraca, arus kas.

## 7. Teknologi yang Direncanakan

| Bagian | Teknologi | Keterangan |
|---|---|---|
| Frontend | HTML/CSS/JavaScript → dapat dikembangkan ke Next.js | Dipilih bertahap sesuai kebutuhan |
| Backend | Laravel/PHP | Digunakan ketika sistem mulai membutuhkan backend |
| Database | MySQL/PostgreSQL | Menyimpan produk, order, stok, booking, dan data lainnya |
| PWA | Web Manifest + Service Worker | Website dapat dipasang seperti aplikasi di perangkat |
| QR Code | QR Code Generator | Mengarah ke katalog |
| Barcode | Barcode Scanner | Digunakan pada tahap POS |
| Payment | Payment Gateway | Ditambahkan pada tahap booking/pembayaran |

## 8. UML yang Direncanakan

UML dibuat mengikuti tahap pengembangan sehingga tidak perlu membuat semua diagram secara langsung pada tahap awal.

| Diagram | Tahap | Isi |
|---|---|---|
| Use Case Diagram | Awal | Aktor pelanggan, admin, kasir, owner dan fungsi utama sistem. |
| Activity Diagram | Bertahap | Alur pelanggan melihat produk, memesan, booking, kasir, stok. |
| Sequence Diagram | Bertahap | Interaksi pelanggan/admin dengan sistem dan database. |
| Class Diagram | Saat backend | User, Product, Order, Booking, Payment, Stock, Accounting. |
| ERD | Saat database | Relasi tabel produk, order, booking, stok dan keuangan. |
| Component Diagram | Saat sistem berkembang | Frontend, backend, database, payment dan layanan pendukung. |
| Deployment Diagram | Tahap akhir | Browser/PWA, server, database dan layanan eksternal. |

## 9. Contoh Use Case Tahap Awal

**Pelanggan:** membuka website, melihat katalog, melihat detail produk, dan menghubungi/pesan melalui WhatsApp.

**Admin:** mengelola informasi dan data produk.

Pada tahap ini belum diperlukan POS, stok, pembayaran online, atau laporan keuangan.

## 10. Contoh Alur Pemesanan Setelah Pengembangan

Pelanggan → Scan QR → Katalog → Pilih Produk → Masukkan Jumlah → Checkout → Konfirmasi → Pesanan Masuk ke Admin.

## 11. Target Akhir

Target akhir dari pengembangan adalah sebuah PWA Rengginang Merak yang menghubungkan sisi pelanggan dan operasional usaha. Namun implementasinya tetap dilakukan bertahap. Dengan pendekatan tersebut, setiap fitur dapat dibuat, diuji, dan diperbaiki sebelum melanjutkan ke modul berikutnya.

## 12. Kesimpulan

Blueprint ini menjadikan landing page Rengginang Merak sebagai fondasi awal. Pengembangan dilakukan dari fitur paling sederhana yaitu katalog produk dan QR ordering, kemudian dilanjutkan ke pemesanan, booking, POS, stok, hingga laporan keuangan. Pendekatan bertahap membuat proyek tetap realistis untuk dikembangkan sebagai proyek mahasiswa sekaligus memiliki arah pengembangan jangka panjang.
