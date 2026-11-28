<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

header('Location: ' . (admin_sudah_masuk() ? 'dashboard.php' : 'login.php'));
exit;
