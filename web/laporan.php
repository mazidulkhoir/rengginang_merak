<?php
require_once __DIR__ . '/admin/auth.php';

// Halaman internal: wajib sesi admin (RMAdminSession).
if (!admin_sudah_masuk()) {
    header('Location: admin/login.php');
    exit;
}

require_once __DIR__ . '/config/koneksi.php';

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'hari_ini';
$tanggal_mulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : '';
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : '';

$where = '';
$params = [];

switch ($filter) {
    case 'hari_ini':
        $where = 'WHERE DATE(p.tanggal) = CURDATE()';
        break;
    case 'minggu_ini':
        $where = 'WHERE YEARWEEK(p.tanggal) = YEARWEEK(CURDATE())';
        break;
    case 'bulan_ini':
        $where = 'WHERE MONTH(p.tanggal) = MONTH(CURDATE()) AND YEAR(p.tanggal) = YEAR(CURDATE())';
        break;
    case 'rentang':
        if (!empty($tanggal_mulai) && !empty($tanggal_akhir)) {
            $where = 'WHERE p.tanggal BETWEEN ? AND ?';
            $params[] = $tanggal_mulai . ' 00:00:00';
            $params[] = $tanggal_akhir . ' 23:59:59';
        } else {
            $where = 'WHERE DATE(p.tanggal) = CURDATE()';
        }
        break;
    case 'semua':
    default:
        $filter = 'semua';
        $where = '';
        break;
}

$totalPendapatan = 0;
$totalUangMasuk = 0;
$totalTransaksi = 0;
$totalProdukTerjual = 0;

