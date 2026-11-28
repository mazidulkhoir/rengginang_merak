<?php
declare(strict_types=1);

/**
 * Laporan Bulanan — Tahap D, diperluas Tahap G1.
 * Agregat per toko dari distribusi, penjualan_toko (diverifikasi),
 * retur_toko (diverifikasi), dan pembayaran_toko (tercatat).
 * Basis tanggal: penjualan/retur → tanggal laporan; pembayaran → tanggal pembayaran.
 * Distribusi barang tidak pernah dihitung sebagai penjualan.
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

require_once __DIR__ . '/piutang.php';

require_once __DIR__ . '/db.php';

$judul         = 'Laporan Bulanan';
$halaman_aktif = 'laporan.php';

$bulan_ini  = (int) date('n');
$tahun_ini  = (int) date('Y');
$bulan      = isset($_GET['bulan']) ? (int) $_GET['bulan'] : $bulan_ini;
$tahun      = isset($_GET['tahun']) ? (int) $_GET['tahun'] : $tahun_ini;

if ($bulan < 1 || $bulan > 12) {
    $bulan = $bulan_ini;
}
if ($tahun < 2000 || $tahun > 2100) {
    $tahun = $tahun_ini;
}

$nama_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$bulan_label = $nama_bulan[$bulan];
$periode_label = 'Periode: ' . $bulan_label . ' ' . $tahun;

$mulai  = sprintf('%04d-%02d-01', $tahun, $bulan);
$akhir  = date('Y-m-t', strtotime($mulai));

$pesan  = admin_ambil_pesan();
$ringkas      = [
    'dist_qty' => 0, 'dist_count' => 0,
    'pj_count' => 0, 'pj_qty' => 0, 'omzet_kotor' => 0.0,
    'potongan' => 0.0, 'rp_count' => 0, 'rs_count' => 0, 'rs_qty' => 0,
    'pb_count' => 0, 'pb_total' => 0.0,
];
$rows         = [];
$db_error     = '';

try {
    // ---------- Ringkasan seluruh toko ----------
    // Setiap metrik dihitung dengan query aggregate terpisah: tidak ada JOIN
    // antartabel yang bisa menggandakan baris.
    $stmt = $pdo->prepare(
        'SELECT
            (SELECT COUNT(*) FROM distribusi d
              WHERE d.status = \'dicatat\' AND d.tanggal >= ? AND d.tanggal <= ?) AS dist_count,
            (SELECT COALESCE(SUM(d.qty), 0) FROM distribusi d
              WHERE d.status = \'dicatat\' AND d.tanggal >= ? AND d.tanggal <= ?) AS dist_qty,
            (SELECT COUNT(*) FROM penjualan_toko p
              WHERE p.status = \'diverifikasi\' AND p.tanggal >= ? AND p.tanggal <= ?) AS pj_count,
            (SELECT COALESCE(SUM(p.qty_terjual), 0) FROM penjualan_toko p
              WHERE p.status = \'diverifikasi\' AND p.tanggal >= ? AND p.tanggal <= ?) AS pj_qty,
            (SELECT COALESCE(SUM(p.subtotal), 0.0) FROM penjualan_toko p
              WHERE p.status = \'diverifikasi\' AND p.tanggal >= ? AND p.tanggal <= ?) AS omzet_kotor,
            (SELECT COALESCE(SUM(r.nilai_potongan), 0.0) FROM retur_toko r
              WHERE r.status = \'diverifikasi\' AND r.jenis = \'penjualan\'
                AND r.tanggal >= ? AND r.tanggal <= ?) AS potongan,
            (SELECT COUNT(*) FROM retur_toko r
              WHERE r.status = \'diverifikasi\' AND r.jenis = \'penjualan\'
                AND r.tanggal >= ? AND r.tanggal <= ?) AS rp_count,
            (SELECT COUNT(*) FROM retur_toko r
              WHERE r.status = \'diverifikasi\' AND r.jenis = \'stok\'
                AND r.tanggal >= ? AND r.tanggal <= ?) AS rs_count,
            (SELECT COALESCE(SUM(r.qty), 0) FROM retur_toko r
              WHERE r.status = \'diverifikasi\' AND r.jenis = \'stok\'
                AND r.tanggal >= ? AND r.tanggal <= ?) AS rs_qty,
             (SELECT COUNT(*) FROM pembayaran_toko b
              WHERE b.status = \'tercatat\' AND b.tanggal >= ? AND b.tanggal <= ?) AS pb_count,
             (SELECT COALESCE(SUM(b.jumlah), 0.0) FROM pembayaran_toko b
              WHERE b.status = \'tercatat\' AND b.tanggal >= ? AND b.tanggal <= ?) AS pb_total'
    );
    $stmt->execute([$mulai, $akhir, $mulai, $akhir, $mulai, $akhir, $mulai, $akhir,
                    $mulai, $akhir, $mulai, $akhir, $mulai, $akhir, $mulai, $akhir, $mulai, $akhir,
                    $mulai, $akhir, $mulai, $akhir]);
    $ringkas = $stmt->fetch() ?: $ringkas;

    // ---------- Rincian per toko ----------
    // Masing-masing metrik dari subquery GROUP BY toko_id → LEFT JOIN 1:1 ke toko.
    $stmt = $pdo->prepare(
        'SELECT t.id, t.nama, t.aktif,
                COALESCE(d.qty, 0) AS dist_qty,
                COALESCE(d.jml, 0) AS dist_count,
                COALESCE(p.qty, 0) AS pj_qty,
                COALESCE(p.jml, 0) AS pj_count,
                COALESCE(p.omzet, 0.0) AS omzet_kotor,
                COALESCE(rp.pot, 0.0) AS potongan,
                COALESCE(rp.jml, 0) AS rp_count,
                COALESCE(rs.jml, 0) AS rs_count,
                COALESCE(rs.qty, 0) AS rs_qty
            FROM toko t
            LEFT JOIN (
                SELECT toko_id, SUM(qty) AS qty, COUNT(*) AS jml
                FROM distribusi
                WHERE status = \'dicatat\' AND tanggal >= ? AND tanggal <= ?
                GROUP BY toko_id
            ) d ON d.toko_id = t.id
            LEFT JOIN (
                SELECT toko_id, SUM(qty_terjual) AS qty, COUNT(*) AS jml, SUM(subtotal) AS omzet
                FROM penjualan_toko
                WHERE status = \'diverifikasi\' AND tanggal >= ? AND tanggal <= ?
                GROUP BY toko_id
            ) p ON p.toko_id = t.id
            LEFT JOIN (
                SELECT toko_id, SUM(nilai_potongan) AS pot, COUNT(*) AS jml
                FROM retur_toko
                WHERE status = \'diverifikasi\' AND jenis = \'penjualan\'
                  AND tanggal >= ? AND tanggal <= ?
                GROUP BY toko_id
            ) rp ON rp.toko_id = t.id
            LEFT JOIN (
                SELECT toko_id, COUNT(*) AS jml, SUM(qty) AS qty
                FROM retur_toko
                WHERE status = \'diverifikasi\' AND jenis = \'stok\'
                  AND tanggal >= ? AND tanggal <= ?
                GROUP BY toko_id
            ) rs ON rs.toko_id = t.id
            ORDER BY t.nama'
    );
    $stmt->execute([$mulai, $akhir, $mulai, $akhir, $mulai, $akhir, $mulai, $akhir]);
    $rows = $stmt->fetchAll();

    /* G1: tambahkan pembayaran bulan ini dan saldo piutang kumulatif
       s.d. akhir bulan terpilih, per toko. */
    $pb_per_toko = [];
    $stmt = $pdo->prepare(
        "SELECT toko_id, COUNT(*) AS jml, SUM(jumlah) AS tot
        FROM pembayaran_toko
        WHERE status = 'tercatat' AND tanggal >= ? AND tanggal <= ?
        GROUP BY toko_id"
    );
    $stmt->execute([$mulai, $akhir]);
    foreach ($stmt->fetchAll() as $x) {
        $pb_per_toko[(int) $x['toko_id']] = ['jml' => (int) $x['jml'], 'tot' => (float) $x['tot']];
    }
    foreach ($rows as &$r) {
        $tid   = (int) $r['id'];
        $stmtS = $pdo->prepare('SELECT ' . piutang_saldo_sql($tid, $akhir));
        $stmtS->execute();
        $r['pb_count']     = (int) ($pb_per_toko[$tid]['jml'] ?? 0);
        $r['pb_total']     = (float) ($pb_per_toko[$tid]['tot'] ?? 0.0);
        $r['saldo_akhir']  = max(0.0, (float) $stmtS->fetchColumn());
    }
    unset($r);

    // ---------- Pilihan tahun: dari data yang benar-benar ada + tahun berjalan ----------
    $tahun_tersedia = $pdo->query(
        "SELECT DISTINCT YEAR(tanggal) AS th FROM (
            SELECT tanggal FROM penjualan_toko
            UNION SELECT tanggal FROM retur_toko
            UNION SELECT tanggal FROM distribusi
            UNION SELECT tanggal FROM koreksi_stok_toko
            UNION SELECT tanggal FROM pembayaran_toko
        ) u"
    )->fetchAll(PDO::FETCH_COLUMN);
    $tahun_tersedia = array_map('intval', $tahun_tersedia);
    $tahun_tersedia[] = $tahun_ini;
    $tahun_tersedia[] = $tahun;
    $tahun_tersedia = array_values(array_unique($tahun_tersedia));
    sort($tahun_tersedia);
} catch (\Throwable $e) {
    error_log('Kesalahan laporan bulanan: ' . $e->getMessage());
    $db_error = 'Laporan tidak dapat dimuat saat ini. Periksa kembali konfigurasi pencetakan.';
}

