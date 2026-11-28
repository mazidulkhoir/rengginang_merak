<?php
/**
 * Form tambah / edit produk.
 * Variabel: $mode ('tambah'|'edit'), $nilai (array), $errors (array),
 *           $kategori (array), $produk_id (int|null)
 */
$mode = $mode ?? 'tambah';
$nilai = array_merge([
    'nama'         => '',
    'kategori_id'  => '',
    'berat_gram'   => '',
    'harga'        => '',
    'deskripsi'    => '',
    'aktif'        => '1',
], (array) ($nilai ?? []));
$errors   = (array) ($errors ?? []);
$kategori = (array) ($kategori ?? []);
$produk_id = $produk_id ?? null;

require_once __DIR__ . '/header.php';
?>
<div class="admin-card">
    <h2>
        <i class="fas fa-<?= $mode === 'edit' ? 'pen-to-square' : 'plus' ?>"></i>
        <?= $mode === 'edit' ? 'Ubah Produk' : 'Tambah Produk' ?>
    </h2>

    <?php if (!empty($errors['_general'])): ?>
        <div class="admin-alert admin-alert-error"><?= e($errors['_general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="produk.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="aksi" value="<?= $mode === 'edit' ? 'update' : 'simpan' ?>">
        <?php if ($mode === 'edit'): ?>
            <input type="hidden" name="id" value="<?= (int) $produk_id ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="nama">Nama Produk</label>
            <input type="text" id="nama" name="nama" value="<?= e($nilai['nama']) ?>" maxlength="100" required>
            <?php if (!empty($errors['nama'])): ?>
                <p class="admin-error-text"><?= e($errors['nama']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $nilai['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>>
                        <?= e($k['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['kategori_id'])): ?>
                <p class="admin-error-text"><?= e($errors['kategori_id']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="berat_gram">Berat (gram)</label>
            <input type="number" id="berat_gram" name="berat_gram" value="<?= e($nilai['berat_gram']) ?>" min="1" step="1" required>
            <?php if (!empty($errors['berat_gram'])): ?>
                <p class="admin-error-text"><?= e($errors['berat_gram']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="harga">Harga (Rp)</label>
            <input type="text" id="harga" name="harga" value="<?= e($nilai['harga']) ?>" inputmode="decimal" required>
            <p class="admin-muted">Masukkan angka tanpa pemisah ribuan, contoh: 14000</p>
            <?php if (!empty($errors['harga'])): ?>
                <p class="admin-error-text"><?= e($errors['harga']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"><?= e($nilai['deskripsi']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="foto">Foto Produk</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
            <p class="admin-muted">
                Format JPG, JPEG, PNG, atau WebP. Maksimal 2 MB.
                <?= $mode === 'edit' ? 'Kosongkan bila tidak ingin mengganti foto.' : '' ?>
            </p>
            <?php if (!empty($errors['foto'])): ?>
                <p class="admin-error-text"><?= e($errors['foto']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="aktif" value="1" <?= (int) $nilai['aktif'] === 1 ? 'checked' : '' ?>>
                Produk aktif (tampil di katalog)
            </label>
        </div>

        <button type="submit" class="btn pesan">
            <i class="fas fa-save"></i> <?= $mode === 'edit' ? 'Simpan Perubahan' : 'Tambah Produk' ?>
        </button>
        <a href="produk.php" class="btn katalog">Batal</a>
    </form>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
