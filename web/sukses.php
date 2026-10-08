<?php
session_start();
if (!isset($_SESSION['last_pesanan_id'])) {
    header('Location: katalog.php');
    exit;
}
$pesanan_id = $_SESSION['last_pesanan_id'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesanan Berhasil | Rengginang Merak</title>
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
<h1>Pesanan Berhasil!</h1>
<p class="tagline">Rengginang Merak</p>
<div class="pesan-sukses">
<i class="fas fa-check-circle"></i>
<p>Terima kasih atas pesanan Anda!</p>
<p>Nomor Pesanan: <strong>#<?= htmlspecialchars($pesanan_id) ?></strong></p>
<p>Konfirmasi akan kami hubungi melalui WhatsApp.</p>
</div>
<a href="katalog.php" class="btn katalog"><i class="fas fa-shopping-bag"></i> Kembali ke Katalog</a>
<div class="subnav">
<a href="index.php">Beranda</a>
</div>
<footer>
© 2026 Rengginang Merak
</footer>
</div>
<script src="script.js"></script>
</body>
</html>