$omzet_kotor = (float) ($ringkas['omzet_kotor'] ?? 0.0);
$potongan    = (float) ($ringkas['potongan'] ?? 0.0);
$omzet_bersih = $omzet_kotor - $potongan;
$pb_total     = (float) ($ringkas['pb_total'] ?? 0.0);

$ada = ((int) ($ringkas['dist_count'] ?? 0) + (int) ($ringkas['pj_count'] ?? 0)
        + ((int) ($ringkas['rp_count'] ?? 0)) + (int) ($ringkas['rs_count'] ?? 0)
        + (int) ($ringkas['pb_count'] ?? 0)) > 0;

require_once __DIR__ . '/partials/header.php';
?>

<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<?php if ($db_error !== ''): ?>
    <div class="admin-alert admin-alert-error"><?= e($db_error) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-file-lines"></i> Laporan Bulanan &mdash; <?= e($periode_label) ?></h2>
    <p class="admin-muted">
        Omzet dihitung hanya dari laporan penjualan <strong>Diverifikasi</strong> sesuai tanggal laporan.
        Retur penjualan terverifikasi mengurangi omzet; retur stok <strong>tidak</strong> mengurangi omzet.
        Laporan <strong>Tercatat</strong> dan <strong>Batal</strong> tidak pernah dihitung.
        Pembayaran diterima dihitung selaras <em>tanggal pembayaran</em> dan <strong>tidak pernah</strong>
        dijumlahkan ke omzet; saldo piutang dihitung kumulatif s.d. akhir bulan terpilih.
    </p>

    <form method="GET" action="laporan.php" class="admin-filter-form">
        <select name="bulan" class="admin-filter-select" aria-label="Pilih bulan">
            <?php foreach ($nama_bulan as $no => $nm): ?>
                <option value="<?= $no ?>" <?= $bulan === $no ? 'selected' : '' ?>><?= e($nm) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="tahun" class="admin-filter-select" aria-label="Pilih tahun">
            <?php foreach ($tahun_tersedia as $th): ?>
                <option value="<?= (int) $th ?>" <?= $tahun === (int) $th ? 'selected' : '' ?>><?= (int) $th ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Tampilkan</button>
        <a href="laporan.php" class="btn katalog">Reset</a>
    </form>
