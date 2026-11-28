<?php
/**
 * Header layout admin.
 * Variabel: $judul (string), $halaman_aktif (opsional, nama file PHP).
 */
$admin_nama     = $_SESSION['admin_nama'] ?? 'Admin';
$admin_username = $_SESSION['admin_username'] ?? '';
$halaman_aktif  = $halaman_aktif ?? basename($_SERVER['PHP_SELF']);

/** Menu kelompok: [label kelompok, [ [file, ikon, label], ... ]] */
$admin_menu = [
    '' => [
        ['dashboard.php', 'fa-gauge-high', 'Dashboard'],
    ],
    'Operasional' => [
        ['produk.php', 'fa-box-open', 'Produk'],
        ['toko.php', 'fa-store', 'Toko / Mitra'],
        ['distribusi.php', 'fa-truck', 'Distribusi / Restock'],
        ['penjualan_toko.php', 'fa-receipt', 'Penjualan Mitra'],
        ['retur_toko.php', 'fa-rotate-left', 'Retur Mitra'],
    ],
    'Persediaan' => [
        ['stok_bahan_baku.php', 'fa-flask', 'Stok Bahan Baku'],
        ['stok_log.php', 'fa-clipboard-list', 'Riwayat Stok'],
    ],
    'Keuangan' => [
        ['keuangan.php', 'fa-wallet', 'Keuangan'],
        ['pembayaran_toko.php', 'fa-hand-holding-dollar', 'Pembayaran Mitra'],
        ['laporan.php', 'fa-file-lines', 'Laporan'],
    ],
    'Pengaturan' => [
        ['pengaturan.php', 'fa-gear', 'Pengaturan'],
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul ?? 'Admin') ?> | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="../style.css">
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="admin-wrapper">
    <aside class="admin-sidebar" id="adminSidebar" aria-label="Menu navigasi admin">
        <div class="brand">
            <img src="../assets/new-logo.png" alt="Logo Rengginang Merak">
            <span>Admin Rengginang<br>Merak</span>
        </div>
        <ul class="admin-nav">
<?php foreach ($admin_menu as $group_label => $items): ?>
            <?php if ($group_label !== ''): ?>
            <li class="admin-nav-group" aria-hidden="true"><?= e($group_label) ?></li>
            <?php endif; ?>
            <?php foreach ($items as [$file, $ikon, $label]): ?>
            <li><a href="<?= e($file) ?>" class="<?= $halaman_aktif === $file ? 'active' : '' ?>"><i class="fas <?= $ikon ?>"></i> <?= e($label) ?></a></li>
            <?php endforeach; ?>
<?php endforeach; ?>
        </ul>
        <div class="logout">
            <a href="logout.php"><i class="fas fa-right-from-bracket"></i> Keluar</a>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                <button type="button" class="admin-menu-toggle" id="adminMenuToggle"
                        aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="adminSidebar">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <h1><?= e($judul ?? 'Dashboard') ?></h1>
            </div>
            <div class="user">
                <i class="fas fa-circle-user"></i>
                <?= e($admin_nama) ?> (<?= e($admin_username) ?>)
            </div>
        </header>
        <main class="admin-content">
