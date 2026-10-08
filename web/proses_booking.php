<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Location: booking.php');
    exit;
}

$produk_id = (int)($_GET['produk_id'] ?? 0);
$qty = (int)($_GET['qty'] ?? 1);
$tanggal_kebutuhan = $_GET['tanggal'] ?? '';

if ($produk_id <= 0 || $qty <= 0 || empty($tanggal_kebutuhan)) {
    die('Data booking tidak lengkap.');
}

$stmt = $pdo->prepare("SELECT id, nama, harga, stok FROM produk WHERE id = ? AND aktif = 1");
$stmt->execute([$produk_id]);
$produk = $stmt->fetch();

if (!$produk) {
    die('Produk tidak ditemukan.');
}

$total = (float)$produk['harga'] * $qty;
$dp = $total * 0.3;
$nama = $_SESSION['nama'] ?? 'Pelanggan';
$no_wa = $_SESSION['no_wa'] ?? '';
$alamat = $_SESSION['alamat'] ?? '';

try {
    $pdo->beginTransaction();

    if ($produk['stok'] < $qty) {
        throw new Exception('Stok tidak mencukupi untuk ' . htmlspecialchars($produk['nama']) . '. Tersedia: ' . $produk['stok']);
    }

    $stmt = $pdo->prepare("INSERT INTO pelanggan (nama, no_wa, alamat) VALUES (?, ?, ?)");
    $stmt->execute([$nama, $no_wa, $alamat]);
    $pelanggan_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO pesanan (pelanggan_id, tanggal, tanggal_kebutuhan, total, dp, status) VALUES (?, NOW(), ?, ?, ?, 'booking')");
    $stmt->execute([$pelanggan_id, $tanggal_kebutuhan, $total, $dp]);
    $pesanan_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO detail_pesanan (pesanan_id, produk_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$pesanan_id, $produk_id, $qty, $produk['harga'], $total]);

    $stmt = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
    $stmt->execute([$qty, $produk_id]);

    $stmt = $pdo->prepare("INSERT INTO stok_log (produk_id, perubahan, keterangan, referensi_tabel, referensi_id) VALUES (?, ?, ?, 'booking', ?)");
    $stmt->execute([$produk_id, -$qty, 'Booking #' . $pesanan_id, $pesanan_id]);

    $pdo->commit();
    $_SESSION['last_booking_id'] = $pesanan_id;

    header('Location: sukses_booking.php');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    die('Gagal memproses booking: ' . $e->getMessage());
}
