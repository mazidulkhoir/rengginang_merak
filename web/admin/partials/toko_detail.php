<?php
/**
 * Detail stok per toko.
 * Variabel: $toko (array), $produk_rows (array), $pesan (?array)
 */
$toko        = (array) ($toko ?? []);
$produk_rows = (array) ($produk_rows ?? []);
$pesan       = $pesan ?? null;

$total_titipan = 0.0;
$total_stok_toko = 0;
foreach ($produk_rows as $r) {
    $harga = (float) $r['harga'];
    $nilai = $harga > 0 ? (int) $r['stok_toko'] * $harga : 0.0;
    $total_titipan += $nilai;
    $total_stok_toko += (int) $r['stok_toko'];
}
?>
<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<?php if ((int) $toko['aktif'] !== 1): ?>
    <div class="admin-alert admin-alert-info">Toko ini sedang nonaktif.</div>
<?php endif; ?>

<div class="admin-stats">
    <div class="admin-stat teal">
        <p class="label">Ringkasan &mdash; <?= e($toko['nama']) ?></p>
        <p class="value"><?= count($produk_rows) ?></p>
        <p class="hint">produk dengan harga kesepakatan</p>
    </div>
    <div class="admin-stat teal">
        <p class="label">Total Stok Mitra</p>
        <p class="value"><?= number_format($total_stok_toko, 0, ',', '.') ?></p>
        <p class="hint">bungkus saat ini</p>
    </div>
    <div class="admin-stat teal">
        <p class="label">Nilai Stok Titipan</p>
        <p class="value">Rp<?= number_format((int) round($total_titipan), 0, ',', '.') ?></p>
        <p class="hint">info, bukan pendapatan</p>
    </div>
</div>

<div class="admin-card">
    <h2><i class="fas fa-boxes-stacked"></i> Detail Stok &mdash; <?= e($toko['nama']) ?></h2>
    <p class="admin-muted">
        Produk mitra titip jual saat ini hanya <strong>Rengginang Matang 150 gram (10 biji)</strong>.
        Harga kesepakatan diatur dari halaman <strong>Harga</strong>; perubahan harga tidak
        menyentuh harga katalog publik dan tidak mengubah nilai transaksi lama.
    </p>

    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="text-center">Stok di Toko</th>
                    <th>Harga Kesepakatan</th>
                    <th class="text-right">Nilai Stok Titipan (info)</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($produk_rows)): ?>
                    <tr>
                        <td colspan="5">
                            <div class="admin-empty">
                                <i class="fas fa-box-open"></i>
                                <p class="admin-muted">Belum ada harga kesepakatan untuk toko ini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($produk_rows as $r):
                        $stok_toko = (int) $r['stok_toko'];
                        $harga     = (float) $r['harga'];
                        $nilai     = $harga > 0 ? $stok_toko * $harga : 0.0;
                    ?>
                        <tr>
                            <td><?= e($r['nama']) ?> (<?= (int) $r['berat_gram'] ?> g)</td>
                            <td class="text-center"><strong><?= number_format($stok_toko, 0, ',', '.') ?></strong> bungkus</td>
                            <td>
                                <?php if ($harga > 0): ?>
                                    Rp<?= number_format($harga, 0, ',', '.') ?>
                                    <?php if ((int) $r['harga_terkonfirmasi'] === 1): ?>
                                        <span class="admin-badge admin-badge-ok">Terkonfirmasi</span>
                                    <?php else: ?>
                                        <span class="admin-badge admin-badge-habis">Belum dikonfirmasi</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="admin-muted">belum diatur</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">Rp<?= number_format($nilai, 0, ',', '.') ?></td>
                            <td class="text-right"><a href="toko.php?aksi=harga&id=<?= (int) $toko['id'] ?>" class="btn katalog admin-btn-sm">Ubah Harga</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!empty($produk_rows)): ?>
                        <tr>
                            <td colspan="3" class="text-right"><strong>Total nilai stok titipan</strong></td>
                            <td class="text-right"><strong>Rp<?= number_format($total_titipan, 0, ',', '.') ?></strong></td>
                            <td></td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card">
    <h2><i class="fas fa-pen-to-square"></i> Koreksi Stok Toko</h2>
    <p class="admin-muted">
        Koreksi adalah penyesuaian resmi (bukan penimpaan riwayat). Setiap koreksi
        tercatat dengan tanggal, jumlah, alasan, dan admin pelaksana; koreksi hanya
        menyesuaikan stok toko, bila barang fisik benar-benar mengalir gunakan
        retur atau restock.
    </p>

    <?php if (empty($produk_rows)): ?>
        <div class="admin-empty">
            <i class="fas fa-code-branch"></i>
            <p class="admin-muted">Koreksi butuh produk dengan harga kesepakatan terlebih dahulu.</p>
        </div>
    <?php else: ?>
        <form method="POST" action="toko.php" onsubmit="return confirm('Simpan koreksi stok ini? Koreksi tercatat permanen dengan nama admin pelaksana.');">
            <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
            <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('koreksi_stok')) ?>">
            <input type="hidden" name="aksi" value="koreksi_stok">
            <input type="hidden" name="toko_id" value="<?= (int) $toko['id'] ?>">

            <div class="admin-table-wrapper admin-form-form">
                <table class="admin-table admin-form">
                    <tbody>
                        <tr>
                            <th scope="row">Produk</th>
                            <td>
                                <select name="produk_id" required>
                                    <?php foreach ($produk_rows as $r): ?>
                                        <option value="<?= (int) $r['id'] ?>"><?= e($r['nama']) ?> (<?= (int) $r['berat_gram'] ?> g)</option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Arah</th>
                            <td>
                                <select name="arah" required>
                                    <option value="tambah">Tambah (stok toko bertambah)</option>
                                    <option value="kurang">Kurang (stok toko berkurang)</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Jumlah bungkus</th>
                            <td><input type="number" name="jumlah" min="1" step="1" required></td>
                        </tr>
                        <tr>
                            <th scope="row">Tanggal koreksi</th>
                            <td><input type="date" name="tanggal" value="<?= e(date('Y-m-d')) ?>" required></td>
                        </tr>
                        <tr>
                            <th scope="row">Alasan (wajib)</th>
                            <td><input type="text" name="alasan" maxlength="255" required placeholder="mis. hitung ulang fisik dengan toko"></td>
                        </tr>
                        <tr>
                            <th scope="row">Konfirmasi password admin</th>
                            <td><input type="password" name="password" maxlength="128" required autocomplete="current-password"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="admin-actions">
                <button type="submit" class="btn pesan"><i class="fas fa-clipboard-check"></i> Simpan Koreksi</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="admin-actions">
    <a href="toko.php?aksi=riwayat&id=<?= (int) $toko['id'] ?>" class="btn katalog"><i class="fas fa-clock-rotate-left"></i> Riwayat Transaksi</a>
    <a href="toko.php?aksi=restock&id=<?= (int) $toko['id'] ?>" class="btn pesan"><i class="fas fa-truck-ramp-box"></i> Restock</a>
    <a href="toko.php" class="btn katalog"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Toko</a>
</div>
