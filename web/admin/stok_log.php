<?php
declare(strict_types=1);

/**
 * Riwayat Stok Gabungan (produk + POS + bahan baku) — halaman panel admin.
 *
 * Menggantikan halaman lama web/stok_log.php (web root) agar tampilan
 * konsisten dengan tema panel admin. Alasan penempatan: partials/header.php
 * memakai jalur aset relatif terhadap folder admin (../style.css, admin.css),
 * sehingga halaman hanya aman hidup di folder admin. Alamat lama masih
 * berfungsi sebagai redirect (web/stok_log.php).
 *
 * Fitur yang dipertahankan dari halaman lama:
 * - filter produk, filter bahan baku, filter referensi (pesanan/booking/POS/
 *   penyesuaian/bahan_baku);
 * - urutan tanggal terbaru, LIMIT 200;
 * - kolom: Tanggal, Produk / Bahan Baku, Perubahan, Sumber, Keterangan;
 * - tanpa perubahan data maupun perhitungan stok.
 *
 * Catatan desain stok pecahan: nilai perubahan diasumsikan bisa pecahan di
 * masa depan (mis. 0,50 kg). Fungsi stok_fmt() menampilkan integer lama rapi
 * dan nilai pecahan tanpa membuang desimal.
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

require_once __DIR__ . '/db.php';

$judul         = 'Riwayat Stok';
$halaman_aktif = 'stok_log.php';

$pesan    = admin_ambil_pesan();
$db_error = '';

/** Tampilkan nilai perubahan stok: integer tanpa desimal, pecahan dengan 2 desimal. */
function stok_fmt(float $nilai): string
{
    $tanda = $nilai > 0 ? '+' : '';
    $is_int = abs($nilai - round($nilai)) < 0.005;
    return $tanda . ($is_int
        ? trim(number_format($nilai, 0, ',', '.'))
        : number_format($nilai, 2, ',', '.'));
}

/* Label sumber referensi agar konsisten dengan halaman stok bahan baku. */
function stok_sumber_label(string $ref): string
{
    $map = [
        'pesanan'     => 'Pesanan',
        'booking'     => 'Booking',
        'pos'         => 'POS',
        'penyesuaian' => 'Penyesuaian Produk',
        'bahan_baku'  => 'Catatan Stok Bahan',
        'distribusi'  => 'Restock / Distribusi',
        'retur_stok'  => 'Retur Stok',
    ];
    return $map[$ref] ?? $ref;
}

if ($admin_db_ok) {
    try {
        /* ---------- filter (nama param GET dipertahankan dari halaman lama) ---------- */
        $filter_produk = (int) ($_GET['filter_produk'] ?? 0);
        $filter_bb     = (int) ($_GET['filter_bb'] ?? 0);
        $filter_ref    = trim((string) ($_GET['filter_ref'] ?? ''));

        $whr = ['1=1'];
        $par = [];
        if ($filter_produk > 0) { $whr[] = 'sl.produk_id = ?';     $par[] = $filter_produk; }
        if ($filter_bb > 0)     { $whr[] = 'sl.bahan_baku_id = ?'; $par[] = $filter_bb; }
        if ($filter_ref !== '') {
            $whr[] = 'sl.referensi_tabel = ?';
            $par[] = $filter_ref;
        }

        $sql = "SELECT sl.id, sl.produk_id, sl.bahan_baku_id, sl.perubahan, sl.keterangan,
                       sl.referensi_tabel, sl.referensi_id, sl.tanggal,
                       p.nama AS produk_nama, p.aktif AS produk_aktif,
                       bb.nama AS bahan_nama, bb.satuan AS bahan_satuan, bb.aktif AS bahan_aktif
                FROM stok_log sl
                LEFT JOIN produk p ON p.id = sl.produk_id
                LEFT JOIN bahan_baku bb ON bb.id = sl.bahan_baku_id
                WHERE " . implode(' AND ', $whr) . "
                ORDER BY sl.tanggal DESC, sl.id DESC
                LIMIT 200";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($par);
        $logs = $stmt->fetchAll();
    } catch (\Throwable $e) {
        $db_error = 'Data riwayat stok tidak dapat dimuat saat ini.';
        error_log('Kesalahan stok_log: ' . $e->getMessage());
    }

    try {
        $daftar_produk = $pdo->query('SELECT id, nama FROM produk WHERE aktif = 1 ORDER BY nama')->fetchAll();
        $daftar_bb     = $pdo->query('SELECT id, nama FROM bahan_baku WHERE aktif = 1 ORDER BY nama')->fetchAll();
    } catch (\Throwable $e) {
        $daftar_produk = $daftar_produk ?? [];
        $daftar_bb     = $daftar_bb ?? [];
        error_log('Kesalahan daftar filter stok_log: ' . $e->getMessage());
    }
}
$daftar_produk = $daftar_produk ?? [];
$daftar_bb     = $daftar_bb ?? [];
$logs          = $logs ?? [];
$filter_produk = $filter_produk ?? 0;
$filter_bb     = $filter_bb ?? 0;
$filter_ref    = $filter_ref ?? '';

