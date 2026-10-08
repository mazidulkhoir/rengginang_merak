<?php
require_once __DIR__ . '/config/koneksi.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $aksi = $_POST['action'];

        if ($aksi === 'tambah') {
            $nama = trim($_POST['nama'] ?? '');
            $satuan = trim($_POST['satuan'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            if (empty($nama) || empty($satuan)) {
                $message = 'Nama dan satuan wajib diisi.';
                $message_type = 'error';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("INSERT INTO bahan_baku (nama, satuan, stok, deskripsi) VALUES (?, ?, 0, ?)");
                    $stmt->execute([$nama, $satuan, $deskripsi]);
                    $pdo->commit();
                    $message = 'Bahan baku berhasil ditambahkan.';
                    $message_type = 'success';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = 'Gagal menambahkan bahan baku.';
                    $message_type = 'error';
                }
            }
        } elseif ($aksi === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $satuan = trim($_POST['satuan'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            if (empty($nama) || empty($satuan)) {
                $message = 'Nama dan satuan wajib diisi.';
                $message_type = 'error';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("UPDATE bahan_baku SET nama = ?, satuan = ?, deskripsi = ? WHERE id = ?");
                    $stmt->execute([$nama, $satuan, $deskripsi, $id]);
                    $pdo->commit();
                    $message = 'Bahan baku berhasil diperbarui.';
                    $message_type = 'success';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = 'Gagal memperbarui bahan baku.';
                    $message_type = 'error';
                }
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("DELETE FROM detail_bahan_baku_produk WHERE bahan_baku_id = ?");
                $stmt->execute([$id]);
                $stmt = $pdo->prepare("DELETE FROM bahan_baku WHERE id = ?");
                $stmt->execute([$id]);
                $pdo->commit();
                $message = 'Bahan baku berhasil dihapus.';
                $message_type = 'success';
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = 'Gagal menghapus bahan baku.';
                $message_type = 'error';
            }
        } elseif ($aksi === 'stok') {
            $id = (int)($_POST['bahan_baku_id'] ?? 0);
            $jumlah = (float)($_POST['jumlah'] ?? 0);
            $tipe = $_POST['tipe'] ?? '';
            if ($jumlah <= 0) {
                $message = 'Jumlah harus lebih dari 0.';
                $message_type = 'error';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("SELECT id, nama, stok, satuan FROM bahan_baku WHERE id = ?");
                    $stmt->execute([$id]);
                    $bb = $stmt->fetch();
                    if (!$bb) {
                        throw new Exception('Bahan baku tidak ditemukan.');
                    }
                    if ($tipe === 'tambah') {
                        $stok_baru = $bb['stok'] + $jumlah;
                        $stmt = $pdo->prepare("UPDATE bahan_baku SET stok = ? WHERE id = ?");
                        $stmt->execute([$stok_baru, $id]);
                        $keterangan = 'Tambah stok bahan baku: +' . $jumlah . ' ' . $bb['satuan'];
                    } else {
                        if ($bb['stok'] < $jumlah) {
                            throw new Exception('Stok bahan baku tidak mencukupi. Tersedia: ' . $bb['stok'] . ' ' . $bb['satuan']);
                        }
                        $stok_baru = $bb['stok'] - $jumlah;
                        $stmt = $pdo->prepare("UPDATE bahan_baku SET stok = ? WHERE id = ?");
                        $stmt->execute([$stok_baru, $id]);
                        $keterangan = 'Kurang stok bahan baku: -' . $jumlah . ' ' . $bb['satuan'];
                    }
                    $stmt = $pdo->prepare("INSERT INTO stok_log (bahan_baku_id, perubahan, keterangan, referensi_tabel) VALUES (?, ?, ?, 'bahan_baku')");
                    $stmt->execute([$id, ($tipe === 'tambah' ? $jumlah : -$jumlah), $keterangan]);
                    $pdo->commit();
                    $message = 'Stok bahan baku diperbarui.';
                    $message_type = 'success';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = $e->getMessage();
                    $message_type = 'error';
                }
            }
        } elseif ($aksi === 'saving') {
            $produk_id = (int)($_POST['produk_id'] ?? 0);
            $bahan_baku_id = (int)($_POST['bahan_baku_id'] ?? 0);
            $qty = (float)($_POST['qty_dibutuhkan'] ?? 0);
            $satuan = trim($_POST['satuan'] ?? '');
            if ($qty <= 0 || $produk_id <= 0 || $bahan_baku_id <= 0) {
                $message = 'Data relasi tidak lengkap.';
                $message_type = 'error';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM detail_bahan_baku_produk WHERE produk_id = ? AND bahan_baku_id = ?");
                    $stmt->execute([$produk_id, $bahan_baku_id]);
                    $exists = $stmt->fetchColumn();
                    if ($exists > 0) {
                        $stmt = $pdo->prepare("UPDATE detail_bahan_baku_produk SET qty_dibutuhkan = ?, satuan = ? WHERE produk_id = ? AND bahan_baku_id = ?");
                        $stmt->execute([$qty, $satuan, $produk_id, $bahan_baku_id]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO detail_bahan_baku_produk (produk_id, bahan_baku_id, qty_dibutuhkan, satuan) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$produk_id, $bahan_baku_id, $qty, $satuan]);
                    }
                    $pdo->commit();
                    $message = 'Relasi produk-bahan baku berhasil disimpan.';
                    $message_type = 'success';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = 'Gagal menyimpan relasi.';
                    $message_type = 'error';
                }
            }
        }
    }
}

