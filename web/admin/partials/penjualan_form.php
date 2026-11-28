<?php
/**
 * Form pencatatan laporan penjualan mitra.
 * Variabel: $pesan (?array), $daftar_toko (array), $toko_id_form (int),
 *           $pasangan (array pasangan produk mitra Milik toko)
 */
$pesan        = $pesan ?? null;
$daftar_toko  = (array) ($daftar_toko ?? []);
$toko_id_form = (int) ($toko_id_form ?? 0);
$pasangan     = (array) ($pasangan ?? []);
$toko_pilih   = null;
foreach ($daftar_toko as $t) {
    if ((int) $t['id'] === $toko_id_form) {
        $toko_pilih = $t;
        break;
    }
}
?>
<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-receipt"></i> Lapor Penjualan Mitra</h2>
    <p class="admin-muted">
        Laporan penjualan toko dibuat manual oleh admin berdasarkan kabar dari mitra.
        Laporan berstatus <strong>Tercatat</strong> belum dihitung sebagai omzet;
        omzet resmi muncul setelah <strong>Diverifikasi</strong>. Harga memakai harga
        kesepakatan terkonfirmasi toko pada saat pencatatan. Produk mitra saat ini
        hanya <strong>Rengginang Matang 150 gram</strong> (10 biji).
    </p>

    <form method="GET" action="penjualan_toko.php" class="admin-filter-form">
        <input type="hidden" name="aksi" value="form">
        <select name="toko_id" class="admin-filter-select" onchange="this.form.submit();">
            <option value="">-- Pilih toko --</option>
            <?php foreach ($daftar_toko as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= $toko_id_form === (int) $t['id'] ? 'selected' : '' ?>>
                    <?= e($t['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($toko_id_form > 0): ?>
            <a href="penjualan_toko.php" class="btn katalog">Pilih lain</a>
        <?php endif; ?>
    </form>

    <?php if ($toko_id_form > 0): ?>
        <?php if (empty($pasangan)): ?>
            <div class="admin-alert admin-alert-error">
                Belum ada produk Rengginang Matang 150 gram dengan harga kesepakatan terkonfirmasi
                untuk toko ini. Atur harga di Toko/Mitra terlebih dahulu.
            </div>
        <?php else: ?>
            <form method="POST" action="penjualan_toko.php">
                <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('penjualan_catat')) ?>">
                <input type="hidden" name="aksi" value="catat">
                <input type="hidden" name="toko_id" value="<?= $toko_id_form ?>">

                <div class="admin-table-wrapper admin-form-form">
                    <table class="admin-table admin-form">
                        <tbody>
                            <tr>
                                <th scope="row"><label for="pj-produk">Produk</label></th>
                                <td>
                                    <select name="produk_id" id="pj-produk" required>
                                        <option value="">-- Pilih produk --</option>
                                        <?php foreach ($pasangan as $p): ?>
                                            <option value="<?= (int) $p['id'] ?>" data-stok="<?= (int) $p['stok_resmi'] ?>">
                                                <?= e($p['nama']) ?> (<?= (int) $p['berat_gram'] ?> g) &mdash;
                                                Rp<?= number_format((float) $p['harga_sepakatan'], 0, ',', '.') ?>
                                                / bungkus &mdash; stok mitra: <?= max(0, (int) $p['stok_resmi']) ?> bungkus
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="pj-tanggal">Tanggal Laporan</label></th>
                                <td>
                                    <input type="date" name="tanggal" id="pj-tanggal"
                                           value="<?= e(date('Y-m-d')) ?>" required>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="pj-jumlah">Jumlah Terjual (bungkus)</label></th>
                                <td>
                                    <input type="number" name="qty_terjual" id="pj-jumlah" min="1" step="1" required
                                           class="admin-filter-input" style="max-width:120px;">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="pj-catatan">Catatan</label></th>
                                <td>
                                    <input type="text" name="catatan" id="pj-catatan" maxlength="255"
                                           class="admin-filter-input" style="max-width:400px;"
                                           placeholder="Opsional, mis. laporan WA dari pemilik toko">
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="btn pesan"><i class="fas fa-save"></i> Catat Laporan</button>
                <a href="penjualan_toko.php" class="btn katalog">Batal</a>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
