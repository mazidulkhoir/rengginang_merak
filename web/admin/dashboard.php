<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

$judul        = 'Dashboard';
$halaman_aktif = 'dashboard.php';

$pesan = admin_ambil_pesan();

// Koneksi database diperlukan untuk statistik.
require_once __DIR__ . '/../config/koneksi.php';

$toko_aktif     = 0;
$stok_habis     = 0;
$stok_menipis   = 0;
$dist_count     = 0;
$dist_qty       = 0;
$pj_count       = 0;
$omzet_bersih   = 0.0;
$rt_menunggu    = 0;
$stok_rendah    = [];
$aktivitas      = [];
$db_error       = '';

try {
    $stok_rendah = $pdo->query(
        "SELECT id, nama, stok FROM produk WHERE aktif = 1 AND stok <= 5 ORDER BY stok ASC, nama ASC LIMIT 10"
    )->fetchAll();

    $total_produk = (int) $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif = 1")->fetchColumn();
    $stok_habis   = (int) $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif = 1 AND stok = 0")->fetchColumn();
    $stok_menipis = (int) $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif = 1 AND stok > 0 AND stok <= 5")->fetchColumn();

    $stmt = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM toko WHERE aktif = 1) AS toko_aktif,
            (SELECT COUNT(*) FROM distribusi WHERE status = 'dicatat') AS dist_count,
            (SELECT COALESCE(SUM(qty), 0) FROM distribusi WHERE status = 'dicatat') AS dist_qty,
            (SELECT COUNT(*) FROM penjualan_toko WHERE status = 'diverifikasi') AS pj_count,
            (SELECT COALESCE(SUM(subtotal), 0.0) FROM penjualan_toko WHERE status = 'diverifikasi') AS omzet_bruto,
            (SELECT COALESCE(SUM(nilai_potongan), 0.0) FROM retur_toko WHERE status = 'diverifikasi' AND jenis = 'penjualan') AS potongan,
            (SELECT COUNT(*) FROM retur_toko WHERE status = 'tercatat') AS rt_menunggu"
    );
    $s             = $stmt->fetch() ?: [];
    $toko_aktif    = (int) ($s['toko_aktif'] ?? 0);
    $dist_count    = (int) ($s['dist_count'] ?? 0);
    $dist_qty      = (int) ($s['dist_qty'] ?? 0);
    $pj_count      = (int) ($s['pj_count'] ?? 0);
    $omzet_bersih  = (float) ($s['omzet_bruto'] ?? 0.0) - (float) ($s['potongan'] ?? 0.0);
    $rt_menunggu   = (int) ($s['rt_menunggu'] ?? 0);

    // Aktivitas terbaru: gabungan laporan resmi (bukan dummy), urut tanggal & waktu.
    // Aktivitas terbaru: 6 baris terbaru dari setiap tabel, lalu diurutkan.
    $sumber_sql = [
        'Distribusi' => "SELECT d.no_transaksi, d.tanggal, d.status, d.qty AS jumlah,
                t.nama AS toko_nama, 'Restock' AS aktivitas, 'fa-truck' AS ikon, d.created_at
             FROM distribusi d JOIN toko t ON t.id = d.toko_id
             ORDER BY d.id DESC LIMIT 6",
        'Penjualan' => "SELECT p.no_transaksi, p.tanggal, p.status, p.qty_terjual AS jumlah,
                t.nama AS toko_nama, 'Laporan Penjualan' AS aktivitas, 'fa-receipt' AS ikon, p.created_at
             FROM penjualan_toko p JOIN toko t ON t.id = p.toko_id
             ORDER BY p.id DESC LIMIT 6",
        'Retur' => "SELECT r.no_transaksi, r.tanggal, r.status, r.qty AS jumlah,
                t.nama AS toko_nama, CONCAT('Retur ', r.jenis) AS aktivitas, 'fa-rotate-left' AS ikon, r.created_at
             FROM retur_toko r JOIN toko t ON t.id = r.toko_id
             ORDER BY r.id DESC LIMIT 6",
        'Koreksi' => "SELECT k.no_transaksi, k.tanggal, 'dicatat' AS status, k.perubahan AS jumlah,
                t.nama AS toko_nama, 'Koreksi Stok' AS aktivitas, 'fa-pen-to-square' AS ikon, k.created_at
             FROM koreksi_stok_toko k JOIN toko t ON t.id = k.toko_id
             ORDER BY k.id DESC LIMIT 6",
    ];

    foreach ($sumber_sql as $sql_aktif) {
        try {
            foreach ($pdo->query($sql_aktif)->fetchAll() as $row) {
                $aktivitas[] = $row;
            }
        } catch (\Throwable $e) {
            // Tabel jenis ini belum tersedia; lewati sumbernya.
        }
    }

    usort($aktivitas, static function ($a, $b): int {
        return [$b['tanggal'], $b['created_at']] <=> [$a['tanggal'], $a['created_at']];
    });
    $aktivitas = array_slice($aktivitas, 0, 8);
} catch (\Throwable $e) {
    $db_error = 'Data statistik tidak dapat dimuat saat ini.';
    error_log('Kesalahan dashboard: ' . $e->getMessage());
}

