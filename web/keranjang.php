<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produk_id'])) {
    $produk_id = (int)$_POST['produk_id'];
    $stmt = $pdo->prepare("SELECT id, nama, harga FROM produk WHERE id = ? AND aktif = 1");
    $stmt->execute([$produk_id]);
    $produk = $stmt->fetch();
    if ($produk) {
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $produk_id) {
                $item['qty']++;
                $found = true;
                break;
            }
        }
        unset($item);
        if (!$found) {
            $_SESSION['cart'][] = [
                'id' => $produk['id'],
                'nama' => $produk['nama'],
                'harga' => (float)$produk['harga'],
                'qty' => 1
            ];
        }
    }
    header('Location: keranjang.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $idx = (int)$_GET['idx'];
    if (isset($_SESSION['cart'][$idx])) {
        array_splice($_SESSION['cart'], $idx, 1);
    }
    header('Location: keranjang.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'ubah_qty') {
    $idx = (int)$_GET['idx'];
    $qty = (int)$_GET['qty'];
    if (isset($_SESSION['cart'][$idx]) && $qty > 0) {
        $_SESSION['cart'][$idx]['qty'] = $qty;
    } elseif (isset($_SESSION['cart'][$idx]) && $qty <= 0) {
        array_splice($_SESSION['cart'], $idx, 1);
    }
    header('Location: keranjang.php');
    exit;
}

$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['harga'] * $item['qty'];
}
$jumlah_item = array_sum(array_column($_SESSION['cart'], 'qty'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Keranjang | Rengginang Merak</title>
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
<h1>Keranjang Belanja</h1>
<p class="tagline">Rengginang Merak</p>

<?php if (empty($_SESSION['cart'])): ?>
<div class="kosong">
<p>Keranjang Anda masih kosong.</p>
<a href="katalog.php" class="btn katalog"><i class="fas fa-shopping-bag"></i> Belanja Lagi</a>
</div>
<?php else: ?>
<h2>Produk Pesanan</h2>
<table class="cart-table">
<thead>
<tr>
<th>Produk</th>
<th>Harga</th>
<th>Qty</th>
<th>Subtotal</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php foreach ($_SESSION['cart'] as $idx => $item): ?>
<tr>
<td><?= htmlspecialchars($item['nama']) ?></td>
<td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
<td>
<a href="keranjang.php?action=ubah_qty&idx=<?= $idx ?>&qty=<?= $item['qty'] - 1 ?>" class="qty-btn">-</a>
<span><?= $item['qty'] ?></span>
<a href="keranjang.php?action=ubah_qty&idx=<?= $idx ?>&qty=<?= $item['qty'] + 1 ?>" class="qty-btn">+</a>
</td>
<td>Rp <?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></td>
<td><a href="keranjang.php?action=hapus&idx=<?= $idx ?>" class="hapus">Hapus</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="cart-total">
<p>Total: <strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></p>
<p>Jumlah Item: <?= $jumlah_item ?></p>
</div>
<div class="cart-actions">
<a href="katalog.php" class="btn katalog"><i class="fas fa-shopping-bag"></i> Belanja Lagi</a>
<a href="checkout.php" class="btn pesan"><i class="fas fa-check-circle"></i> Checkout</a>
</div>
<?php endif; ?>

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