require_once __DIR__ . '/partials/header.php';
?>

<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<?php if (!$admin_db_ok): ?>
    <div class="admin-alert admin-alert-error">Koneksi database gagal, silakan coba beberapa saat lagi.</div>
<?php endif; ?>

<?php if ($db_error !== ''): ?>
    <div class="admin-alert admin-alert-error"><?= e($db_error) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-scroll"></i> Riwayat Stok Gabungan</h2>
    <p class="admin-muted">
        Jejak semua perubahan stok: produk &amp; POS (pengurangan saat terjual)
        serta bahan baku (catatan manual, stok awal, dan koreksi di halaman Stok Bahan Baku).
        Maksimal 200 entri terbaru.
    </p>

    <form method="GET" action="stok_log.php" class="admin-filter-form">
        <select name="filter_produk" class="admin-filter-select" aria-label="Filter produk">
            <option value="0">Semua Produk</option>
            <?php foreach ($daftar_produk as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= $filter_produk === (int) $p['id'] ? 'selected' : '' ?>>
                    <?= e($p['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="filter_bb" class="admin-filter-select" aria-label="Filter bahan baku">
            <option value="0">Semua Bahan Baku</option>
            <?php foreach ($daftar_bb as $bb): ?>
                <option value="<?= (int) $bb['id'] ?>" <?= $filter_bb === (int) $bb['id'] ? 'selected' : '' ?>>
                    <?= e($bb['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="filter_ref" class="admin-filter-select" aria-label="Filter sumber">
            <option value="">Semua Sumber</option>
            <option value="pesanan" <?= $filter_ref === 'pesanan' ? 'selected' : '' ?>>Pesanan</option>
            <option value="booking" <?= $filter_ref === 'booking' ? 'selected' : '' ?>>Booking</option>
            <option value="pos" <?= $filter_ref === 'pos' ? 'selected' : '' ?>>POS</option>
            <option value="penyesuaian" <?= $filter_ref === 'penyesuaian' ? 'selected' : '' ?>>Penyesuaian</option>
            <option value="bahan_baku" <?= $filter_ref === 'bahan_baku' ? 'selected' : '' ?>>Bahan Baku</option>
        </select>
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Filter</button>
        <a href="stok_log.php" class="btn katalog">Reset</a>
    </form>

    <?php if (empty($logs)): ?>
        <div class="admin-empty">
            <i class="fas fa-scroll"></i>
            <p class="admin-muted">Belum ada riwayat stok yang cocok dengan filter.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Produk / Bahan Baku</th>
                        <th class="text-right">Perubahan</th>
                        <th>Sumber</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l):
                        $ubah = (float) $l['perubahan'];
                        if ($l['produk_nama'] !== null) {
                            $item = $l['produk_nama'];
                        } elseif ($l['bahan_nama'] !== null) {
                            $item = $l['bahan_nama'] . ($l['bahan_satuan'] !== null ? ' (' . $l['bahan_satuan'] . ')' : '');
                        } else {
                            $item = '-';
                        }
                    ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime((string) $l['tanggal']))) ?></td>
                            <td>
                                <?= e($item) ?>
                                <?php if ((int) ($l['bahan_aktif'] ?? 1) === 0 || (int) ($l['produk_aktif'] ?? 1) === 0): ?>
                                    <span class="admin-badge admin-badge-netral">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <strong><?= e(stok_fmt($ubah)) ?></strong>
                                <?php if ($ubah > 0): ?>
                                    <span class="admin-badge admin-badge-ok">masuk</span>
                                <?php elseif ($ubah < 0): ?>
                                    <span class="admin-badge admin-badge-habis">keluar</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-netral">nol</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(stok_sumber_label((string) ($l['referensi_tabel'] ?? ''))) ?></td>
                            <td><?= e((string) ($l['keterangan'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
