<?php
require_once __DIR__ . '/config/koneksi.php';

$stmt = $pdo->query("SELECT id, nama, harga, berat_gram, foto_url FROM produk WHERE aktif = 1 ORDER BY kategori_id, nama");
$produk = $stmt->fetchAll();

$selected_id = isset($_GET['produk_id']) ? (int)$_GET['produk_id'] : 0;
$selected_qty = isset($_GET['qty']) ? (int)$_GET['qty'] : 1;
$selected_date = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

$harga_satuan = 0;
$total = 0;
$dp = 0;
$produk_pilih = null;

foreach ($produk as $p) {
    if ($p['id'] == $selected_id) {
        $produk_pilih = $p;
        $harga_satuan = (float)$p['harga'];
        $total = $harga_satuan * $selected_qty;
        $dp = $total * 0.3;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking | Rengginang Merak</title>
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
<h1>Booking / Pre-Order</h1>
<p class="tagline">Rengginang Merak</p>

<form method="GET" action="proses_booking.php" class="booking-form">
<div class="form-group">
<label for="produk_id">Pilih Produk</label>
<select id="produk_id" name="produk_id" required onchange="this.form.submit()">
<option value="">-- Pilih Produk --</option>
<?php foreach ($produk as $p): ?>
<option value="<?= $p['id'] ?>" <?= $selected_id == $p['id'] ? 'selected' : '' ?>>
<?= htmlspecialchars($p['nama']) ?> - Rp <?= number_format($p['harga'], 0, ',', '.') ?> (<?= $p['berat_gram'] ?>g)
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<label for="qty">Jumlah</label>
<input type="number" id="qty" name="qty" min="1" value="<?= $selected_qty ?>" required>
</div>

<div class="form-group">
<label for="tanggal">Tanggal Kebutuhan</label>
<input type="date" id="tanggal" name="tanggal" value="<?= $selected_date ?>" required>
</div>

<?php if ($produk_pilih): ?>
<div class="booking-summary">
<p>Produk: <strong><?= htmlspecialchars($produk_pilih['nama']) ?></strong></p>
<p>Harga Satuan: Rp <?= number_format($harga_satuan, 0, ',', '.') ?></p>
<p>Total: <strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></p>
<p>DP (30%): <strong>Rp <?= number_format($dp, 0, ',', '.') ?></strong></p>
</div>
<?php endif; ?>

<button type="submit" class="btn pesan" style="display:block;width:100%;text-align:center;">
<i class="fas fa-check"></i> Kirim Booking
</button>
</form>

<div class="subnav">
<a href="index.php">Beranda</a> &middot;
<a href="katalog.php">Katalog</a>
</div>

<footer>
© 2026 Rengginang Merak
</footer>
</div>
<script src="script.js"></script>
</body>
</html>
