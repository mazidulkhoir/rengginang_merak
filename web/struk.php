<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['last_pos_id'])) {
    header('Location: pos.php');
    exit;
}
$pesanan_id = $_SESSION['last_pos_id'];

$stmt = $pdo->prepare("SELECT p.total, p.pembayaran, p.kembalian, p.tanggal, pl.nama FROM pesanan p JOIN pelanggan pl ON pl.id = p.pelanggan_id WHERE p.id = ?");
$stmt->execute([$pesanan_id]);
$transaksi = $stmt->fetch();

$stmt = $pdo->prepare("SELECT dp.*, pr.nama as produk_nama FROM detail_pesanan dp JOIN produk pr ON pr.id = dp.produk_id WHERE dp.pesanan_id = ?");
$stmt->execute([$pesanan_id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Struk | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.struk-container {
    max-width: 400px;
    margin: 30px auto;
    padding: 20px;
    background: white;
    border: 2px solid #333;
    border-radius: 5px;
}
.struk-header {
    text-align: center;
    border-bottom: 2px solid #333;
    padding-bottom: 10px;
    margin-bottom: 15px;
}
.struk-header h1 {
    font-size: 20px;
    margin: 5px 0;
}
.struk-header p {
    font-size: 12px;
    color: #666;
    margin: 2px 0;
}
.struk-table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0;
}
.struk-table th, .struk-table td {
    padding: 5px 8px;
    font-size: 13px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}
.struk-table th {
    font-weight: 700;
}
.struk-total {
    text-align: right;
    margin: 10px 0;
    font-size: 16px;
    font-weight: 700;
}
.struk-footer {
    text-align: center;
    margin-top: 20px;
    font-size: 12px;
    color: #666;
    border-top: 2px solid #333;
    padding-top: 10px;
}
</style>
</head>
<body>
<div class="background"></div>
<div class="struk-container">
<div class="struk-header">
<h1>RENGGINANG MERAK</h1>
<p>Struk Pembayaran</p>
</div>
<table class="struk-table">
<thead>
<tr>
<th>Produk</th>
<th>Harga</th>
<th>Qty</th>
<th>Subtotal</th>
</tr>
</thead>
<tbody>
<?php foreach ($items as $item): ?>
<tr>
<td><?= htmlspecialchars($item['produk_nama']) ?></td>
<td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
<td><?= $item['qty'] ?></td>
<td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="struk-total">
<p>Total: Rp <?= number_format($transaksi['total'], 0, ',', '.') ?></p>
<p>Dibayar: Rp <?= number_format($transaksi['pembayaran'], 0, ',', '.') ?></p>
<p>Kembalian: Rp <?= number_format($transaksi['kembalian'], 0, ',', '.') ?></p>
</div>
<div class="struk-footer">
<p>Terima kasih atas pembeliannya!</p>
<p>Nomor Transaksi: #<?= htmlspecialchars($pesanan_id) ?></p>
<p>Tanggal: <?= htmlspecialchars($transaksi['tanggal']) ?></p>
<p>Dicetak oleh Kasir Rengginang Merak</p>
</div>
</div>
<a href="pos.php" class="btn katalog" style="display:block;text-align:center;margin-top:20px;">
<i class="fas fa-receipt"></i> Transaksi Lagi
</a>
<script src="script.js"></script>
</body>
</html>
