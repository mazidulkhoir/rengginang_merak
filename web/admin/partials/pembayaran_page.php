<?php
/**
 * Pembayaran & Piutang Mitra — Tahap G1.
 * Variabel: $pesan (?array), $daftar_toko (array), $f_toko_id (int),
 *           $f_bulan (int), $f_tahun (int), $f_status (string),
 *           $rows (array pembayaran), $ringkas_piutang (array),
 *           $total_piutang (float), $total_tercatat (float),
 *           $toko_pilihan (?array), $saldo_pilihan (float)
 */
$pesan         = $pesan ?? null;
$daftar_toko   = (array) ($daftar_toko ?? []);
$f_toko_id     = (int) ($f_toko_id ?? 0);
$f_bulan       = (int) ($f_bulan ?? 0);
$f_tahun       = (int) ($f_tahun ?? 0);
$f_status      = (string) ($f_status ?? 'semua');
$rows          = (array) ($rows ?? []);
$ringkas_piutang = (array) ($ringkas_piutang ?? []);
$total_piutang   = (float) ($total_piutang ?? 0.0);
$total_tercatat  = (float) ($total_tercatat ?? 0.0);
$toko_pilihan    = $toko_pilihan ?? null;
$saldo_pilihan   = (float) ($saldo_pilihan ?? 0.0);

$nama_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
?>
<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="admin-stat teal">
        <p class="label">Saldo Piutang Keseluruhan</p>
        <p class="value">Rp<?= number_format((int) round($total_piutang), 0, ',', '.') ?></p>
        <p class="hint">penjualan diverifikasi &minus; retur &minus; pembayaran aktif (kumulatif lintas bulan)</p>
    </div>
    <div class="admin-stat warn">
        <p class="label">Pembayaran Aktif (filter ini)</p>
        <p class="value">Rp<?= number_format((int) round($total_tercatat), 0, ',', '.') ?></p>
        <p class="hint"><?= count($rows) ?> baris riwayat mengikuti filter</p>
    </div>
</div>

<div class="admin-card">
    <h2><i class="fas fa-hand-holding-dollar"></i> Saldo Piutang Per Toko</h2>
    <p class="admin-muted">
        Saldo dihitung kumulatif: penjualan <strong>diverifikasi</strong>, dikurangi retur penjualan
        terverifikasi dan pembayaran aktif. Pembayaran bukan omzet; distribusi barang tidak dihitung.
    </p>
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Toko</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Saldo Piutang</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ringkas_piutang as $rp): ?>
                    <tr>
                        <td><strong><?= e($rp['nama']) ?></strong></td>
                        <td class="text-center">
                            <?php if ((int) $rp['aktif'] === 1): ?>
                                <span class="admin-badge admin-badge-ok">Aktif</span>
                            <?php else: ?>
                                <span class="admin-badge admin-badge-netral">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">Rp<?= number_format((int) round($rp['saldo']), 0, ',', '.') ?></td>
                        <td class="text-center">
                            <?php if ((int) $rp['aktif'] === 1 && $rp['saldo'] > 0.005): ?>
                                <a href="pembayaran_toko.php?aksi=form&toko_id=<?= (int) $rp['id'] ?>"
                                   class="btn pesan admin-btn-sm">Catat Pembayaran</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($toko_pilihan !== null): ?>
