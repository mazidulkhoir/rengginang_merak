<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

admin_keluar([
    'tipe'  => 'success',
    'pesan' => 'Anda telah keluar dari panel admin.',
]);

header('Location: login.php');
exit;
