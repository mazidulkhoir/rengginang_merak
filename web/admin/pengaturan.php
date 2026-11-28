<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

$judul      = 'Pengaturan Akun Admin';
$deskripsi  = 'Mengelola profil admin dan mengganti password dengan hash yang aman.';
require_once __DIR__ . '/partials/coming_soon.php';
