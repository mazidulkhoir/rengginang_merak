<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['last_booking_id'])) {
    header('Location: booking.php');
    exit;
}
$pesanan_id = $_SESSION['last_booking_id'];
$stmt = $pdo->prepare("SELECT p.total, p.dp, p.tanggal_kebutuhan, pl.nama FROM pesanan p JOIN pelanggan pl ON pl.id = p.pelanggan_id WHERE p.id = ?");
$stmt->execute([$pesanan_id]);
$booking = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking Berhasil | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="background"></div>
<div class="card">
<img src="assets/new-logo.png" alt="Logo Rengginang Merak" class="logo">
<h1>Booking Berhasil!</h1>
<p class="tagline">Rengginang Merak</p>
<div class="booking-sukses">
<i class="fas fa-check-circle"></i>
<p>Terima kasih atas booking Anda!</p>
<p>Nomor Booking: <strong>#<?= htmlspecialchars($pesanan_id) ?></strong></p>
<?php if ($booking): ?>
<p>Total: Rp <?= number_format($booking['total'], 0, ',', '.') ?></p>
<p>DP (30%): Rp <?= number_format($booking['dp'], 0, ',', '.') ?></p>
<p>Tanggal Kebutuhan: <?= htmlspecialchars($booking['tanggal_kebutuhan']) ?></p>
<p>Nama: <?= htmlspecialchars($booking['nama']) ?></p>
<?php endif; ?>
<p>Konfirmasi akan kami hubungi melalui WhatsApp.</p>
</div>
<a href="booking.php" class="btn katalog"><i class="fas fa-calendar-check"></i> Booking Lagi</a>
<div class="subnav">
<a href="index.php">Beranda</a> &middot;
<a href="katalog.php">Katalog</a>
</div>
<footer>
© 2026 Rengginang Merak
</footer>
</div>
<script src="script.js"></script>
</body>
</html>
