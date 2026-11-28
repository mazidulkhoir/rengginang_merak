<?php
declare(strict_types=1);

/**
 * Distribusi / Restock.
 *
 * Pembukuan distribusi (restock toko, pembatalan, riwayat) sudah dioperasikan
 * penuh di halaman Toko / Mitra (admin/toko.php). Menu ini mengarahkan pengguna
 * langsung ke tampilan Restock (toko.php?aksi=restock); autentikasi wajib
 * dijalankan dulu agar redirect pembantu ini TIDAK bisa dipakai melompati
 * login admin.
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

header('Location: toko.php?aksi=restock');
exit;
