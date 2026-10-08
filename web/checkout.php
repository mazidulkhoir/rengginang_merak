<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (empty($_SESSION['cart'])) {
    header('Location: keranjang.php');
    exit;
}

$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['harga'] * $item['qty'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout | Rengginang Merak</title>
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
<h1>Checkout</h1>
<p class="tagline">Rengginang Merak</p>

<h2>Ringkasan Pesanan</h2>
<table class="cart-table">
<thead>
<tr>
<th>Produk</th>
<th>Harga</th>
<th>Qty</th>
<th>Subtotal</th>
</tr>
</thead>
<tbody>
<?php foreach ($_SESSION['cart'] as $item): ?>
<tr>
<td><?= htmlspecialchars($item['nama']) ?></td>
<td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
<td><?= $item['qty'] ?></td>
<td>Rp <?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<p class="cart-total-text">Total: <strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></p>

<h2>Data Pelanggan</h2>
<form method="POST" action="proses_pesanan.php" class="checkout-form">
<div class="form-group">
<label for="nama">Nama</label>
<input type="text" id="nama" name="nama" required maxlength="100">
</div>
<div class="form-group">
<label for="no_wa">Nomor WhatsApp</label>
<input type="text" id="no_wa" name="no_wa" required maxlength="20" placeholder="08xxxxxxxxxx">
</div>
<div class="form-group">
<label for="alamat">Alamat</label>
<textarea id="alamat" name="alamat" rows="3" maxlength="500"></textarea>
</div>
<div class="form-group">
<label for="catatan">Catatan</label>
<textarea id="catatan" name="catatan" rows="2" maxlength="500"></textarea>
</div>
<input type="hidden" name="total" value="<?= $total ?>">
<button type="submit" class="btn pesan"><i class="fas fa-check-circle"></i> Konfirmasi Pesanan</button>
</form>

<div class="subnav">
<a href="keranjang.php">Kembali ke Keranjang</a>
</div>

<footer>
© 2026 Rengginang Merak
</footer>
</div>
<script src="script.js"></script>
</body>
</html>
