<?php
/**
 * Riwayat transaksi per toko (Tahap B: restock).
 * Variabel: $toko (array), $restock_rows (array), $pesan (?array)
 */
$toko         = (array) ($toko ?? []);
$restock_rows = (array) ($restock_rows ?? []);
$pesan        = $pesan ?? null;
$first_id     = null;
foreach ($restock_rows as $row) {
    if ($first_id === null || (int) $row['id'] < $first_id) {
        $first_id = (int) $row['id'];
    }
}
?>
<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-clock-rotate-left"></i> Riwayat Transaksi &mdash; <?= e($toko['nama']) ?></h2>

    <h3 style="margin-top:0;">Restock (Pengiriman ke Toko)</h3>
    <?php if (empty($restock_rows)): ?>
        <p class="admin-muted">Belum ada restock untuk toko ini.</p>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th class="text-center">Jumlah</th>
                        <th>Harga Saat Kirim</th>
                        <th class="text-right">Nilai Titipan (info)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($restock_rows as $row): ?>
                        <tr>
                            <td><strong><?= e($row['no_transaksi']) ?></strong>
                                <?php if ((int) $row['id'] === $first_id): ?>
                                    <br><span class="admin-muted" style="font-size:11px;">restock pertama</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(date('d-m-Y', strtotime((string) $row['tanggal']))) ?></td>
                            <td><?= e($row['produk_nama']) ?> (<?= (int) $row['berat_gram'] ?> g)</td>
                            <td class="text-center"><?= (int) $row['qty'] ?> bungkus</td>
                            <td>Rp<?= number_format((float) $row['harga_sepakatan_snapshot'], 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format((float) $row['qty'] * (float) $row['harga_sepakatan_snapshot'], 0, ',', '.') ?></td>
                            <td>
                                <?php if ($row['status'] === 'dicatat'): ?>
                                    <span class="admin-badge admin-badge-ok">Dicatat</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-habis">Batal</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'dicatat'): ?>
                                    <form method="POST" action="toko.php" class="admin-cell-form" onsubmit="return confirm('Batalkan restock ini? Stok toko akan dikembalikan.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('batal_restock_' . (int) $row['id'])) ?>">
                                        <input type="hidden" name="aksi" value="batal_restock">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="toko_id" value="<?= (int) $toko['id'] ?>">
                                        <button type="submit" class="btn katalog admin-btn-sm">Batal</button>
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

    <h3 style="margin-top:18px;"><i class="fas fa-pen-to-square"></i> Koreksi Stok Toko</h3>
    <?php if (empty($koreksi_rows)): ?>
        <p class="admin-muted">Belum ada koreksi stok untuk toko ini.</p>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>No. Koreksi</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th class="text-center">Perubahan</th>
                        <th>Alasan</th>
                        <th>Admin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($koreksi_rows as $k): ?>
                        <tr>
                            <td><strong><?= e($k['no_transaksi']) ?></strong></td>
                            <td><?= e(date('d-m-Y', strtotime((string) $k['tanggal']))) ?></td>
                            <td><?= e($k['produk_nama']) ?> (<?= (int) $k['berat_gram'] ?> g)</td>
                            <td class="text-center"><?= ((int) $k['perubahan'] > 0 ? '+' : '') . number_format((int) $k['perubahan'], 0, ',', '.') ?> bungkus</td>
                            <td><?= e($k['alasan']) ?></td>
                            <td><?= e($k['admin_nama']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="admin-muted">
        Riwayat laporan penjualan toko dan retur akan tercantum pada bagian ini
        setelah fitur Tahap C diaktifkan. Riwayat tidak bisa dihapus; restock salah
        ditangani dengan status <strong>Batal</strong> (stok dikembalikan),
        sedangkan selisih hitung fisik ditangani dengan <strong>Koreksi</strong>.
    </p>

    <a href="toko.php?aksi=restock&id=<?= (int) $toko['id'] ?>" class="btn pesan"><i class="fas fa-plus"></i> Restock Baru</a>
    <a href="toko.php?aksi=detail&id=<?= (int) $toko['id'] ?>" class="btn katalog">Detail Stok</a>
    <a href="penjualan_toko.php?aksi=form&toko_id=<?= (int) $toko['id'] ?>" class="btn katalog"><i class="fas fa-receipt"></i> Lapor Penjualan</a>
    <a href="retur_toko.php?aksi=form&toko_id=<?= (int) $toko['id'] ?>" class="btn katalog"><i class="fas fa-rotate-left"></i> Catat Retur</a>
    <a href="toko.php" class="btn katalog">Kembali ke Daftar Toko</a>
</div>
