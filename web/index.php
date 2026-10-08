<?php
$qr_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/katalog.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rengginang Merak | Enak • Gurih • Renyah</title>
<meta name="description" content="Rengginang Cap Burung Merak. Pesan via WhatsApp, lihat lokasi toko, dan kunjungi TikTok Shop.">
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
<h1>Rengginang Merak</h1>
<p class="tagline">
Enak • Gurih • Renyah
</p>
<div class="profil">
<h2>Tentang Kami</h2>
<p>Rengginang Merak adalah usaha produksi rengginang khas Pekalongan. Dibuat dari bahan-bahan pilihan dengan proses tradisional, menghasilkan rasa gurih dan renyah yang autentik. Tersedia dalam rasa original, terasi, dan balado.</p>
</div>
<div class="qr-section">
<p class="qr-label">Scan QR untuk membuka Katalog</p>
<div id="qrcode"></div>
<script src="assets/qrcode.min.js"></script>
<script>
var qr = new QRCode(document.getElementById("qrcode"), {
    text: "<?php echo htmlspecialchars($qr_url); ?>",
    width: 200,
    height: 200,
    colorDark: "#000000",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.H
});
</script>
</div>
<a href="https://wa.me/6287890844709" target="_blank" rel="noopener" class="btn whatsapp">
<i class="fa-brands fa-whatsapp"></i>
<span>Pesan via WhatsApp</span>
</a>
<a href="https://maps.app.goo.gl/HHf6crTfJcsDYBdd8" target="_blank" rel="noopener" class="btn maps">
<i class="fa-solid fa-location-dot"></i>
<span>Lihat Lokasi</span>
</a>
<a href="https://instagram.com/rengginang.merak" class="btn instagram" target="_blank" rel="noopener">
<i class="fab fa-instagram"></i>
<span>Instagram</span>
</a>
<a href="https://www.tiktok.com/@rengginang_merak" target="_blank" rel="noopener" class="btn tiktok">
<i class="fa-brands fa-tiktok"></i>
<span>TikTok Shop</span>
</a>
<a href="katalog.php" class="btn katalog">
<i class="fas fa-shopping-bag"></i>
<span>Lihat Katalog Produk</span>
</a>
<div class="info">
📍 Wonopringgo, Pekalongan
</div>
<div class="subnav">
<a href="katalog.php">Katalog</a> &middot;
<a href="keranjang.php">Keranjang</a> &middot;
<a href="pos.php">POS</a> &middot;
<a href="inventory.php">Inventory</a> &middot;
<a href="laporan.php">Laporan</a>
</div>
<footer>
© 2026 Rengginang Merak
</footer>
</div>
<script src="script.js"></script>
</body>
</html>
