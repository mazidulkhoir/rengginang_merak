<?php
/**
 * Form restock (pengiriman barang ke toko).
 * Variabel: $toko (array|null), $daftar_toko (array), $pasangan (array), $pesan (?array)
 */
$toko        = $toko ?? null;
$daftar_toko = (array) ($daftar_toko ?? []);
$pasangan    = (array) ($pasangan ?? []);
$pesan       = $pesan ?? null;
?>
<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-truck-ramp-box"></i> Restock — Kirim Barang ke Toko</h2>
    <p class="admin-muted">
        Restock mencatat pengiriman barang ke toko dan menambah stok tercatat di toko.
        Restock <strong>bukan pendapatan penjualan</strong> (model titip jual).
        Setiap restock mendapat nomor transaksi unik.
        Pilihan produk mitra saat ini hanya <strong>Rengginang Matang 150 gram</strong> (10 biji).
    </p>

    <form method="POST" action="toko.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('restock')) ?>">
        <input type="hidden" name="aksi" value="restock">

        <div class="form-group">
            <label>Toko Tujuan</label>
            <?php if ($toko): ?>
                <input type="hidden" name="toko_id" value="<?= (int) $toko['id'] ?>">
                <p><strong><?= e($toko['nama']) ?></strong></p>
            <?php else: ?>
                <select name="toko_id" required>
                    <option value="">-- Pilih toko --</option>
                    <?php foreach ($daftar_toko as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"><?= e($t['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>Produk (harga kesepakatan harus terkonfirmasi)</label>
            <?php if (!empty($pasangan)): ?>
                <select name="produk_id" required>
                    <option value="">-- Pilih produk --</option>
                    <?php foreach ($pasangan as $p): ?>
                        <option value="<?= (int) $p['produk_id'] ?>">
                            <?= e($p['nama']) ?> (<?= (int) $p['berat_gram'] ?> g) &mdash;
                            Rp<?= number_format((float) $p['harga_sepakatan'], 0, ',', '.') ?>
                            / bungkus
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <div class="admin-alert admin-alert-error">
                    Belum ada produk dengan harga kesepakatan terkonfirmasi untuk toko ini.
                    Atur harga lalu tekan <strong>Konfirmasi</strong> di halaman Harga terlebih dahulu.
                </div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="tanggal">Tanggal Pengiriman</label>
            <input type="date" id="tanggal" name="tanggal" value="<?= e(date('Y-m-d')) ?>" required>
        </div>

        <div class="form-group">
            <label for="qty">Jumlah Bungkus Dikirim</label>
            <input type="number" id="qty" name="qty" min="1" step="1" required placeholder="mis. 20">
        </div>

        <div class="form-group">
            <label for="catatan">Catatan</label>
            <textarea id="catatan" name="catatan" rows="2" maxlength="255" placeholder="opsional"></textarea>
        </div>

        <button type="submit" class="btn pesan" <?= (empty($pasangan)) ? 'disabled' : '' ?>>
            <i class="fas fa-truck-fast"></i> Catat Restock
        </button>
        <a href="<?= $toko ? 'toko.php?aksi=detail&id=' . (int) $toko['id'] : 'toko.php' ?>" class="btn katalog">Batal</a>
    </form>
</div>
