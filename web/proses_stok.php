<?php
require_once __DIR__ . '/config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: stok_produk.php');
    exit;
}

$produk_id = (int)($_POST['produk_id'] ?? 0);
$jumlah = (int)($_POST['jumlah'] ?? 0);
$aksi = $_POST['action'] ?? '';

if ($produk_id <= 0 || $jumlah <= 0) {
    die('Data tidak valid.');
}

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
        $perubahan = $jumlah;
        $keterangan = 'Tambah stok manual: +' . $jumlah;
    } elseif ($aksi === 'kurang') {
        if ($produk['stok'] < $jumlah) {
            throw new Exception('Stok tidak mencukupi. Tersedia: ' . $produk['stok']);
        }
        $stok_baru = $produk['stok'] - $jumlah;
        $stmt = $pdo->prepare("UPDATE produk SET stok = ? WHERE id = ?");
        $stmt->execute([$stok_baru, $produk_id]);
        $perubahan = -$jumlah;
        $keterangan = 'Kurang stok manual: -' . $jumlah;
    } else {
        throw new Exception('Aksi tidak valid.');
    }

    $stmt = $pdo->prepare("INSERT INTO stok_log (produk_id, perubahan, keterangan, referensi_tabel) VALUES (?, ?, ?, 'penyesuaian')");
    $stmt->execute([$produk_id, $perubahan, $keterangan]);

    $pdo->commit();
    header('Location: stok_produk.php');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    die('Gagal: ' . $e->getMessage());
}