</div>

<?php if ($db_error !== ''): ?>
    <!-- Galat sudah ditampilkan di atas; jangan tampilkan tabel dengan angka 0 palsu. -->
<?php endif; ?>

<div class="admin-stats">
    <div class="admin-stat teal">
        <p class="label">Distribusi Aktif (dikirim)</p>
        <p class="value"><?= number_format((int) $ringkas['dist_qty'], 0, ',', '.') ?></p>
        <p class="hint"><?= number_format((int) $ringkas['dist_count'], 0, ',', '.') ?> pengiriman &middot; bungkus</p>
    </div>
    <div class="admin-stat teal">
        <p class="label">Penjualan Terverifikasi</p>
        <p class="value"><?= number_format((int) $ringkas['pj_qty'], 0, ',', '.') ?></p>
        <p class="hint"><?= number_format((int) $ringkas['pj_count'], 0, ',', '.') ?> laporan &middot; Rp<?= number_format((int) round($omzet_kotor), 0, ',', '.') ?></p>
    </div>
    <div class="admin-stat danger">
        <p class="label">Potongan Retur Penjualan</p>
        <p class="value">Rp<?= number_format((int) round($potongan), 0, ',', '.') ?></p>
        <p class="hint"><?= number_format((int) $ringkas['rp_count'], 0, ',', '.') ?> retur penjualan</p>
    </div>
    <div class="admin-stat teal">
        <p class="label">Omzet Bersih</p>
        <p class="value">Rp<?= number_format((int) round($omzet_bersih), 0, ',', '.') ?></p>
        <p class="hint">omzet kotor &minus; potongan retur terverifikasi</p>
    </div>
    <div class="admin-stat <?= (int) $ringkas['rs_count'] > 0 ? 'warn' : 'teal' ?>">
        <p class="label">Retur Stok</p>
        <p class="value"><?= number_format((int) $ringkas['rs_qty'], 0, ',', '.') ?></p>
        <p class="hint"><?= number_format((int) $ringkas['rs_count'], 0, ',', '.') ?> retur stok &middot; tidak mengurangi omzet</p>
    </div>
    <div class="admin-stat warn">
        <p class="label">Pembayaran Diterima</p>
        <p class="value">Rp<?= number_format((int) round($pb_total), 0, ',', '.') ?></p>
        <p class="hint"><?= number_format((int) $ringkas['pb_count'], 0, ',', '.') ?> pembayaran &middot; basis arus kas, bukan omzet</p>
    </div>
    <div class="admin-stat danger">
        <p class="label">Saldo Piutang s.d. Akhir Periode</p>
        <p class="value">Rp<?= number_format((int) round(array_sum(array_column($rows, 'saldo_akhir'))), 0, ',', '.') ?></p>
        <p class="hint">kumulatif lintas bulan &middot; semua toko</p>
    </div>