require_once __DIR__ . '/partials/header.php';
?>

<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<?php if ($db_error !== ''): ?>
    <div class="admin-alert admin-alert-info"><?= e($db_error) ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="admin-stat teal">
        <p class="label">Toko / Mitra Aktif</p>
        <p class="value"><?= (int) $toko_aktif ?></p>
        <p class="hint">mitra titip jual aktif</p>
    </div>
    <div class="admin-stat teal">
        <p class="label">Distribusi Aktif</p>
        <p class="value"><?= number_format($dist_count, 0, ',', '.') ?></p>
        <p class="hint"><?= number_format($dist_qty, 0, ',', '.') ?> bungkus dalam pengiriman</p>
    </div>
    <div class="admin-stat teal">
        <p class="label">Omzet Bersih Terverifikasi</p>
        <p class="value">Rp<?= number_format((int) round($omzet_bersih), 0, ',', '.') ?></p>
        <p class="hint"><?= number_format($pj_count, 0, ',', '.') ?> laporan penjualan terverifikasi</p>
    </div>
    <div class="admin-stat danger">
        <p class="label">Retur Menunggu Verifikasi</p>
        <p class="value"><?= number_format($rt_menunggu, 0, ',', '.') ?></p>
        <p class="hint">laporan retur belum diverifikasi</p>
    </div>
    <div class="admin-stat <?= $stok_menipis > 0 || $stok_habis > 0 ? 'warn' : 'teal' ?>">
        <p class="label">Stok Produk</p>
        <p class="value"><?= number_format($stok_menipis, 0, ',', '.') ?> / <?= number_format($stok_habis, 0, ',', '.') ?></p>
        <p class="hint">menipis / habis</p>
    </div>
</div>

<div class="admin-card">
    <h2><i class="fas fa-bell"></i> Notifikasi Stok Produk</h2>
    <?php if (empty($stok_rendah)): ?>
        <p class="admin-muted">Tidak ada produk dengan stok menipis saat ini.</p>
    <?php else: ?>
        <div class="admin-table-wrapper" style="margin-top:0;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="text-center">Stok Pusat</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stok_rendah as $p): ?>
                        <tr>
                            <td><?= e($p['nama']) ?></td>
                            <td class="text-center"><?= (int) $p['stok'] ?></td>
                            <td><span class="admin-badge <?= (int) $p['stok'] === 0 ? 'admin-badge-habis' : 'admin-badge-menipis' ?>"><?= (int) $p['stok'] === 0 ? 'Habis' : 'Menipis' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="admin-card">
    <h2><i class="fas fa-clock-rotate-left"></i> Aktivitas Terbaru</h2>
    <?php if (empty($aktivitas)): ?>
        <p class="admin-muted">Belum ada transaksi. Aktivitas distribusi, penjualan, retur, dan koreksi tampil di sini.</p>
    <?php else: ?>
        <div class="admin-table-wrapper" style="margin-top:0;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Aktivitas</th>
                        <th>No. Transaksi</th>
                        <th>Toko</th>
                        <th class="text-center">Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aktivitas as $a): ?>
                        <tr>
                            <td><?= e(date('d-m-Y', strtotime((string) $a['tanggal']))) ?></td>
                            <td><i class="fas <?= e($a['ikon']) ?>"></i> <?= e($a['aktivitas']) ?></td>
                            <td><strong><?= e($a['no_transaksi']) ?></strong></td>
                            <td><?= e($a['toko_nama']) ?></td>
                            <td class="text-center"><?= (int) $a['jumlah'] ?></td>
                            <td>
                                <?php $st = (string) $a['status']; $bad = $st === 'diverifikasi' ? 'ok' : ($st === 'tercatat' ? 'info' : 'habis'); ?>
                                <span class="admin-badge admin-badge-<?= $bad ?>"><?= e(ucfirst($st)) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="admin-card">
    <h2><i class="fas fa-layer-group"></i> Fitur dalam Pengembangan</h2>
    <p class="admin-muted">
        Modul berikut disiapkan pada tahap implementasi berikutnya dan belum aktif:
    </p>
    <ul class="admin-muted">
        <li>Distribusi terpusat.</li>
        <li>Tagihan toko, pembayaran, dan piutang mitra.</li>
        <li>Pencatatan keuangan bulanan.</li>
    </ul>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
