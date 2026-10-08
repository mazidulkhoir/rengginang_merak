<?php
require_once __DIR__ . '/config/koneksi.php';

$total_produk = $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif = 1")->fetchColumn();
$total_stok_habis = $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif = 1 AND stok = 0")->fetchColumn();
$total_stok_menipis = $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif = 1 AND stok > 0 AND stok <= 5")->fetchColumn();
$total_bahan_baku = $pdo->query("SELECT COUNT(*) FROM bahan_baku WHERE aktif = 1")->fetchColumn();
$total_stok_bahan_baku = $pdo->query("SELECT SUM(stok) FROM bahan_baku WHERE aktif = 1")->fetchColumn();

$stok_rendah = $pdo->query("SELECT id, nama, stok FROM produk WHERE aktif = 1 AND stok > 0 AND stok <= 5 ORDER BY stok ASC LIMIT 5")->fetchAll();
$stok_habis = $pdo->query("SELECT id, nama, stok FROM produk WHERE aktif = 1 AND stok = 0 ORDER BY nama")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inventory | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="background"></div>
<div class="card inventory-card">
<img src="assets/new-logo.png" alt="Logo Rengginang Merak" class="logo">
<h1>Inventory</h1>
<p class="tagline">Manajemen Stok & Bahan Baku</p>

<div class="inv-stats">
<div class="inv-stat-box">
<p class="inv-stat-label">Total Produk</p>
<p class="inv-stat-value"><?= $total_produk ?></p>
</div>
<div class="inv-stat-box">
<p class="inv-stat-label">Total Stok BB</p>
<p class="inv-stat-value"><?= $total_stok_bahan_baku ?> kg</p>
</div>
<div class="inv-stat-box inv-stat-warned">
<p class="inv-stat-label">Stok Habis</p>
<p class="inv-stat-value"><?= $total_stok_habis ?></p>
</div>
<div class="inv-stat-box inv-stat-warned">
<p class="inv-stat-label">Stok Menipis</p>
<p class="inv-stat-value"><?= $total_stok_menipis ?></p>
</div>
</div>

<h2>Stok Produk Habis</h2>
<?php if (empty($stok_habis)): ?>
<p class="inv-ok">Semua produk memiliki stok.</p>
<?php else: ?>
<div class="inv-list">
<?php foreach ($stok_habis as $s): ?>
<div class="inv-item inv-item-habis">
<span><?= htmlspecialchars($s['nama']) ?></span>
<strong>Stok: 0</strong>
<a href="stok_produk.php" class="btn pesan" style="padding:5px 10px;font-size:12px;">Isi Stok</a>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<h2>Stok Menipis (≤5)</h2>
<?php if (empty($stok_rendah)): ?>
<p class="inv-ok">Tidak ada stok menipis.</p>
<?php else: ?>
<div class="inv-list">
<?php foreach ($stok_rendah as $s): ?>
<div class="inv-item inv-item-rendah">
<span><?= htmlspecialchars($s['nama']) ?></span>
<strong>Stok: <?= $s['stok'] ?></strong>
<a href="stok_produk.php" class="btn pesan" style="padding:5px 10px;font-size:12px;">Isi Stok</a>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<div class="subnav">
<a href="inventory.php">Dashboard</a> &middot;
<a href="stok_produk.php">Stok Produk</a> &middot;
<a href="bahan_baku.php">Bahan Baku</a> &middot;
<a href="stok_log.php">Histori</a>
</div>
<footer>© 2026 Rengginang Merak</footer>
</div>
<script src="script.js"></script>
</body>
</html>
