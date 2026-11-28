<?php
/**
 * Form pencatatan retur mitra (retur penjualan / retur stok).
 * Variabel: $pesan (?array), $daftar_toko (array), $toko_id_form (int),
 *           $jenis_form ('stok'|'penjualan'), $pasangan (array),
 *           $penjualan_div (array penjualan terverifikasi yang belum fully diretur)
 */
$pesan          = $pesan ?? null;
$daftar_toko    = (array) ($daftar_toko ?? []);
$toko_id_form   = (int) ($toko_id_form ?? 0);
$jenis_form     = (string) ($jenis_form ?? 'stok');
$pasangan       = (array) ($pasangan ?? []);
$penjualan_div  = (array) ($penjualan_div ?? []);
?>
<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-rotate-left"></i> Catat Retur Mitra</h2>
    <p class="admin-muted">
        <strong>Retur penjualan</strong>: barang yang telah lapor terjual dan kini dikembalikan pelanggan; nilai potongan
        mengikuti harga saat penjualan terkait. <strong>Retur stok</strong>: barang titipan yang belum terjual dan
        dikembalikan ke pusat; retur stok <strong>layak</strong> menambah stok pusat saat diverifikasi, kondisi
        <strong>rusak</strong> tidak. Retur yang belum diverifikasi tidak mengubah stok maupun omzet.
    </p>

    <form method="GET" action="retur_toko.php" class="admin-filter-form">
        <input type="hidden" name="aksi" value="form">
        <input type="hidden" name="jenis" value="<?= e($jenis_form) ?>">
        <select name="toko_id" class="admin-filter-select" onchange="this.form.submit();">
            <option value="">-- Pilih toko --</option>
            <?php foreach ($daftar_toko as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= $toko_id_form === (int) $t['id'] ? 'selected' : '' ?>>
                    <?= e($t['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($toko_id_form > 0): ?>
            <a href="retur_toko.php" class="btn katalog">Pilih lain</a>
        <?php endif; ?>
    </form>

    <?php if ($toko_id_form > 0): ?>
        <div class="admin-filter-form admin-filter-sub">
            <a href="retur_toko.php?aksi=form&toko_id=<?= $toko_id_form ?>&jenis=stok"
               class="btn <?= $jenis_form === 'stok' ? 'pesan' : 'katalog' ?>">Retur Stok (titipan kembali)</a>
            <a href="retur_toko.php?aksi=form&toko_id=<?= $toko_id_form ?>&jenis=penjualan"
               class="btn <?= $jenis_form === 'penjualan' ? 'pesan' : 'katalog' ?>">Retur Penjualan (barang terjual dikembalikan)</a>
        </div>

        <form method="POST" action="retur_toko.php">
            <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
            <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('retur_catat')) ?>">
            <input type="hidden" name="aksi" value="catat">
            <input type="hidden" name="toko_id" value="<?= $toko_id_form ?>">
            <input type="hidden" name="jenis" value="<?= e($jenis_form) ?>">

            <div class="admin-table-wrapper admin-form-form">
                <table class="admin-table admin-form">
                    <tbody>
                        <?php if ($jenis_form === 'penjualan'): ?>
                            <tr>
                                <th scope="row"><label for="rt-penjualan">Penjualan Terverifikasi</label></th>
                                <td>
                                    <?php if (empty($penjualan_div)): ?>
                                        <span class="admin-muted">Belum ada penjualan terverifikasi yang dapat diretur untuk toko ini.</span>
                                        <input type="hidden" name="penjualan_toko_id" value="0">
                                    <?php else: ?>
                                        <select name="penjualan_toko_id" id="rt-penjualan" required>
                                            <option value="">-- Pilih transaksi penjualan --</option>
                                            <?php foreach ($penjualan_div as $pn): ?>
                                                <option value="<?= (int) $pn['id'] ?>" data-produk="<?= (int) $pn['produk_id'] ?>">
                                                    <?= e($pn['no_transaksi']) ?> &mdash; <?= e(date('d-m-Y', strtotime((string) $pn['tanggal']))) ?>
                                                    &mdash; <?= (int) $pn['qty_terjual'] ?> bungkus
                                                    &mdash; Rp<?= number_format((float) $pn['harga_sepakatan_snapshot'], 0, ',', '.') ?>
                                                    / bungkus &mdash; sisa dapat diretur: <?= (int) $pn['sisa_retur'] ?> bungkus
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="rt-produk-jual">Produk (ikut penjualan)</label></th>
                                <td>
                                    <?php $parent0 = $penjualan_div[0] ?? null; ?>
                                    <select name="produk_id" id="rt-produk-jual" required>
                                        <?php if ($parent0 === null): ?>
                                            <option value="">--</option>
                                        <?php else: ?>
                                            <?php foreach ($pasangan as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>">
                                                    <?= e($p['nama']) ?> (<?= (int) $p['berat_gram'] ?> g) &mdash;
                                                    Rp<?= number_format((float) $p['harga_sepakatan'], 0, ',', '.') ?> / bungkus
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                    <span class="admin-muted" style="font-size:11px;">
                                        Produk harus sama dengan transaksi penjualan yang dipilih.
                                    </span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <th scope="row"><label for="rt-produk">Produk Titipan</label></th>
                                <td>
                                    <?php if (empty($pasangan)): ?>
                                        <span class="admin-muted">Belum ada produk titipan dengan harga terkonfirmasi untuk toko ini.</span>
                                        <input type="hidden" name="produk_id" value="0">
                                    <?php else: ?>
                                        <select name="produk_id" id="rt-produk" required>
                                            <option value="">-- Pilih produk --</option>
                                            <?php foreach ($pasangan as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>">
                                                    <?= e($p['nama']) ?> (<?= (int) $p['berat_gram'] ?> g) &mdash;
                                                    stok mitra: <?= max(0, (int) $p['stok_resmi']) ?> bungkus
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <th scope="row"><label for="rt-tanggal">Tanggal Retur</label></th>
                            <td>
                                <input type="date" name="tanggal" id="rt-tanggal" value="<?= e(date('Y-m-d')) ?>" required>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="rt-jumlah">Jumlah Retur (bungkus)</label></th>
                            <td>
                                <input type="number" name="qty" id="rt-jumlah" min="1" step="1" required
                                       class="admin-filter-input" style="max-width:120px;">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="rt-kondisi">Kondisi Barang</label></th>
                            <td>
                                <select name="kondisi" id="rt-kondisi">
                                    <option value="layak">Layak jual</option>
                                    <option value="rusak">Rusak</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="rt-catatan">Catatan</label></th>
                            <td>
                                <input type="text" name="catatan" id="rt-catatan" maxlength="255"
                                       class="admin-filter-input" style="max-width:400px;"
                                       placeholder="Opsional, mis. kemasan rusak saat dipos">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <?php if ($jenis_form === 'penjualan' && empty($penjualan_div)): ?>
                <button type="submit" class="btn pesan" disabled style="opacity:.5;">Catat Retur</button>
            <?php else: ?>
                <button type="submit" class="btn pesan"><i class="fas fa-save"></i> Catat Retur</button>
            <?php endif; ?>
            <a href="retur_toko.php" class="btn katalog">Batal</a>
        </form>
        <?php if ($jenis_form === 'penjualan'): ?>
            <p class="admin-muted" style="margin-top:8px;">
                Pilih produk sesuai transaksi penjualan; server menolak produk yang tidak cocok.
                Total retur untuk satu penjualan tidak boleh melebihi jumlah terjual.
            </p>
        <?php endif; ?>
    <?php endif; ?>
</div>
