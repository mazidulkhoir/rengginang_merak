<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

// Jika sudah login, langsung ke dashboard.
if (admin_sudah_masuk()) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$pesan   = admin_ambil_pesan();
$username = '';

// Proses login hanya saat form dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrf     = (string) ($_POST['csrf_token'] ?? '');

    if (!admin_csrf_valid($csrf)) {
        $error = 'Sesi tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            require_once __DIR__ . '/../config/koneksi.php';

            $stmt = $pdo->prepare(
                'SELECT id, username, password_hash, nama FROM admin WHERE username = ? LIMIT 1'
            );
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, (string) $admin['password_hash'])) {
                admin_simpan_sesi($admin);
                $redirect = $_SESSION['admin_redirect'] ?? 'dashboard.php';
                unset($_SESSION['admin_redirect']);
                // Hindari open redirect: hanya izinkan halaman lokal di folder admin.
                $redirect = basename($redirect);
                header('Location: ' . $redirect);
                exit;
            }

            $error = 'Username atau password salah.';
        } catch (\Throwable $e) {
            // Jangan tampilkan detail error ke pengguna.
            $error = 'Sistem sedang tidak dapat terhubung ke database. Pastikan tabel admin sudah disiapkan.';
            error_log('Kesalahan login admin: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk Admin | Rengginang Merak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../style.css">
<link rel="stylesheet" href="admin.css">
</head>
<body class="admin-login-body">
    <div class="admin-login-box">
        <img src="../assets/new-logo.png" alt="Logo Rengginang Merak" class="logo">
        <h1>Masuk Admin</h1>
        <p class="tagline">Rengginang Merak</p>

        <?php if ($error !== ''): ?>
            <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
        <?php elseif ($pesan !== null): ?>
            <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required maxlength="50">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn pesan"><i class="fas fa-right-to-bracket"></i> Masuk</button>
        </form>

        <p class="admin-login-note">Khusus pengguna admin yang berwenang.</p>
    </div>
</body>
</html>