$bahan_baku = $pdo->query("SELECT * FROM bahan_baku WHERE aktif = 1 ORDER BY nama")->fetchAll();
$produk = $pdo->query("SELECT id, nama FROM produk WHERE aktif = 1 ORDER BY nama")->fetchAll();
$relasi = $pdo->query("SELECT dbhp.id, p.nama as produk_nama, bb.nama as bahan_nama, dbhp.qty_dibutuhkan, dbhp.satuan FROM detail_bahan_baku_produk dbhp JOIN produk p ON p.id = dbhp.produk_id JOIN bahan_baku bb ON bb.id = dbhp.bahan_baku_id ORDER BY p.nama")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bahan Baku | Rengginang Merak</title>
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
<h1>Bahan Baku</h1>
<p class="tagline">Kelola bahan baku dan hubungan produk</p>

<?php if ($message): ?>
<div class="inv-message inv-message-<?= $message_type ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<h2>Daftar Bahan Baku</h2>
<table class="inv-table">
<thead>
<tr>
<th>Nama</th>
<th>Satuan</th>
<th>Stok</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php foreach ($bahan_baku as $bb): ?>
<tr>
<td><?= htmlspecialchars($bb['nama']) ?></td>
<td><?= htmlspecialchars($bb['satuan']) ?></td>
<td><?= $bb['stok'] ?></td>
<td>
<?php if ($bb['stok'] == 0): ?>
<span class="badge-habis">Stok habis</span>
<?php elseif ($bb['stok'] <= 5): ?>
<span class="badge-rendah">Stok menipis</span>
<?php else: ?>
<span class="badge-ok">Tersedia</span>
<?php endif; ?>
</td>
<td>
<form method="POST" style="display:inline-flex;gap:5px;align-items:center;">
<input type="hidden" name="bahan_baku_id" value="<?= $bb['id'] ?>">
<input type="hidden" name="tipe" value="tambah">
<input type="number" name="jumlah" value="1" min="1" step="0.5" style="width:70px;padding:5px;border:2px solid #eee;border-radius:8px;text-align:center;">
<button type="submit" name="action" value="stok" class="btn pesan" style="padding:5px 10px;font-size:12px;">+</button>
</form>
<form method="POST" style="display:inline-flex;gap:5px;align-items:center;">
<input type="hidden" name="bahan_baku_id" value="<?= $bb['id'] ?>">
<input type="hidden" name="tipe" value="kurang">
<input type="number" name="jumlah" value="1" min="1" step="0.5" style="width:70px;padding:5px;border:2px solid #eee;border-radius:8px;text-align:center;">
<button type="submit" name="action" value="stok" class="btn katalog" style="padding:5px 10px;font-size:12px;">-</button>
</form>
<form method="POST" style="display:inline;">
<input type="hidden" name="id" value="<?= $bb['id'] ?>">
<input type="hidden" name="action" value="hapus">
<button type="submit" class="hapus-pos" style="padding:5px 10px;font-size:12px;">Hapus</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<h2>Tambah Bahan Baku</h2>
<form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;">
<input type="hidden" name="action" value="tambah">
<input type="text" name="nama" placeholder="Nama" required style="flex:1;min-width:150px;padding:8px;border:2px solid #eee;border-radius:8px;">
<input type="text" name="satuan" placeholder="Satuan" required style="width:80px;padding:8px;border:2px solid #eee;border-radius:8px;">
<input type="text" name="deskripsi" placeholder="Deskripsi" style="flex:1;min-width:150px;padding:8px;border:2px solid #eee;border-radius:8px;">
<button type="submit" class="btn pesan">Tambah</button>
</form>

<h2>Relasi Produk - Bahan Baku</h2>
<form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;">
<input type="hidden" name="action" value="saving">
<select name="produk_id" required style="padding:8px;border:2px solid #eee;border-radius:8px;">
<option value="">Pilih Produk</option>
<?php foreach ($produk as $p): ?>
<option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?></option>
<?php endforeach; ?>
</select>
<select name="bahan_baku_id" required style="padding:8px;border:2px solid #eee;border-radius:8px;">
<option value="">Pilih Bahan Baku</option>
<?php foreach ($bahan_baku as $bb): ?>
<option value="<?= $bb['id'] ?>"><?= htmlspecialchars($bb['nama']) ?></option>
<?php endforeach; ?>
</select>
<input type="number" name="qty_dibutuhkan" placeholder="Qty" min="0.1" step="0.1" required style="width:100px;padding:8px;border:2px solid #eee;border-radius:8px;">
<input type="text" name="satuan" placeholder="Satuan" style="width:80px;padding:8px;border:2px solid #eee;border-radius:8px;">
<button type="submit" class="btn pesan">Simpan</button>
</form>

<h2>Daftar Relasi</h2>
<?php if (empty($relasi)): ?>
<p>Belum ada relasi.</p>
<?php else: ?>
<table class="inv-table">
<thead>
<tr><th>Produk</th><th>Bahan Baku</th><th>Qty</th><th>Satuan</th></tr>
</thead>
<tbody>
<?php foreach ($relasi as $r): ?>
<tr>
<td><?= htmlspecialchars($r['produk_nama']) ?></td>
<td><?= htmlspecialchars($r['bahan_nama']) ?></td>
<td><?= $r['qty_dibutuhkan'] ?></td>
<td><?= htmlspecialchars($r['satuan']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

<div class="subnav">
<a href="inventory.php">Dashboard</a> &middot;
<a href="stok_produk.php">Stok Produk</a> &middot;
<a href="stok_log.php">Histori</a>
</div>
<footer>© 2026 Rengginang Merak</footer>
</div>
<script src="script.js"></script>
</body>
</html>
