<?php
declare(strict_types=1);

/**
 * Helper autentikasi admin untuk sistem Rengginang Merak.
 *
 * File ini tidak mengandung password atau kredensial.
 * Password disimpan sebagai hash di tabel `admin` (lihat database/schema_admin.sql).
 */

admin_mulai_sesi();

/**
 * Apakah admin sudah login?
 */
function admin_sudah_masuk(): bool
{
    return isset($_SESSION['admin_id']) && (int) $_SESSION['admin_id'] > 0;
}

/**
 * Redirect ke halaman login jika belum login.
 */
function admin_wajib_masuk(): void
{
    if (!admin_sudah_masuk()) {
        $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: login.php');
        exit;
    }
}

/**
 * Simpan data admin ke session setelah login berhasil.
 */
function admin_simpan_sesi(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']       = (int) $admin['id'];
    $_SESSION['admin_username'] = (string) $admin['username'];
    $_SESSION['admin_nama']     = (string) $admin['nama'];
}

/**
 * Mulai session dengan pengaturan aman bila belum aktif.
 */
function admin_mulai_sesi(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('RMAdminSession');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Hapus seluruh session admin (logout).
 * Opsional: sisipkan pesan sementara yang akan tersedia di login berikutnya.
 */
function admin_keluar(?array $pesan = null): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    if ($pesan !== null) {
        admin_mulai_sesi();
        admin_set_pesan((string) $pesan['tipe'], (string) $pesan['pesan']);
    }
}

/**
 * Buat token CSRF sekali per session.
 */
function admin_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

/**
 * Validasi token CSRF dari form.
 */
function admin_csrf_valid(?string $token): bool
{
    return !empty($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

/**
 * Simpan pesan sementara (flash) untuk ditampilkan sekali.
 */
function admin_set_pesan(string $tipe, string $pesan): void
{
    $_SESSION['admin_pesan'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/**
 * Ambil dan hapus pesan sementara.
 */
function admin_ambil_pesan(): ?array
{
    if (isset($_SESSION['admin_pesan'])) {
        $pesan = $_SESSION['admin_pesan'];
        unset($_SESSION['admin_pesan']);
        return $pesan;
    }
    return null;
}

/**
 * Escape output HTML dengan aman.
 */
function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
