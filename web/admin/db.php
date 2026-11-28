<?php
declare(strict_types=1);

/**
 * Koneksi database untuk halaman admin.
 *
 * Memakai config/koneksi.php yang sudah ada agar TIDAK ada duplikasi
 * kredensial. Namun, jika koneksi gagal, config/koneksi.php akan menampilkan
 * pesan yang berisi detail internal. File ini membungkus pemanggilan config
 * dengan output buffer + shutdown handler agar detail internal dibuang dan
 * diganti pesan yang aman.
 */

$pdo = null;
$admin_db_error = null;
$admin_db_ok = false;

ob_start();

register_shutdown_function(static function () use (&$admin_db_ok): void {
    if ($admin_db_ok) {
        return;
    }

    // Buang seluruh output yang mungkin bocor dari config/koneksi.php.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);
    echo '<h3>Koneksi database gagal.</h3>';
    echo '<p>Silakan periksa konfigurasi database dan coba beberapa saat lagi.</p>';
});

require_once __DIR__ . '/../config/koneksi.php';

// Jika eksekusi sampai di sini, koneksi berhasil.
ob_end_clean();
$admin_db_ok = true;

if (!($pdo instanceof PDO)) {
    $admin_db_error = 'Koneksi database gagal.';
}

/* ============================================================
   Kunci formulir sekali pakai (anti kirim ganda/klik ulang).
   Dibuat saat halaman form dirender (admin_kunci_form_buat), lalu
   diverifikasi sekali oleh handler POST (admin_kunci_form_cek).
   Kirim ulang form yang sama dengan kunci lama ditolak.
   ============================================================ */

function admin_kunci_form_buat(string $konteks): string
{
    if (!isset($_SESSION['admin_form_kunci']) || !is_array($_SESSION['admin_form_kunci'])) {
        $_SESSION['admin_form_kunci'] = [];
    }
    if (count($_SESSION['admin_form_kunci']) > 100) {
        $_SESSION['admin_form_kunci'] = [];
    }
    $kunci = bin2hex(random_bytes(16));
    $_SESSION['admin_form_kunci'][$kunci] = $konteks;
    return $kunci;
}

function admin_kunci_form_cek(string $kunci): bool
{
    $daftar = $_SESSION['admin_form_kunci'] ?? null;
    if (!is_array($daftar) || !array_key_exists($kunci, $daftar)) {
        return false;
    }
    unset($_SESSION['admin_form_kunci'][$kunci]);
    return true;
}
