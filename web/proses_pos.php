<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (empty($_SESSION['pos_cart'])) {
    header('Location: pos.php');
    exit;
}

$pembayaran = (float)($_POST['pembayaran'] ?? 0);

$total = 0;
foreach ($_SESSION['pos_cart'] as $item) {
    $total += $item['harga'] * $item['qty'];
}

if ($pembayaran < $total) {
    die('Uang pembayaran kurang dari total. Kekurangan: Rp ' . number_format($total - $pembayaran, 0, ',', '.'));
}

$kembalian = $pembayaran - $total;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO pelanggan (nama, no_wa, alamat) VALUES (?, ?, ?)");
    $stmt->execute(['Pelanggan Walk-in', '', '']);
    $pelanggan_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO pesanan (pelanggan_id, tanggal, total, pembayaran, kembalian, dp, status) VALUES (?, NOW(), ?, ?, ?, 0, 'pos')");
    $stmt->execute([$pelanggan_id, $total, $pembayaran, $kembalian]);
    $pesanan_id = $pdo->lastInsertId();

    foreach ($_SESSION['pos_cart'] as $item) {
        $stmt = $pdo->prepare("SELECT id, nama, stok FROM produk WHERE id = ? AND aktif = 1");
        $stmt->execute([$item['id']]);
        $produk = $stmt->fetch();

        if (!$produk) {
            throw new Exception('Produk tidak ditemukan.');
        }
        if ($produk['stok'] < $item['qty']) {
            throw new Exception('Stok tidak mencukupi untuk ' . htmlspecialchars($produk['nama']) . '. Tersedia: ' . $produk['stok']);
        }
    }

    foreach ($_SESSION['pos_cart'] as $item) {
        $stmt = $pdo->prepare("INSERT INTO detail_pesanan (pesanan_id, produk_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$pesanan_id, $item['id'], $item['qty'], $item['harga'], $item['harga'] * $item['qty']]);

        $stmt = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
        $stmt->execute([$item['qty'], $item['id']]);

        $stmt = $pdo->prepare("INSERT INTO stok_log (produk_id, perubahan, keterangan, referensi_tabel, referensi_id) VALUES (?, ?, ?, 'pos', ?)");
        $stmt->execute([$item['id'], -$item['qty'], 'POS #' . $pesanan_id, $pesanan_id]);
    }

    $pdo->commit();
    $_SESSION['pos_cart'] = [];
    $_SESSION['last_pos_id'] = $pesanan_id;

    header('Location: struk.php');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    die('Gagal memproses transaksi POS: ' . $e->getMessage());
}