<div class="admin-card">
    <h2><i class="fas fa-receipt"></i> Catat Pembayaran &mdash; <?= e($toko_pilihan['nama']) ?></h2>
    <p class="admin-muted">
        Saldo piutang toko ini kini <strong>Rp<?= number_format($saldo_pilihan, 2, ',', '.') ?></strong>.
        Pembayaran kecil dapat disertai catatan; pembayaran sebagian diperbolehkan selama tidak melebihi saldo.
    </p>
    <a href="pembayaran_toko.php" class="btn katalog admin-btn-sm">Batal masuk form ini</a>

    <form method="POST" action="pembayaran_toko.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('pembayaran_catat')) ?>">
        <input type="hidden" name="aksi" value="catat">
        <input type="hidden" name="toko_id" value="<?= (int) $toko_pilihan['id'] ?>">

        <div class="admin-table-wrapper admin-form-form">
            <table class="admin-table admin-form">
                <tbody>
                    <tr>
                        <th scope="row"><label for="pb-tanggal">Tanggal Pembayaran</label></th>
                        <td>
                            <input type="date" id="pb-tanggal" name="tanggal" value="<?= e(date('Y-m-d')) ?>" required>
                            <span class="admin-muted">Maks. hari ini. Periode laporan penerimaan kas memakai tanggal ini.</span>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pb-jumlah">Nominal (Rp)</label></th>
                        <td>
                            <input type="number" id="pb-jumlah" name="jumlah" min="0.01" step="0.01" required
                                   placeholder="mis. 50000" value="">
                            <span class="admin-muted">Maksimal saldo piutang: Rp<?= number_format($saldo_pilihan, 2, ',', '.') ?>.</span>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pb-metode">Metode</label></th>
                        <td>
                            <select id="pb-metode" name="metode" required>
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pb-catatan">Keterangan</label></th>
                        <td>
                            <textarea id="pb-catatan" name="catatan" rows="2" maxlength="255"
                                      placeholder="opsional, mis. &quot;pembayaran sebagian Oct&quot;"></textarea>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <button type="submit" class="btn pesan"><i class="fas fa-check-circle"></i> Pencatatan Pembayaran</button>
    </form>
</div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-money-bill-wave"></i> Riwayat Pembayaran</h2>

    <form method="GET" action="pembayaran_toko.php" class="admin-filter-form">
        <select name="toko_id" class="admin-filter-select" aria-label="Filter toko">
            <option value="0">Semua toko</option>
            <?php foreach ($daftar_toko as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= $f_toko_id === (int) $t['id'] ? 'selected' : '' ?>>
                    <?= e($t['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="bulan" class="admin-filter-select" aria-label="Filter bulan">
            <option value="0">Semua bulan</option>
            <?php foreach ($nama_bulan as $no => $nm): ?>
                <option value="<?= $no ?>" <?= $f_bulan === $no ? 'selected' : '' ?>><?= e($nm) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="tahun" class="admin-filter-select" min="2000" max="2100"
               value="<?= $f_tahun > 0 ? (int) $f_tahun : (int) date('Y') ?>" aria-label="Filter tahun">
        <select name="status" class="admin-filter-select" aria-label="Filter status">
            <option value="semua" <?= $f_status === 'semua' ? 'selected' : '' ?>>Semua status</option>
            <option value="tercatat" <?= $f_status === 'tercatat' ? 'selected' : '' ?>>Tercatat (aktif)</option>
            <option value="batal" <?= $f_status === 'batal' ? 'selected' : '' ?>>Batal</option>
        </select>
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Terapkan</button>
        <a href="pembayaran_toko.php" class="btn katalog">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
        <div class="admin-empty">
            <i class="fas fa-inbox"></i>
            <p class="admin-muted">Belum ada pembayaran dengan kombinasi filter saat ini.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Toko</th>
                        <th class="text-right">Nominal</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th>Admin</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><strong><?= e($r['no_transaksi']) ?></strong></td>
                            <td><?= e($r['tanggal']) ?></td>
                            <td><?= e($r['toko_nama']) ?></td>
                            <td class="text-right">Rp<?= number_format((float) $r['jumlah'], 2, ',', '.') ?></td>
                            <td><?= e($r['metode']) ?></td>
                            <td>
                                <?php if ((string) $r['status'] === 'tercatat'): ?>
                                    <span class="admin-badge admin-badge-ok">Tercatat</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-habis">Batal</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e((string) ($r['catatan'] ?? '')) ?></td>
                            <td><?= e($r['admin_nama']) ?></td>
                            <td class="text-center">
                                <?php if ((string) $r['status'] === 'tercatat'): ?>
                                    <form method="POST" action="pembayaran_toko.php"
                                          onsubmit="return confirm('Batal pembayaran <?= e($r['no_transaksi']) ?>? Saldo piutang akan bertambah kembali.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('pembayaran_batal_' . (int) $r['id'])) ?>">
                                        <input type="hidden" name="aksi" value="batal">
                                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                        <button type="submit" class="admin-btn-sm admin-btn-merah">Batalkan</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
