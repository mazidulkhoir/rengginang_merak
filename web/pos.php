<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['pos_cart'])) {
    $_SESSION['pos_cart'] = [];
}

if (isset($_GET['add']) && isset($_GET['qty'])) {
    $pid = (int)$_GET['add'];
    $qty = (int)$_GET['qty'];
    $stmt = $pdo->prepare("SELECT id, nama, harga FROM produk WHERE id = ? AND aktif = 1");
    $stmt->execute([$pid]);
    $p = $stmt->fetch();
    if ($p) {
        $found = false;
        foreach ($_SESSION['pos_cart'] as &$item) {
            if ($item['id'] == $pid) {
                $item['qty'] += $qty;
                $found = true;
                break;
            }
        }
        unset($item);
        if (!$found) {
            $_SESSION['pos_cart'][] = ['id' => $p['id'], 'nama' => $p['nama'], 'harga' => (float)$p['harga'], 'qty' => $qty];
        }
    }
    header('Location: pos.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $idx = (int)$_GET['idx'];
    if (isset($_SESSION['pos_cart'][$idx])) {
        array_splice($_SESSION['pos_cart'], $idx, 1);
    }
    header('Location: pos.php');
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT id, nama, harga, berat_gram, foto_url, stok FROM produk WHERE aktif = 1 AND (nama LIKE ? OR id = ?) ORDER BY kategori_id, nama");
    $stmt->execute(["%$search%", $search]);
} else {
    $stmt = $pdo->query("SELECT id, nama, harga, berat_gram, foto_url, stok FROM produk WHERE aktif = 1 ORDER BY kategori_id, nama");
}
$produk = $stmt->fetchAll();

$total = 0;
foreach ($_SESSION['pos_cart'] as $item) {
    $total += $item['harga'] * $item['qty'];
}
$jumlah_item = array_sum(array_column($_SESSION['pos_cart'], 'qty'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>POS / Kasir | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="background"></div>
<div class="card pos-card">
<img src="assets/new-logo.png" alt="Logo Rengginang Merak" class="logo">
<h1>POS / Kasir</h1>
<p class="tagline">Rengginang Merak</p>

<div class="pos-search">
<form method="GET" action="pos.php" style="display:flex;gap:10px;">
<input type="text" name="search" placeholder="Cari produk atau ketik ID..." value="<?= htmlspecialchars($search) ?>" style="flex:1;padding:10px 12px;border:2px solid #eee;border-radius:10px;font-family:'Poppins',sans-serif;font-size:14px;">
<button type="submit" class="btn pesan"><i class="fas fa-search"></i></button>
</form>
</div>

<h2>Daftar Produk</h2>
<div class="pos-grid">
<?php foreach ($produk as $p): ?>
<div class="pos-produk-card">
<img src="<?= htmlspecialchars($p['foto_url']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>" class="pos-produk-foto">
<p class="pos-produk-nama"><?= htmlspecialchars($p['nama']) ?></p>
<p class="pos-produk-harga">Rp <?= number_format($p['harga'], 0, ',', '.') ?></p>
<p class="pos-produk-berat"><?= $p['berat_gram'] ?> gram</p>
<div class="pos-add">
<label>Qty:</label>
<input type="number" id="qty_<?= $p['id'] ?>" value="1" min="1" style="width:60px;padding:5px;border:2px solid #eee;border-radius:8px;text-align:center;">
<?php if ($p['stok'] == 0): ?>
<button type="button" class="btn pesan" disabled style="opacity:0.5;cursor:not-allowed;">Stok habis</button>
<?php else: ?>
<button type="button" class="btn pesan" onclick="addToPos(<?= $p['id'] ?>)">Tambah</button>
<?php endif; ?>
</div>
<?php if ($p['stok'] > 0 && $p['stok'] <= 5): ?>
<p class="badge-rendah" style="text-align:center;margin-top:5px;">Stok menipis (<?= $p['stok'] ?>)</p>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>

<?php if (!empty($_SESSION['pos_cart'])): ?>
<h2>Transaksi</h2>
<table class="pos-table">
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
<?php foreach ($_SESSION['pos_cart'] as $idx => $item): ?>
<tr>
<td><?= htmlspecialchars($item['nama']) ?></td>
<td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
<td><?= $item['qty'] ?></td>
<td>Rp <?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></td>
<td><a href="pos.php?action=hapus&idx=<?= $idx ?>" class="hapus-pos">Hapus</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="pos-total">
<p>Total: <strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></p>
<p>Item: <?= $jumlah_item ?></p>
</div>
<div class="pos-payment">
<div class="form-group">
<label for="pembayaran">Uang Dibayar</label>
<form method="POST" action="proses_pos.php">
<input type="number" id="pembayaran" name="pembayaran" min="<?= $total ?>" step="1000" placeholder="Masukkan nominal bayar" required>
</div>
<p id="kembalian-info" style="font-size:18px;font-weight:700;color:#d97706;margin-top:5px;"></p>
<button type="submit" class="btn pesan" style="width:100%;">
<i class="fas fa-check"></i> Proses Pembayaran
</button>
</form>
</div>
<?php endif; ?>

<div class="subnav">
<a href="index.php">Beranda</a> &middot;
<a href="katalog.php">Katalog</a> &middot;
<a href="keranjang.php">Keranjang</a>
</div>

<footer>
© 2026 Rengginang Merak
</footer>
</div>
<script>
function addToPos(produkId) {
    var qty = document.getElementById('qty_' + produkId).value;
    window.location.href = 'pos.php?add=' + produkId + '&qty=' + qty;
}

function updateKembalian() {
    var bayar = parseFloat(document.getElementById('pembayaran').value) || 0;
    var total = <?= $total ?>;
    var kembalian = bayar - total;
    if (bayar >= total) {
        document.getElementById('kembalian-info').textContent = 'Kembalian: Rp ' + kembalian.toLocaleString('id-ID');
        document.getElementById('kembalian-info').style.color = '#25D366';
    } else {
        document.getElementById('kembalian-info').textContent = 'Uang belum cukup! Kekurangan: Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
        document.getElementById('kembalian-info').style.color = '#EA4335';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var pembayaranInput = document.getElementById('pembayaran');
    if (pembayaranInput) {
        pembayaranInput.addEventListener('input', updateKembalian);
    }
});
</script>
</body>
</html>
