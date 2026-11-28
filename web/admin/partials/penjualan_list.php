<?php
/**
 * Daftar laporan penjualan mitra + filter + ringkasan omzet.
 * Variabel: $pesan (?array), $rows (array), $daftar_toko_filter (array),
 *           $f_toko_id (int), $f_status (string), $f_dari, $f_sampai (string),
 *           $omzet_bruto (float), $omzet_potongan (float)
 */
$pesan       = $pesan ?? null;
$rows        = (array) ($rows ?? []);
$daftar_toko_filter = (array) ($daftar_toko_filter ?? []);
$f_toko_id   = (int) ($f_toko_id ?? 0);
$f_status    = (string) ($f_status ?? 'semua');
$f_dari      = (string) ($f_dari ?? '');
$f_sampai    = (string) ($f_sampai ?? '');
$omzet_bruto    = (float) ($omzet_bruto ?? 0.0);
$omzet_potongan = (float) ($omzet_potongan ?? 0.0);

function pj_badge_status(string $status): string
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
    <h2><i class="fas fa-receipt"></i> Penjualan Mitra (Titip Jual)</h2>
    <p class="admin-muted">
        Omzet bruto dihitung hanya dari laporan <strong>Diverifikasi</strong>;
        retur penjualan terverifikasi mengurangi omzet. Laporan <strong>Tercatat</strong> belum dihitung.
    </p>

    <form method="GET" action="penjualan_toko.php" class="admin-filter-form">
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
        <a href="penjualan_toko.php" class="btn katalog">Reset</a>
    </form>

    <div style="margin:10px 0 4px;">
        <strong>Omzet terverifikasi (bruto):</strong> Rp<?= number_format($omzet_bruto, 0, ',', '.') ?>
        &nbsp;&middot;&nbsp;
        <strong>Potongan retur penjualan terverifikasi:</strong> Rp<?= number_format($omzet_potongan, 0, ',', '.') ?>
        &nbsp;&middot;&nbsp;
        <strong>Omzet bersih:</strong> Rp<?= number_format($omzet_bruto - $omzet_potongan, 0, ',', '.') ?>
        <span class="admin-muted">(dasar laporan keuangan bulanan &mdash; pembayaran dari toko memperurangi piutang, bukan omzet)</span>
    </div>

    <a href="penjualan_toko.php?aksi=form<?= $f_toko_id > 0 ? '&toko_id=' . $f_toko_id : '' ?>" class="btn pesan"><i class="fas fa-plus"></i> Lapor Penjualan</a>

    <?php if (empty($rows)): ?>
        <div class="admin-empty">
            <i class="fas fa-receipt"></i>
            <p class="admin-muted">Belum ada laporan penjualan yang cocok dengan filter.</p>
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
                        <th class="text-center">Jumlah</th>
                        <th>Harga Saat Lapor</th>
                        <th class="text-right">Subtotal</th>
                        <th>Status</th>
                        <th>Verifikasi</th>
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
                            <td class="text-center"><?= (int) $row['qty_terjual'] ?> bungkus</td>
                            <td>Rp<?= number_format((float) $row['harga_sepakatan_snapshot'], 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((float) $row['subtotal'], 0, ',', '.') ?></td>
                            <td><?= pj_badge_status((string) $row['status']) ?></td>
                            <td>
                                <?php if ($row['verified_at'] !== null): ?>
                                    <?= e(date('d-m-Y H:i', strtotime((string) $row['verified_at']))) ?>
                                <?php else: ?>
                                    <span class="admin-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'tercatat'): ?>
                                    <form method="POST" action="penjualan_toko.php" class="admin-cell-form"
                                          onsubmit="return confirm('Verifikasi laporan ini? Omzet resmi dihitung, verifikasi tidak dihitung dua kali.');">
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
