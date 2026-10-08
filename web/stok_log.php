<?php
require_once __DIR__ . '/config/koneksi.php';

$filter_produk = isset($_GET['filter_produk']) ? $_GET['filter_produk'] : '';
$filter_bb = isset($_GET['filter_bb']) ? $_GET['filter_bb'] : '';
$filter_ref = isset($_GET['filter_ref']) ? $_GET['filter_ref'] : '';

$sql = "SELECT sl.id, sl.produk_id, sl.bahan_baku_id, sl.perubahan, sl.keterangan, sl.referensi_tabel, sl.referensi_id, sl.tanggal, p.nama as produk_nama, bb.nama as bahan_nama FROM stok_log sl LEFT JOIN produk p ON p.id = sl.produk_id LEFT JOIN bahan_baku bb ON bb.id = sl.bahan_baku_id WHERE 1=1";
$params = [];

if ($filter_produk) {
    $sql .= " AND sl.produk_id = ?";
    $params[] = $filter_produk;
}
if ($filter_bb) {
    $sql .= " AND sl.bahan_baku_id = ?";
    $params[] = $filter_bb;
}
if ($filter_ref) {
    $sql .= " AND sl.referensi_tabel = ?";
    $params[] = $filter_ref;
}

$sql .= " ORDER BY sl.tanggal DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$daftar_produk = $pdo->query("SELECT id, nama FROM produk WHERE aktif = 1 ORDER BY nama")->fetchAll();
$daftar_bb = $pdo->query("SELECT id, nama FROM bahan_baku WHERE aktif = 1 ORDER BY nama")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Histori Stok | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="background"></div>
<div class="card" style="max-width:900px;">
<img src="assets/new-logo.png" alt="Logo" class="logo">
<h1>Histori Stok</h1>
<p class="tagline">Jejak perubahan stok</p>

<form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:15px;">
<select name="filter_produk" style="padding:8px;border:2px solid #eee;border-radius:8px;">
<option value="">Semua Produk</option>
<?php foreach ($daftar_produk as $p): ?>
<option value="<?= $p['id'] ?>" <?= $filter_produk == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nama']) ?></option>
<?php endforeach; ?>
</select>
<select name="filter_bb" style="padding:8px;border:2px solid #eee;border-radius:8px;">
<option value="">Semua Bahan Baku</option>
<?php foreach ($daftar_bb as $bb): ?>
<option value="<?= $bb['id'] ?>" <?= $filter_bb == $bb['id'] ? 'selected' : '' ?>><?= htmlspecialchars($bb['nama']) ?></option>
<?php endforeach; ?>
</select>
<select name="filter_ref" style="padding:8px;border:2px solid #eee;border-radius:8px;">
<option value="">Semua Referensi</option>
<option value="pesanan" <?= $filter_ref === 'pesanan' ? 'selected' : '' ?>>Pesanan</option>
<option value="booking" <?= $filter_ref === 'booking' ? 'selected' : '' ?>>Booking</option>
<option value="pos" <?= $filter_ref === 'pos' ? 'selected' : '' ?>>POS</option>
<option value="penyesuaian" <?= $filter_ref === 'penyesuaian' ? 'selected' : '' ?>>Penyesuaian</option>
<option value="bahan_baku" <?= $filter_ref === 'bahan_baku' ? 'selected' : '' ?>>Bahan Baku</option>
</select>
<button type="submit" class="btn pesan">Filter</button>
</form>

<table class="inv-table">
<thead>
<tr>
<th>Tanggal</th>
<th>Produk / BB</th>
<th>Perubahan</th>
<th>Referensi</th>
<th>Keterangan</th>
</tr>
</thead>
<tbody>
<?php if (empty($logs)): ?>
<tr><td colspan="5" style="text-align:center;">Belum ada histori stok.</td></tr>
<?php else: ?>
<?php foreach ($logs as $l): ?>
<tr>
<td><?= htmlspecialchars($l['tanggal']) ?></td>
<td>
<?php if ($l['produk_nama']): ?>
<?= htmlspecialchars($l['produk_nama']) ?>
<?php elseif ($l['bahan_nama']): ?>
<?= htmlspecialchars($l['bahan_nama']) ?>
<?php else: ?>
-
<?php endif; ?>
</td>
<td style="color: <?= $l['perubahan'] >= 0 ? '#25D366' : '#EA4335' ?>; font-weight:700;">
<?= $l['perubahan'] >= 0 ? '+' : '' ?><?= $l['perubahan'] ?>
</td>
<td><?= htmlspecialchars($l['referensi_tabel'] ?? '-') ?></td>
<td><?= htmlspecialchars($l['keterangan'] ?? '-') ?></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>

<div class="subnav">
<a href="inventory.php">Dashboard</a> &middot;
<a href="stok_produk.php">Stok Produk</a> &middot;
<a href="bahan_baku.php">Bahan Baku</a>
</div>
<footer>© 2026 Rengginang Merak</footer>
</div>
<script src="script.js"></script>
</body>
</html>
