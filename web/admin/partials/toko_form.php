<?php
/**
 * Form tambah / edit toko.
 * Variabel: $mode ('tambah'|'edit'), $nilai (array), $errors (array), $toko_id (int|null)
 */
$mode = $mode ?? 'tambah';
$nilai = array_merge([
    'nama'          => '',
    'kontak_person' => '',
    'no_wa'         => '',
    'alamat'        => '',
    'catatan'        => '',
    'aktif'         => '1',
], (array) ($nilai ?? []));
$errors  = (array) ($errors ?? []);
$toko_id = $toko_id ?? null;

require_once __DIR__ . '/header.php';
?>
<div class="admin-card">
    <h2>
        <i class="fas fa-<?= $mode === 'edit' ? 'pen-to-square' : 'plus' ?>"></i>
        <?= $mode === 'edit' ? 'Ubah Toko / Mitra' : 'Tambah Toko / Mitra' ?>
    </h2>

    <?php if (!empty($errors['_general'])): ?>
        <div class="admin-alert admin-alert-error"><?= e($errors['_general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="toko.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="aksi" value="<?= $mode === 'edit' ? 'update' : 'simpan' ?>">
        <?php if ($mode === 'edit'): ?>
            <input type="hidden" name="id" value="<?= (int) $toko_id ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="nama">Nama Toko (wajib)</label>
            <input type="text" id="nama" name="nama" value="<?= e($nilai['nama']) ?>" maxlength="100" required>
            <?php if (!empty($errors['nama'])): ?>
                <p class="admin-error-text"><?= e($errors['nama']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="kontak_person">Kontak Person</label>
            <input type="text" id="kontak_person" name="kontak_person" value="<?= e($nilai['kontak_person']) ?>" maxlength="100">
        </div>

        <div class="form-group">
            <label for="no_wa">Nomor WhatsApp</label>
            <input type="text" id="no_wa" name="no_wa" value="<?= e($nilai['no_wa']) ?>" maxlength="20" placeholder="08xxxxxxxxxx">
        </div>

        <div class="form-group">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat" rows="3" maxlength="500"><?= e($nilai['alamat']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="catatan">Catatan</label>
            <textarea id="catatan" name="catatan" rows="2" maxlength="1000"><?= e($nilai['catatan']) ?></textarea>
        </div>

        <div class="form-group">
            <label>Jenis Kerja Sama</label>
            <p class="admin-muted">
                Saat ini sistem hanya mendukung <strong>titip jual</strong> (konsinyasi).
            </p>
            <input type="hidden" name="jenis_kerja_sama" value="titip_jual">
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="aktif" value="1" <?= (int) $nilai['aktif'] === 1 ? 'checked' : '' ?>>
                Toko aktif
            </label>
        </div>

        <button type="submit" class="btn pesan">
            <i class="fas fa-save"></i> <?= $mode === 'edit' ? 'Simpan Perubahan' : 'Tambah Toko' ?>
        </button>
        <a href="toko.php" class="btn katalog">Batal</a>
    </form>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
