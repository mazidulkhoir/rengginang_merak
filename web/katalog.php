<?php
require_once __DIR__ . '/config/koneksi.php';

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'semua';

if ($filter === 'semua') {
    $stmt = $pdo->query("SELECT * FROM v_katalog ORDER BY kategori, nama");
} else {
    $stmt = $pdo->prepare("SELECT * FROM v_katalog WHERE kategori = ? ORDER BY nama");
    $stmt->execute([$filter]);
}
$produk = $stmt->fetchAll();

$kategori = ['mentah', 'matang'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Katalog Produk | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="background"></div>
<div class="card">
<img src="assets/new-logo.png" alt="Logo Rengginang Merak" class="logo">
<h1>Rengginang Merak</h1>
<p class="tagline">Enak • Gurih • Renyah</p>

<div class="kategori-tab">
<a href="katalog.php?filter=semua" class="tab-btn <?= $filter === 'semua' ? 'active' : '' ?>">Semua</a>
<a href="katalog.php?filter=mentah" class="tab-btn <?= $filter === 'mentah' ? 'active' : '' ?>">Mentah</a>
<a href="katalog.php?filter=matang" class="tab-btn <?= $filter === 'matang' ? 'active' : '' ?>">Matang</a>
</div>

<div class="katalog-grid">
<?php if (empty($produk)): ?>
<div class="kosong">
<p>Produk tidak ditemukan.</p>
</div>
<?php else: ?>
<?php foreach ($produk as $p): ?>
<div class="produk-card">
<?php if ($p['kategori'] === 'matang'): ?>
<img src="<?= htmlspecialchars($p['foto_url']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>" class="produk-foto">
<img src="assets/foto/bungkus_1.jpeg" alt="<?= htmlspecialchars($p['nama']) ?> - kemasan" class="produk-foto">
<?php else: ?>
<img src="<?= htmlspecialchars($p['foto_url']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>" class="produk-foto">
<?php endif; ?>
<h3 class="produk-nama"><?= htmlspecialchars($p['nama']) ?></h3>
<p class="produk-berat">Berat: <?= $p['berat_gram'] ?> gram</p>
<p class="produk-harga">Rp <?= number_format($p['harga'], 0, ',', '.') ?></p>
<p class="produk-desc"><?= htmlspecialchars($p['deskripsi']) ?></p>
<div class="card-actions">
<?php if ($p['stok'] == 0): ?>
<span class="badge-habis">Stok habis</span>
<?php else: ?>
<form method="POST" action="keranjang.php" class="card-action-form">
<input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
<button type="submit" class="btn pesan">Pesan</button>
</form>
<a href="booking.php?produk_id=<?= $p['id'] ?>&qty=1" class="btn katalog">Booking</a>
<?php endif; ?>
</div>
<?php if ($p['stok'] > 0 && $p['stok'] <= 5): ?>
<p class="badge-rendah" style="text-align:center;margin-top:5px;">Stok menipis (<?= $p['stok'] ?>)</p>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<div class="subnav">
<a href="index.php">Beranda</a>
</div>

<footer>
© 2026 Rengginang Merak
</footer>
</div>
<script src="script.js"></script>
</body>
</html>