$stmt = $pdo->prepare("
    SELECT
        SUM(CASE WHEN p.status IN ('selesai','pos') THEN p.total ELSE 0 END) AS pendapatan,
        SUM(CASE WHEN p.status = 'pos' THEN p.pembayaran ELSE 0 END) AS uang_masuk_pos,
        SUM(CASE WHEN p.status = 'booking' THEN p.dp ELSE 0 END) AS dp_booking,
        COUNT(*) AS jumlah_transaksi,
        SUM(COALESCE((SELECT SUM(d.qty) FROM detail_pesanan d WHERE d.pesanan_id = p.id), 0)) AS total_produk
    FROM pesanan p
    $where
    AND p.status != 'batal'
");
$stmt->execute($params);
$ringkasan = $stmt->fetch();
if ($ringkasan) {
    $totalPendapatan = (float)($ringkasan['pendapatan'] ?? 0);
    $totalUangMasuk = (float)(($ringkasan['uang_masuk_pos'] ?? 0) + ($ringkasan['dp_booking'] ?? 0));
    $totalTransaksi = (int)($ringkasan['jumlah_transaksi'] ?? 0);
    $totalProdukTerjual = (int)($ringkasan['total_produk'] ?? 0);
}

$stmt = $pdo->prepare("
    SELECT p.id, p.tanggal, p.total, p.status, p.pembayaran, p.dp, pl.nama AS pelanggan
    FROM pesanan p
    JOIN pelanggan pl ON pl.id = p.pelanggan_id
    $where
    AND p.status != 'batal'
    ORDER BY p.tanggal DESC
    LIMIT 100
");
$stmt->execute($params);
$transaksi = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT pr.nama, SUM(d.qty) AS qty_terjual, SUM(d.subtotal) AS total_penjualan
    FROM detail_pesanan d
    JOIN pesanan p ON p.id = d.pesanan_id
    JOIN produk pr ON pr.id = d.produk_id
    $where
    AND p.status != 'batal'
    GROUP BY d.produk_id
    ORDER BY total_penjualan DESC
    LIMIT 50
");
$stmt->execute($params);
$rekap_produk = $stmt->fetchAll();

function statusBadgeClass($status) {
    switch ($status) {
        case 'selesai': return 'status-selesai';
        case 'pos': return 'status-pos';
        case 'booking': return 'status-booking';
        default: return '';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Keuangan | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="background"></div>
<div class="card laporan-card">

<div class="laporan-page">

<div class="laporan-header">
<img src="assets/new-logo.png" alt="Logo" class="logo">
<h1 class="laporan-title">Laporan Keuangan</h1>
<p class="laporan-subtitle">Ringkasan pendapatan dan penjualan</p>
</div>

<div class="laporan-body">

<div class="laporan-filter">
<div class="laporan-filter-label"><i class="fas fa-filter"></i> Filter Periode</div>
<form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
<input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
<div class="form-group">
<label for="filter">Periode</label>
<select name="filter" id="filter" onchange="this.form.submit()">
<option value="hari_ini" <?= $filter === 'hari_ini' ? 'selected' : '' ?>>Hari ini</option>
<option value="minggu_ini" <?= $filter === 'minggu_ini' ? 'selected' : '' ?>>Minggu ini</option>
<option value="bulan_ini" <?= $filter === 'bulan_ini' ? 'selected' : '' ?>>Bulan ini</option>
<option value="rentang" <?= $filter === 'rentang' ? 'selected' : '' ?>>Rentang tanggal</option>
<option value="semua" <?= $filter === 'semua' ? 'selected' : '' ?>>Semua waktu</option>
</select>
</div>
<?php if ($filter === 'rentang'): ?>
<div class="form-group">
<label for="tanggal_mulai">Dari</label>
<input type="date" name="tanggal_mulai" id="tanggal_mulai" value="<?= htmlspecialchars($tanggal_mulai) ?>" required>
</div>
<div class="form-group">
<label for="tanggal_akhir">Sampai</label>
<input type="date" name="tanggal_akhir" id="tanggal_akhir" value="<?= htmlspecialchars($tanggal_akhir) ?>" required>
</div>
<?php endif; ?>
<button type="submit" class="btn-pesan">Tampilkan</button>
</form>
</div>

<div class="laporan-stats">
<div class="laporan-stat-box stat-pendapatan">
<p class="laporan-stat-label">Total Pendapatan</p>
<p class="laporan-stat-value">Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></p>
</div>
<div class="laporan-stat-box stat-uang">
<p class="laporan-stat-label">Total Uang Masuk</p>
<p class="laporan-stat-value">Rp <?= number_format($totalUangMasuk, 0, ',', '.') ?></p>
</div>
<div class="laporan-stat-box stat-transaksi">
<p class="laporan-stat-label">Jumlah Transaksi</p>
<p class="laporan-stat-value"><?= $totalTransaksi ?></p>
</div>
<div class="laporan-stat-box stat-produk">
<p class="laporan-stat-label">Produk Terjual</p>
<p class="laporan-stat-value"><?= $totalProdukTerjual ?></p>
</div>
</div>

<div class="laporan-period-badge">
<em>Periode: <?= htmlspecialchars(ucwords(str_replace('_', ' ', $filter))) ?></em>
</div>

<div class="laporan-section-card">
<h2><i class="fas fa-chart-bar"></i> Rekap Produk Terjual</h2>
<?php if (empty($rekap_produk)): ?>
<p class="laporan-kosong">Belum ada produk terjual pada periode ini.</p>
<?php else: ?>
<div class="laporan-table-wrapper">
<table class="laporan-table">
<thead>
<tr>
<th>Produk</th>
<th class="text-center">Qty Terjual</th>
<th class="text-right">Total Penjualan</th>
</tr>
</thead>
<tbody>
<?php foreach ($rekap_produk as $rp): ?>
<tr>
<td><?= htmlspecialchars($rp['nama']) ?></td>
<td class="text-center"><?= $rp['qty_terjual'] ?></td>
<td class="text-right">Rp <?= number_format($rp['total_penjualan'], 0, ',', '.') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>

<div class="laporan-section-card">
<h2><i class="fas fa-list"></i> Daftar Transaksi</h2>
<?php if (empty($transaksi)): ?>
<p class="laporan-kosong">Belum ada transaksi pada periode ini.</p>
<?php else: ?>
<div class="laporan-table-wrapper">
<table class="laporan-table">
<thead>
<tr>
<th>No</th>
<th>Tanggal</th>
<th>Jenis</th>
<th>Pelanggan</th>
<th class="text-right">Total</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php $no = 1; foreach ($transaksi as $t): ?>
<tr>
<td><?= $no++ ?></td>
<td><?= htmlspecialchars($t['tanggal']) ?></td>
<td>
<?php
$status = $t['status'];
$label = '';
switch ($status) {
    case 'selesai': $label = 'Pesanan'; break;
    case 'pos': $label = 'POS'; break;
    case 'booking': $label = 'Booking'; break;
    default: $label = ucfirst($status); break;
}
echo htmlspecialchars($label);
?>
</td>
<td><?= htmlspecialchars($t['pelanggan']) ?></td>
<td class="text-right">Rp <?= number_format($t['total'], 0, ',', '.') ?></td>
<td><span class="status-badge <?= statusBadgeClass($status) ?>"><?= htmlspecialchars($label) ?></span></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>

<div class="laporan-keterangan">
<strong>Keterangan:</strong> Laporan ini menggunakan data transaksi yang tersimpan di database.
Pendapatan dihitung dari transaksi dengan status <em>'selesai'</em> dan <em>'pos'</em>.
Uang masuk mencakup pembayaran POS dan DP Booking.
Data laba rugi, HPP, dan biaya operasional tidak tersedia karena data biaya belum dimasukkan.
</div>

</div>

<div class="subnav">
<a href="inventory.php">Inventory</a> &middot;
<a href="katalog.php">Katalog</a>
</div>
<footer>© 2026 Rengginang Merak</footer>
</div>
<script src="script.js"></script>
</body>
</html>
