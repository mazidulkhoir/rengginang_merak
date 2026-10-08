<?php
// Koneksi PDO ke MySQL — dipakai semua halaman .php
// Cara pakai: require_once __DIR__ . '/config/koneksi.php';  -> variabel $pdo tersedia
//
// Nilai diambil dari environment variable bila tersedia,
// jika tidak ada memakai konfigurasi lokal XAMPP sebagai fallback.
// Setup di hosting: set DB_HOST, DB_NAME, DB_USER, DB_PASS di panel hosting.

$config_lokal = [
    'DB_HOST'    => 'localhost',
    'DB_NAME'    => 'kmbybxuj_rengginang',
    'DB_USER'    => 'kmbybxuj_rengginang',
    'DB_PASS'    => 'vu2NXcd9q9fyNdTKuuX4',
    'DB_CHARSET' => 'utf8mb4',
];

function ambil_konfigurasi_db($nama, $fallback)
{
    $nilai = getenv($nama);
    if ($nilai !== false && $nilai !== '') {
        return $nilai;
    }
    return $fallback;
}

$DB_HOST    = ambil_konfigurasi_db('DB_HOST', $config_lokal['DB_HOST']);
$DB_NAME    = ambil_konfigurasi_db('DB_NAME', $config_lokal['DB_NAME']);
$DB_USER    = ambil_konfigurasi_db('DB_USER', $config_lokal['DB_USER']);
$DB_PASS    = ambil_konfigurasi_db('DB_PASS', $config_lokal['DB_PASS']);
$DB_CHARSET = ambil_konfigurasi_db('DB_CHARSET', $config_lokal['DB_CHARSET']);

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // Tampilkan pesan jelas saat database belum nyala / credential salah (bukti pakai DB beneran)
    http_response_code(500);
    die(
        '<h3>Koneksi database gagal.</h3>' .
        '<p>Periksa konfigurasi koneksi database pada <code>config/koneksi.php</code>, ' .
        'pastikan server database aktif dan database <b>' . htmlspecialchars($DB_NAME) . '</b> sudah di-import dari <code>database.sql</code>.</p>' .
        '<p>Detail: ' . htmlspecialchars($e->getMessage()) . '</p>'
    );
}
