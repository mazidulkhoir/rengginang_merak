<?php
declare(strict_types=1);

/**
 * Modul bahan baku lama telah dipindahkan ke panel admin (Tahap F).
 *
 * Seluruh fitur CRUD, pencatatan stok m/m keluar, koreksi, riwayat, dan
 * relasi-product-bahan baku kini berada di admin/stok_bahan_baku.php
 * dengan guard yang lebih lengkap (CSRF, kunci form sekali pakai,
 * SELECT ... FOR UPDATE, transaksi, penonaktifan lewat kolom aktif).
 *
 * Halaman ini hanya jembatan agar tautan lama tidak mati: wajib sesi admin,
 * lalu redirect. Tidak ada UI dan tidak ada operasi tulis di sini sehingga
 * tidak ada dua antarmuka yang mengubah stok secara tidak konsisten.
 *
 * Versi lama diarsip di backup/20261026_pre_tahap_f_bahan_baku.php.
 */

require_once __DIR__ . '/admin/auth.php';
admin_wajib_masuk();

header('Location: admin/stok_bahan_baku.php');
exit;
