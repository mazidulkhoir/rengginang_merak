<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (empty($_SESSION['cart'])) {
    header('Location: keranjang.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

$nama = trim($_POST['nama'] ?? '');
$no_wa = trim($_POST['no_wa'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');
$total = (float)($_POST['total'] ?? 0);

if (empty($nama) || empty($no_wa)) {
    die('Nama dan nomor WhatsApp wajib diisi.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO pelanggan (nama, no_wa, alamat) VALUES (?, ?, ?)");
    $stmt->execute([$nama, $no_wa, $alamat]);
    $pelanggan_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO pesanan (pelanggan_id, tanggal, total, status, catatan) VALUES (?, NOW(), ?, 'baru', ?)");
    $stmt->execute([$pelanggan_id, $total, $catatan]);
    $pesanan_id = $pdo->lastInsertId();

    foreach ($_SESSION['cart'] as $item) {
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

    foreach ($_SESSION['cart'] as $item) {
        $stmt = $pdo->prepare("INSERT INTO detail_pesanan (pesanan_id, produk_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$pesanan_id, $item['id'], $item['qty'], $item['harga'], $item['harga'] * $item['qty']]);

        $stmt = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
        $stmt->execute([$item['qty'], $item['id']]);

        $stmt = $pdo->prepare("INSERT INTO stok_log (produk_id, perubahan, keterangan, referensi_tabel, referensi_id) VALUES (?, ?, ?, 'pesanan', ?)");
        $stmt->execute([$item['id'], -$item['qty'], 'Pemesanan #' . $pesanan_id, $pesanan_id]);
    }

    $pdo->commit();
    $_SESSION['cart'] = [];
    $_SESSION['last_pesanan_id'] = $pesanan_id;

    header('Location: sukses.php');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    die('Gagal memproses pesanan: ' . $e->getMessage());
}