</div>

<div class="admin-card">
    <h2><i class="fas fa-list"></i> Rincian per Toko &mdash; <?= e($periode_label) ?></h2>

    <?php if ($db_error !== ''): ?>
        <div class="admin-empty">
            <i class="fas fa-triangle-exclamation"></i>
            <p class="admin-muted">Laporan tidak dapat dimuat; silakan coba lagi.</p>
        </div>
    <?php elseif (!$ada): ?>
        <div class="admin-empty">
            <i class="fas fa-inbox"></i>
            <p class="admin-muted">
                Belum ada transaksi pada <?= e($periode_label) ?>.<br>
                Coba pilih bulan lain yang memiliki aktivitas distribusi, penjualan, atau retur.
            </p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th rowSpan="2">Toko</th>
                        <th colSpan="2" class="text-center">Distribusi</th>
                        <th colSpan="2" class="text-center">Penjualan</th>
                        <th colSpan="2" class="text-center">Retur</th>
                        <th colSpan="2" class="text-center">Pembayaran</th>
                        <th rowSpan="2" class="text-right">Omzet Kotor</th>
                        <th rowSpan="2" class="text-right">Potongan Retur</th>
                        <th rowSpan="2" class="text-right">Omzet Bersih</th>
                        <th rowSpan="2" class="text-right">Saldo s.d. Akhir</th>
                    </tr>
                    <tr>
                        <th class="text-center">Pengiriman</th>
                        <th class="text-center">Bungkus</th>
                        <th class="text-center">Laporan</th>
                        <th class="text-center">Bungkus</th>
                        <th class="text-center">Penjualan</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Kasus</th>
                        <th class="text-center">Diterima</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['nama']) ?></strong>
                                <?php if ((int) $r['aktif'] !== 1): ?>
                                    <span class="admin-badge admin-badge-netral">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= number_format((int) $r['dist_count'], 0, ',', '.') ?></td>
                            <td class="text-center"><?= number_format((int) $r['dist_qty'], 0, ',', '.') ?></td>
                            <td class="text-center"><?= number_format((int) $r['pj_count'], 0, ',', '.') ?></td>
                            <td class="text-center"><?= number_format((int) $r['pj_qty'], 0, ',', '.') ?></td>
                            <td class="text-center"><?= number_format((int) $r['rp_count'], 0, ',', '.') ?></td>
                            <td class="text-center"><?= number_format((int) $r['rs_count'], 0, ',', '.') ?></td>
                            <td class="text-center"><?= number_format((int) $r['pb_count'], 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((int) round((float) $r['pb_total']), 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((int) round((float) $r['omzet_kotor']), 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((int) round((float) $r['potongan']), 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((int) round(((float) $r['omzet_kotor']) - ((float) $r['potongan'])), 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((int) round((float) $r['saldo_akhir']), 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>Total Seluruh Toko</strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'dist_count')), 0, ',', '.') ?></strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'dist_qty')), 0, ',', '.') ?></strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'pj_count')), 0, ',', '.') ?></strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'pj_qty')), 0, ',', '.') ?></strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'rp_count')), 0, ',', '.') ?></strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'rs_count')), 0, ',', '.') ?></strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'pb_count')), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round(array_sum(array_column($rows, 'pb_total'))), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round($omzet_kotor), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round($potongan), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round($omzet_bersih), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round(array_sum(array_column($rows, 'saldo_akhir'))), 0, ',', '.') ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
