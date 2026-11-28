<?php
/**
 * Daftar retur mitra + filter + aksi verifikasi.
 * Variabel: $pesan (?array), $rows (array), $daftar_toko_filter (array),
 *           $f_toko_id (int), $f_status (string), $f_dari, $f_sampai (string)
 */
$pesan              = $pesan ?? null;
$rows               = (array) ($rows ?? []);
$daftar_toko_filter = (array) ($daftar_toko_filter ?? []);
$f_toko_id          = (int) ($f_toko_id ?? 0);
$f_status           = (string) ($f_status ?? 'semua');
$f_dari             = (string) ($f_dari ?? '');
$f_sampai           = (string) ($f_sampai ?? '');

function rt_badge_status(string $status): string
{
    if ($status === 'diverifikasi') {
        return '<span class="admin-badge admin-badge-ok">Diverifikasi</span>';
    }
    if ($status === 'batal') {
        return '<span class="admin-badge admin-badge-habis">Batal</span>';
    }
    return '<span class="admin-badge admin-badge-info">Tercatat</span>';
}
?>
<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-rotate-left"></i> Retur Mitra</h2>
    <p class="admin-muted">
        Retur penjualan terverifikasi mengurangi omzet bersih dan mengembalikan stok mitra.
        Retur stok terverifikasi mengurangi stok mitra; kondisi layak menambah stok pusat,
        kondisi rusak tidak. Retur <strong>Tercatat</strong> belum berpengaruh.
    </p>

    <form method="GET" action="retur_toko.php" class="admin-filter-form">
        <select name="toko_id" class="admin-filter-select" aria-label="Filter toko">
            <option value="0">Semua Toko</option>
            <?php foreach ($daftar_toko_filter as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= $f_toko_id === (int) $t['id'] ? 'selected' : '' ?>>
                    <?= e($t['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="admin-filter-select" aria-label="Filter status">
            <option value="semua" <?= $f_status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
            <option value="tercatat" <?= $f_status === 'tercatat' ? 'selected' : '' ?>>Tercatat</option>
            <option value="diverifikasi" <?= $f_status === 'diverifikasi' ? 'selected' : '' ?>>Diverifikasi</option>
            <option value="batal" <?= $f_status === 'batal' ? 'selected' : '' ?>>Batal</option>
        </select>
        <input type="date" name="dari" value="<?= e($f_dari) ?>" class="admin-filter-input" aria-label="Tanggal mulai">
        <input type="date" name="sampai" value="<?= e($f_sampai) ?>" class="admin-filter-input" aria-label="Tanggal sampai">
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Terapkan</button>
        <a href="retur_toko.php" class="btn katalog">Reset</a>
    </form>

    <a href="retur_toko.php?aksi=form<?= $f_toko_id > 0 ? '&toko_id=' . $f_toko_id : '' ?>" class="btn pesan"><i class="fas fa-plus"></i> Catat Retur</a>

    <?php if (empty($rows)): ?>
        <div class="admin-empty">
            <i class="fas fa-rotate-left"></i>
            <p class="admin-muted">Belum ada retur yang cocok dengan filter.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Toko</th>
                        <th>Produk</th>
                        <th>Jenis</th>
                        <th>Kondisi</th>
                        <th class="text-center">Jumlah</th>
                        <th>Ref. Penjualan</th>
                        <th class="text-right">Nilai Potongan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><strong><?= e($row['no_transaksi']) ?></strong></td>
                            <td><?= e(date('d-m-Y', strtotime((string) $row['tanggal']))) ?></td>
                            <td><?= e($row['toko_nama']) ?></td>
                            <td><?= e($row['produk_nama']) ?> (<?= (int) $row['berat_gram'] ?> g)</td>
                            <td><?= $row['jenis'] === 'penjualan' ? 'Retur Penjualan' : 'Retur Stok' ?></td>
                            <td><?= $row['kondisi'] === 'layak' ? 'Layak' : 'Rusak' ?></td>
                            <td class="text-center"><?= (int) $row['qty'] ?> bungkus</td>
                            <td>
                                <?php if ((int) ($row['penjualan_toko_id'] ?? 0) > 0): ?>
                                    <?= e($row['penjualan_no'] ?? 'PJ#' . (int) $row['penjualan_toko_id']) ?>
                                <?php else: ?>
                                    <span class="admin-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if ((float) $row['nilai_potongan'] > 0): ?>
                                    Rp<?= number_format((float) $row['nilai_potongan'], 0, ',', '.') ?>
                                <?php else: ?>
                                    <span class="admin-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td><?= rt_badge_status((string) $row['status']) ?></td>
                            <td>
                                <?php if ($row['status'] === 'tercatat'): ?>
                                    <form method="POST" action="retur_toko.php" class="admin-cell-form"
                                          onsubmit="return confirm('Verifikasi retur ini? Efek diterapkan sekali (stok/omzet sesuai jenis dan kondisi).');">
                                        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                        <input type="hidden" name="aksi" value="verifikasi">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="btn pesan admin-btn-sm">Verifikasi</button>
                                    </form>
                                <?php else: ?>
                                    <span class="admin-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
