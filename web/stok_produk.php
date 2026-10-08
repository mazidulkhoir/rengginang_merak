<?php
require_once __DIR__ . '/config/koneksi.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['produk_id'])) {
        $produk_id = (int)$_POST['produk_id'];
        $aksi = $_POST['action'];
        $jumlah = (int)($_POST['jumlah'] ?? 0);

        if ($jumlah <= 0) {
            $message = 'Jumlah harus lebih dari 0.';
            $message_type = 'error';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("SELECT id, nama, stok FROM produk WHERE id = ? AND aktif = 1");
                $stmt->execute([$produk_id]);
                $produk = $stmt->fetch();

                if (!$produk) {
                    throw new Exception('Produk tidak ditemukan.');
                }

                if ($aksi === 'tambah') {
                    $stok_baru = $produk['stok'] + $jumlah;
                    $stmt = $pdo->prepare("UPDATE produk SET stok = ? WHERE id = ?");
                    $stmt->execute([$stok_baru, $produk_id]);
                    $keterangan = 'Tambah stok manual: +' . $jumlah;
                } elseif ($aksi === 'kurang') {
                    if ($produk['stok'] < $jumlah) {
                        throw new Exception('Stok tidak mencukupi. Tersedia: ' . $produk['stok']);
                    }
                    $stok_baru = $produk['stok'] - $jumlah;
                    $stmt = $pdo->prepare("UPDATE produk SET stok = ? WHERE id = ?");
                    $stmt->execute([$stok_baru, $produk_id]);
                    $keterangan = 'Kurang stok manual: -' . $jumlah;
                } else {
                    throw new Exception('Aksi tidak valid.');
                }

                $stmt = $pdo->prepare("INSERT INTO stok_log (produk_id, perubahan, keterangan, referensi_tabel) VALUES (?, ?, ?, 'penyesuaian')");
                $stmt->execute([$produk_id, ($aksi === 'tambah' ? $jumlah : -$jumlah), $keterangan]);

                $pdo->commit();
                $message = 'Stok berhasil diperbarui.';
                $message_type = 'success';
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

$produk = $pdo->query("SELECT p.id, p.nama, p.stok, k.nama AS kategori FROM produk p JOIN kategori k ON k.id = p.kategori_id WHERE p.aktif = 1 ORDER BY k.nama, p.nama")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stok Produk | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="background"></div>
<div class="card" style="max-width:800px;">
<img src="assets/new-logo.png" alt="Logo" class="logo">
<h1>Stok Produk</h1>
<p class="tagline">Kelola stok produk</p>

<?php if ($message): ?>
<div class="inv-message inv-message-<?= $message_type ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<table class="inv-table">
<thead>
<tr>
<th>Produk</th>
<th>Kategori</th>
<th>Stok</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php foreach ($produk as $p): ?>
<tr>
<td><?= htmlspecialchars($p['nama']) ?></td>
<td><?= htmlspecialchars($p['kategori']) ?></td>
<td><?= $p['stok'] ?></td>
<td>
<?php if ($p['stok'] == 0): ?>
<span class="badge-habis">Stok habis</span>
<?php elseif ($p['stok'] <= 5): ?>
<span class="badge-rendah">Stok menipis</span>
<?php else: ?>
<span class="badge-ok">Tersedia</span>
<?php endif; ?>
</td>
<td>
<form method="POST" style="display:inline-flex;gap:5px;align-items:center;">
<input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
<input type="number" name="jumlah" value="1" min="1" style="width:60px;padding:5px;border:2px solid #eee;border-radius:8px;text-align:center;">
<button type="submit" name="action" value="tambah" class="btn pesan" style="padding:5px 10px;font-size:12px;">+</button>
<button type="submit" name="action" value="kurang" class="btn katalog" style="padding:5px 10px;font-size:12px;">-</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<div class="subnav">
<a href="inventory.php">Dashboard</a> &middot;
<a href="bahan_baku.php">Bahan Baku</a> &middot;
<a href="stok_log.php">Histori</a>
</div>
<footer>© 2026 Rengginang Merak</footer>
</div>
<script src="script.js"></script>
</body>
</html>
