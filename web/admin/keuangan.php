<?php
declare(strict_types=1);

/**
 * Keuangan — Ringkasan Piutang & Pembayaran Mitra (Tahap G1).
 *
 * Prinsip (audit Tahap G):
 *   - Omzet bersih dihitung dari penjualan_toko diverifikasi berdasarkan
 *     TANGGAL PENJUALAN (basis omzet).
 *   - Pembayaran diterima dihitung dari pembayaran_toko tercatat berdasarkan
 *     TANGGAL PEMBAYARAN (basis arus kas). Pembayaran tidak pernah ditambahkan
 *     ke omzet; distribusi barang bukan pendapatan.
 *   - Saldo piutang adalah kumulatif s.d. akhir periode terpilih sehingga
 *     konsisten lintas bulan.
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

require_once __DIR__ . '/piutang.php';

$judul         = 'Keuangan';
$halaman_aktif = 'keuangan.php';

require_once __DIR__ . '/db.php';

$bulan_ini = (int) date('n');
$tahun_ini = (int) date('Y');
$bulan     = isset($_GET['bulan']) ? (int) $_GET['bulan'] : $bulan_ini;
$tahun     = isset($_GET['tahun']) ? (int) $_GET['tahun'] : $tahun_ini;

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
$periode_label = 'Periode: ' . $nama_bulan[$bulan] . ' ' . $tahun;

$mulai = sprintf('%04d-%02d-01', $tahun, $bulan);
$akhir = date('Y-m-t', strtotime($mulai));

$pesan  = admin_ambil_pesan();
$ringkas = [
    'pj_count' => 0, 'omzet_kotor' => 0.0, 'potongan' => 0.0, 'rp_count' => 0,
    'pb_count' => 0, 'pb_total' => 0.0,
];
$rows      = [];
$riwayat   = [];
$db_error  = '';

try {
    /* ---------- Ringkasan periode (per metrik, tanpa JOIN pengganda) ---------- */
    $stmt = $pdo->prepare(
        'SELECT
            (SELECT COUNT(*) FROM penjualan_toko p
              WHERE p.status = \'diverifikasi\' AND p.tanggal >= ? AND p.tanggal <= ?) AS pj_count,
            (SELECT COALESCE(SUM(p.subtotal), 0.0) FROM penjualan_toko p
              WHERE p.status = \'diverifikasi\' AND p.tanggal >= ? AND p.tanggal <= ?) AS omzet_kotor,
            (SELECT COALESCE(SUM(r.nilai_potongan), 0.0) FROM retur_toko r
              WHERE r.status = \'diverifikasi\' AND r.jenis = \'penjualan\'
                AND r.tanggal >= ? AND r.tanggal <= ?) AS potongan,
            (SELECT COUNT(*) FROM retur_toko r
              WHERE r.status = \'diverifikasi\' AND r.jenis = \'penjualan\'
                AND r.tanggal >= ? AND r.tanggal <= ?) AS rp_count,
            (SELECT COUNT(*) FROM pembayaran_toko b
              WHERE b.status = \'tercatat\' AND b.tanggal >= ? AND b.tanggal <= ?) AS pb_count,
            (SELECT COALESCE(SUM(b.jumlah), 0.0) FROM pembayaran_toko b
              WHERE b.status = \'tercatat\' AND b.tanggal >= ? AND b.tanggal <= ?) AS pb_total'
    );
    $stmt->execute([$mulai, $akhir, $mulai, $akhir, $mulai, $akhir, $mulai, $akhir, $mulai, $akhir, $mulai, $akhir]);
    $ringkas = $stmt->fetch() ?: $ringkas;

    /* ---------- Rincian per toko ---------- */
    $per_toko = [];
    $stmt = $pdo->prepare(
        "SELECT toko_id, SUM(subtotal) AS omzet
        FROM penjualan_toko
        WHERE status = 'diverifikasi' AND tanggal >= ? AND tanggal <= ?
        GROUP BY toko_id"
    );
    $stmt->execute([$mulai, $akhir]);
    foreach ($stmt->fetchAll() as $x) {
        $per_toko[(int) $x['toko_id']]['omzet'] = (float) $x['omzet'];
    }
    $stmt = $pdo->prepare(
        "SELECT toko_id, SUM(nilai_potongan) AS pot
        FROM retur_toko
        WHERE status = 'diverifikasi' AND jenis = 'penjualan' AND tanggal >= ? AND tanggal <= ?
        GROUP BY toko_id"
    );
    $stmt->execute([$mulai, $akhir]);
    foreach ($stmt->fetchAll() as $x) {
        $per_toko[(int) $x['toko_id']]['potongan'] = (float) $x['pot'];
    }
    $stmt = $pdo->prepare(
        "SELECT toko_id, COUNT(*) AS jml, SUM(jumlah) AS tot
        FROM pembayaran_toko
        WHERE status = 'tercatat' AND tanggal >= ? AND tanggal <= ?
        GROUP BY toko_id"
    );
    $stmt->execute([$mulai, $akhir]);
    foreach ($stmt->fetchAll() as $x) {
        $per_toko[(int) $x['toko_id']]['pb_jml'] = (int) $x['jml'];
        $per_toko[(int) $x['toko_id']]['pb_tot'] = (float) $x['tot'];
    }

    /* Saldo piutang kumulatif s.d. akhir bulan terpilih, per toko. */
    $stmt = $pdo->query('SELECT id, nama, aktif FROM toko ORDER BY nama');
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $tid = (int) $r['id'];
        $stmt_s = $pdo->prepare('SELECT ' . piutang_saldo_sql($tid, $akhir));
        $stmt_s->execute();
        $r['omzet']     = (float) ($per_toko[$tid]['omzet'] ?? 0.0);
        $r['potongan']  = (float) ($per_toko[$tid]['potongan'] ?? 0.0);
        $r['omzet_n']   = $r['omzet'] - $r['potongan'];
        $r['pb_jml']    = (int) ($per_toko[$tid]['pb_jml'] ?? 0);
        $r['pb_tot']    = (float) ($per_toko[$tid]['pb_tot'] ?? 0.0);
        $r['saldo_akhir'] = max(0.0, (float) $stmt_s->fetchColumn());
    }
    unset($r);
    /* Sederhanakan: tampilkan hanya toko dengan aktivitas atau saldo piutang. */
    $rows = array_values(array_filter($rows, static fn (array $r): bool =>
        abs($r['omzet']) > 0.005 || abs($r['potongan']) > 0.005
        || $r['pb_jml'] > 0 || abs($r['pb_tot']) > 0.005
        || abs($r['saldo_akhir']) > 0.005
    ));

    /* ---------- Pilihan tahun yang tersedia ---------- */
    $tahun_tersedia = $pdo->query(
        "SELECT DISTINCT YEAR(tanggal) AS th FROM (
            SELECT tanggal FROM penjualan_toko
            UNION SELECT tanggal FROM retur_toko
            UNION SELECT tanggal FROM pembayaran_toko
        ) u"
    )->fetchAll(PDO::FETCH_COLUMN);
    $tahun_tersedia = array_map('intval', $tahun_tersedia);
    $tahun_tersedia[] = $tahun_ini;
    $tahun_tersedia[] = $tahun;
    $tahun_tersedia = array_values(array_unique($tahun_tersedia));
    sort($tahun_tersedia);

    /* ---------- Riwayat pembayaran bulan terpilih ---------- */
    if ($ringkas['pb_count'] > 0) {
        $stmt = $pdo->prepare(
            "SELECT pb.no_transaksi, pb.tanggal, pb.jumlah, pb.metode, t.nama AS toko_nama
            FROM pembayaran_toko pb
            JOIN toko t ON t.id = pb.toko_id
            WHERE pb.status = 'tercatat' AND pb.tanggal >= ? AND pb.tanggal <= ?
            ORDER BY pb.tanggal, pb.id"
        );
        $stmt->execute([$mulai, $akhir]);
        $riwayat = $stmt->fetchAll();
    }
} catch (\Throwable $e) {
    error_log('Kesalahan keuangan: ' . $e->getMessage());
    $db_error = 'Ringkasan keuangan tidak dapat dimuat saat ini. Periksa kembali konfigurasi pencetakan.';
    $rows = [];
}

$omzet_kotor   = (float) ($ringkas['omzet_kotor'] ?? 0.0);
$potongan      = (float) ($ringkas['potongan'] ?? 0.0);
$omzet_bersih  = $omzet_kotor - $potongan;
$pb_total      = (float) ($ringkas['pb_total'] ?? 0.0);
$total_saldo   = array_sum(array_column($rows, 'saldo_akhir'));

require_once __DIR__ . '/partials/header.php';
?>

<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<?php if ($db_error !== ''): ?>
    <div class="admin-alert admin-alert-error"><?= e($db_error) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-wallet"></i> Keuangan &mdash; <?= e($periode_label) ?></h2>
    <p class="admin-muted">
        Omzet dihitung hanya dari penjualan <strong>Diverifikasi</strong> menurut tanggal penjualan.
        Pembayaran diterima dihitung dari pembayaran <strong>Tercatat</strong> menurut tanggal pembayaran
        dan <strong>tidak pernah</strong> dijumlahkan ke omzet. Distribusi barang bukan pendapatan.
        Saldo piutang dihitung kumulatif s.d. akhir bulan terpilih.
    </p>

    <form method="GET" action="keuangan.php" class="admin-filter-form">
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
        <a href="keuangan.php" class="btn katalog">Reset</a>
    </form>
</div>

<div class="admin-stats">
    <div class="admin-stat teal">
        <p class="label">Omzet Bersih (tanggal penjualan)</p>
        <p class="value">Rp<?= number_format((int) round($omzet_bersih), 0, ',', '.') ?></p>
        <p class="hint">kotor Rp<?= number_format((int) round($omzet_kotor), 0, ',', '.') ?> &minus; potongan Rp<?= number_format((int) round($potongan), 0, ',', '.') ?></p>
    </div>
    <div class="admin-stat warn">
        <p class="label">Pembayaran Diterima (tanggal pembayaran)</p>
        <p class="value">Rp<?= number_format((int) round($pb_total), 0, ',', '.') ?></p>
        <p class="hint"><?= number_format((int) $ringkas['pb_count'], 0, ',', '.') ?> pembayaran &middot; bukan omzet</p>
    </div>
    <div class="admin-stat danger">
        <p class="label">Saldo Piutang s.d. Akhir Periode</p>
        <p class="value">Rp<?= number_format((int) round($total_saldo), 0, ',', '.') ?></p>
        <p class="hint">kumulatif semua toko &middot; pembayaran aktif mengurangi</p>
    </div>
</div>

<div class="admin-card">
    <h2><i class="fas fa-list"></i> Piutang per Toko &mdash; <?= e($periode_label) ?></h2>
    <?php if ($db_error !== ''): ?>
        <div class="admin-empty">
            <i class="fas fa-triangle-exclamation"></i>
            <p class="admin-muted">Data tidak dapat dimuat; silakan coba lagi.</p>
        </div>
    <?php elseif (empty($rows)): ?>
        <div class="admin-empty">
            <i class="fas fa-inbox"></i>
            <p class="admin-muted">Belum ada aktivitas penjualan/retur/pembayaran maupun saldo piutang pada periode ini.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Toko</th>
                        <th class="text-right">Omzet Bulan</th>
                        <th class="text-right">Potongan Retur</th>
                        <th class="text-right">Omzet Bersih</th>
                        <th class="text-center">Pembayaran</th>
                        <th class="text-right">Diterima</th>
                        <th class="text-right">Saldo s.d. Akhir Periode</th>
                        <th class="text-center">Aksi</th>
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
                            <td class="text-right">Rp<?= number_format((int) round($r['omzet']), 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((int) round($r['potongan']), 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((int) round($r['omzet_n']), 0, ',', '.') ?></td>
                            <td class="text-center"><?= number_format((int) $r['pb_jml'], 0, ',', '.') ?>x</td>
                            <td class="text-right">Rp<?= number_format((int) round($r['pb_tot']), 0, ',', '.') ?></td>
                            <td class="text-right"><strong>Rp<?= number_format((int) round($r['saldo_akhir']), 0, ',', '.') ?></strong></td>
                            <td class="text-center">
                                <?php if ((int) $r['aktif'] === 1 && $r['saldo_akhir'] > 0.005): ?>
                                    <a href="pembayaran_toko.php?aksi=form&toko_id=<?= (int) $r['id'] ?>"
                                       class="btn pesan admin-btn-sm">Bayar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round(array_sum(array_column($rows, 'omzet'))), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round(array_sum(array_column($rows, 'potongan'))), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round(array_sum(array_column($rows, 'omzet_n'))), 0, ',', '.') ?></strong></td>
                        <td class="text-center"><strong><?= number_format(array_sum(array_column($rows, 'pb_jml')), 0, ',', '.') ?>x</strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round(array_sum(array_column($rows, 'pb_tot'))), 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format((int) round($total_saldo), 0, ',', '.') ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($riwayat)): ?>
<div class="admin-card">
    <h2><i class="fas fa-money-bill-wave"></i> Riwayat Pembayaran &mdash; <?= e($periode_label) ?></h2>
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Toko</th>
                    <th class="text-right">Nominal</th>
                    <th>Metode</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($riwayat as $pb): ?>
                    <tr>
                        <td><strong><?= e($pb['no_transaksi']) ?></strong></td>
                        <td><?= e($pb['tanggal']) ?></td>
                        <td><?= e($pb['toko_nama']) ?></td>
                        <td class="text-right">Rp<?= number_format((float) $pb['jumlah'], 2, ',', '.') ?></td>
                        <td><?= e($pb['metode']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
