<?php
/**
 * Halaman placeholder untuk fitur yang belum diimplementasikan.
 * Variabel yang diperlukan: $judul, $deskripsi (opsional).
 */
require_once __DIR__ . '/header.php';
?>
<div class="admin-card">
    <div class="admin-empty">
        <i class="fas fa-person-digging"></i>
        <h2 style="justify-content:center;"><?= e($judul ?? 'Fitur') ?></h2>
        <p class="admin-muted" style="max-width:520px;margin:0 auto 4px;">
            <?= e($deskripsi ?? 'Fitur ini sedang dalam pengembangan.') ?>
        </p>
        <p class="admin-muted" style="max-width:520px;margin:0 auto 16px;">
            Halaman ini disiapkan sebagai bagian dari tahap implementasi berikutnya.
        </p>
        <a href="dashboard.php" class="btn katalog"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
