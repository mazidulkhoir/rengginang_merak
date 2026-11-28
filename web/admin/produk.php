<?php
declare(strict_types=1);

/**
 * Manajemen Produk Admin.
 *
 * Fitur: daftar, tambah, edit, aktif/nonaktif, pencarian & filter.
 * Menggunakan tabel `produk` dan `kategori` yang sudah ada.
 * Tidak menyediakan input stok (dikelola modul persediaan terpisah).
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

$judul        = 'Manajemen Produk';
$halaman_aktif = 'produk.php';

require_once __DIR__ . '/db.php';

/* ============================================================
   Helper
   ============================================================ */

function produk_simpan_flash(array $data): void
{
    $_SESSION['produk_flash'] = $data;
}

function produk_ambil_flash(): ?array
{
    if (isset($_SESSION['produk_flash'])) {
        $data = $_SESSION['produk_flash'];
        unset($_SESSION['produk_flash']);
        return $data;
    }
    return null;
}

/**
 * Validasi dan simpan file foto.
 * Mengembalikan path relatif (contoh: assets/foto/xxx.jpg) atau null bila gagal.
 * Foto lama TIDAK dihapus.
 */
function produk_validasi_foto(array $file, bool $wajib, ?string $lama, string &$pesan): ?string
{
    if (!isset($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($wajib) {
            $pesan = 'Foto produk wajib diunggah.';
            return null;
        }
        return $lama;
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $pesan = 'Gagal mengunggah foto produk.';
        return null;
    }

    if ((int) $file['size'] === 0) {
        $pesan = 'File foto yang diunggah kosong.';
        return null;
    }

    if ((int) $file['size'] > 2 * 1024 * 1024) {
        $pesan = 'Ukuran foto maksimal 2 MB.';
        return null;
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        $pesan = 'File yang diunggah bukan gambar yang valid.';
        return null;
    }

    $ekstensi = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!isset($ekstensi[$info[2]])) {
        $pesan = 'Format foto harus JPG, JPEG, PNG, atau WebP.';
        return null;
    }

    $nama_file = 'produk_' . bin2hex(random_bytes(8)) . '.' . $ekstensi[$info[2]];
    $tujuan    = __DIR__ . '/../assets/foto/' . $nama_file;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        $pesan = 'Gagal menyimpan foto di server.';
        return null;
    }

    return 'assets/foto/' . $nama_file;
}

/**
 * Simpan data produk (tambah / update).
 * Mengembalikan array dengan kunci: ok, pesan, errors, input, id.
 */
function produk_proses_simpan(PDO $pdo, string $mode): array
{
    $errors = [];
    $input  = $_POST;

    $id          = (int) ($_POST['id'] ?? 0);
    $nama        = trim((string) ($_POST['nama'] ?? ''));
    $kategori_id = (int) ($_POST['kategori_id'] ?? 0);
    $berat       = (string) ($_POST['berat_gram'] ?? '');
    $harga       = (string) ($_POST['harga'] ?? '');
    $deskripsi   = trim((string) ($_POST['deskripsi'] ?? ''));
    $aktif       = isset($_POST['aktif']) ? 1 : 0;

    // --- Validasi nama ---
    if ($nama === '') {
        $errors['nama'] = 'Nama produk wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors['nama'] = 'Nama produk maksimal 100 karakter.';
    }

    // --- Validasi kategori berdasarkan ID yang benar-benar ada ---
    $kategori_valid = false;
    try {
        $stmt = $pdo->prepare('SELECT id FROM kategori WHERE id = ?');
        $stmt->execute([$kategori_id]);
        $kategori_valid = (bool) $stmt->fetch();
    } catch (\Throwable $e) {
        $errors['kategori_id'] = 'Gagal memvalidasi kategori.';
    }
    if (!$kategori_valid && !isset($errors['kategori_id'])) {
        $errors['kategori_id'] = 'Kategori tidak valid.';
    }

    // --- Validasi berat: bilangan bulat positif ---
    if (!preg_match('/^\d+$/', $berat) || (int) $berat <= 0) {
        $errors['berat_gram'] = 'Berat harus bilangan bulat positif (gram).';
    }

    // --- Validasi harga: lebih besar dari nol ---
    $harga_bersih = str_replace(',', '.', $harga);
    if (!is_numeric($harga_bersih) || (float) $harga_bersih <= 0) {
        $errors['harga'] = 'Harga harus lebih besar dari nol.';
    }

    // --- Validasi foto ---
    $foto_lama = null;
    if ($mode === 'update' && $id > 0) {
        try {
            $stmt = $pdo->prepare('SELECT foto_url FROM produk WHERE id = ?');
            $stmt->execute([$id]);
            $foto_lama = $stmt->fetchColumn() ?: null;
        } catch (\Throwable $e) {
            $errors['_general'] = 'Gagal membaca data produk.';
        }
    }

    $pesan_upload = '';
    $foto_url = produk_validasi_foto($_FILES['foto'] ?? [], $mode === 'tambah', $foto_lama, $pesan_upload);
    if ($foto_url === null && !isset($errors['foto'])) {
        $errors['foto'] = $pesan_upload;
    }

    if (!empty($errors)) {
        return [
            'ok'     => false,
            'pesan'  => 'Periksa kembali data yang diisi.',
            'errors' => $errors,
            'input'  => $input,
            'id'     => $mode === 'update' ? $id : null,
        ];
    }

    try {
        if ($mode === 'update') {
            $stmt = $pdo->prepare(
                'UPDATE produk
                 SET nama = ?, kategori_id = ?, berat_gram = ?, harga = ?, deskripsi = ?, foto_url = ?, aktif = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $nama,
                $kategori_id,
                (int) $berat,
                (float) $harga_bersih,
                $deskripsi,
                $foto_url,
                $aktif,
                $id,
            ]);
            $ok_id = $id;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO produk (kategori_id, nama, berat_gram, harga, deskripsi, foto_url, stok, aktif)
                 VALUES (?, ?, ?, ?, ?, ?, 0, ?)'
            );
            $stmt->execute([
                $kategori_id,
                $nama,
                (int) $berat,
                (float) $harga_bersih,
                $deskripsi,
                $foto_url,
                $aktif,
            ]);
            $ok_id = (int) $pdo->lastInsertId();
        }

        return [
            'ok'    => true,
            'pesan' => $mode === 'update' ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.',
            'id'    => $ok_id,
        ];
    } catch (\Throwable $e) {
        error_log('Kesalahan simpan produk: ' . $e->getMessage());
        return [
            'ok'     => false,
            'pesan'  => 'Gagal menyimpan produk ke database.',
            'errors' => [],
            'input'  => $input,
            'id'     => $mode === 'update' ? $id : null,
        ];
    }
}

/* ============================================================
   Proses POST (semua perubahan data)
   ============================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');
    $csrf = (string) ($_POST['csrf_token'] ?? '');

    if (!admin_csrf_valid($csrf)) {
        admin_set_pesan('error', 'Sesi tidak valid. Silakan coba lagi.');
        header('Location: produk.php');
        exit;
    }

    if ($aksi === 'simpan' || $aksi === 'update') {
        $hasil = produk_proses_simpan($pdo, $aksi);

        if (!empty($hasil['ok'])) {
            admin_set_pesan('success', (string) $hasil['pesan']);
            header('Location: produk.php');
            exit;
        }

        produk_simpan_flash([
            'tipe'   => 'error',
            'pesan'  => (string) ($hasil['pesan'] ?? 'Periksa kembali data yang diisi.'),
            'errors' => (array) ($hasil['errors'] ?? []),
            'input'  => (array) ($hasil['input'] ?? []),
            'mode'   => $aksi === 'update' ? 'edit' : 'tambah',
            'id'     => $hasil['id'] ?? null,
        ]);

        $target = $aksi === 'update'
            ? 'produk.php?aksi=edit&id=' . (int) ($hasil['id'] ?? 0)
            : 'produk.php?aksi=tambah';
        header('Location: ' . $target);
        exit;
    }

    if ($aksi === 'nonaktifkan' || $aksi === 'aktifkan') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('UPDATE produk SET aktif = ? WHERE id = ?');
                $stmt->execute([$aksi === 'aktifkan' ? 1 : 0, $id]);
                admin_set_pesan(
                    'success',
                    $aksi === 'aktifkan' ? 'Produk diaktifkan kembali.' : 'Produk dinonaktifkan.'
                );
            } catch (\Throwable $e) {
                admin_set_pesan('error', 'Gagal mengubah status produk.');
                error_log('Kesalahan status produk: ' . $e->getMessage());
            }
        }
        header('Location: produk.php');
        exit;
    }

    admin_set_pesan('error', 'Aksi tidak dikenal.');
    header('Location: produk.php');
    exit;
}

/* ============================================================
   Data pendukung (untuk daftar & form)
   ============================================================ */

$flash = produk_ambil_flash();
$aksi_get = (string) ($_GET['aksi'] ?? '');

// Koneksi database gagal (tanpa detail internal).
if (!($pdo instanceof PDO)) {
    require_once __DIR__ . '/partials/header.php';
    echo '<div class="admin-alert admin-alert-error">Tidak dapat terhubung ke database. Perubahan tidak dapat disimpan.</div>';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

$kategori = [];
try {
    $kategori = $pdo->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
} catch (\Throwable $e) {
    admin_set_pesan('error', 'Gagal memuat data kategori.');
    error_log('Kesalahan kategori: ' . $e->getMessage());
}

/* ============================================================
   Tampilan form tambah / edit
   ============================================================ */

if ($aksi_get === 'tambah') {
    $mode  = 'tambah';
    $nilai = $flash['input'] ?? [];
    $errors = $flash['errors'] ?? [];
    require_once __DIR__ . '/partials/produk_form.php';
    exit;
}

if ($aksi_get === 'edit') {
    $id = (int) ($_GET['id'] ?? 0);
    $produk = null;
    try {
        $stmt = $pdo->prepare(
            'SELECT id, nama, kategori_id, berat_gram, harga, deskripsi, foto_url, aktif
             FROM produk WHERE id = ?'
        );
        $stmt->execute([$id]);
        $produk = $stmt->fetch();
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat data produk.');
        error_log('Kesalahan muat produk: ' . $e->getMessage());
    }

    if (!$produk) {
        admin_set_pesan('error', 'Produk tidak ditemukan.');
        header('Location: produk.php');
        exit;
    }

    $mode  = 'edit';
    $nilai = [
        'nama'        => $produk['nama'],
        'kategori_id' => $produk['kategori_id'],
        'berat_gram'  => $produk['berat_gram'],
        'harga'       => rtrim(rtrim(number_format((float) $produk['harga'], 2, '.', ''), '0'), '.'),
        'deskripsi'   => $produk['deskripsi'],
        'aktif'       => $produk['aktif'],
    ];
    $errors = [];
    require_once __DIR__ . '/partials/produk_form.php';
    exit;
}

/* ============================================================
   Tampilan daftar produk
   ============================================================ */

$cari           = trim((string) ($_GET['cari'] ?? ''));
$status         = (string) ($_GET['status'] ?? 'semua');
$kategori_filter = (int) ($_GET['kategori_id'] ?? 0);

if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
    $status = 'semua';
}

$sql = "SELECT p.id, p.nama, p.berat_gram, p.harga, p.foto_url, p.aktif,
               k.nama AS kategori
        FROM produk p
        JOIN kategori k ON k.id = p.kategori_id
        WHERE 1 = 1";
$params = [];

if ($cari !== '') {
    $sql .= ' AND p.nama LIKE ?';
    $params[] = '%' . $cari . '%';
}
if ($status === 'aktif') {
    $sql .= ' AND p.aktif = 1';
} elseif ($status === 'nonaktif') {
    $sql .= ' AND p.aktif = 0';
}
if ($kategori_filter > 0) {
    $sql .= ' AND p.kategori_id = ?';
    $params[] = $kategori_filter;
}
$sql .= ' ORDER BY p.aktif DESC, k.nama, p.nama';

$produk = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $produk = $stmt->fetchAll();
} catch (\Throwable $e) {
    admin_set_pesan('error', 'Gagal memuat daftar produk.');
    error_log('Kesalahan daftar produk: ' . $e->getMessage());
}

$pesan = admin_ambil_pesan();

require_once __DIR__ . '/partials/header.php';
?>

<?php if ($flash !== null && !empty($flash['pesan'])): ?>
    <div class="admin-alert admin-alert-<?= e($flash['tipe'] ?? 'error') ?>"><?= e($flash['pesan']) ?></div>
<?php elseif ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>

<div class="admin-card">
    <h2><i class="fas fa-box"></i> Daftar Produk</h2>

    <form method="GET" action="produk.php" class="admin-filter-form">
        <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama produk..." class="admin-filter-input">
        <select name="kategori_id" class="admin-filter-select">
            <option value="0">Semua Kategori</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $kategori_filter === (int) $k['id'] ? 'selected' : '' ?>>
                    <?= e($k['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="admin-filter-select">
            <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
            <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Terapkan</button>
        <a href="produk.php" class="btn katalog">Reset</a>
    </form>

    <a href="produk.php?aksi=tambah" class="btn pesan"><i class="fas fa-plus"></i> Tambah Produk</a>

    <?php if (empty($produk)): ?>
        <p class="admin-muted">Belum ada produk yang cocok.</p>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Berat</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produk as $p): ?>
                        <tr>
                            <td><?= (int) $p['id'] ?></td>
                            <td><img src="../<?= e($p['foto_url']) ?>" alt="<?= e($p['nama']) ?>" class="admin-thumb"></td>
                            <td><?= e($p['nama']) ?></td>
                            <td><?= e($p['kategori']) ?></td>
                            <td><?= (int) $p['berat_gram'] ?> gram</td>
                            <td>Rp <?= number_format((float) $p['harga'], 0, ',', '.') ?></td>
                            <td>
                                <?php if ((int) $p['aktif'] === 1): ?>
                                    <span class="admin-badge admin-badge-ok">Aktif</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-habis">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="produk.php?aksi=edit&id=<?= (int) $p['id'] ?>" class="btn katalog admin-btn-sm">Edit</a>
                                    <form method="POST" action="produk.php" class="admin-cell-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <?php if ((int) $p['aktif'] === 1): ?>
                                        <button type="submit" name="aksi" value="nonaktifkan" class="btn katalog admin-btn-sm">Nonaktifkan</button>
                                    <?php else: ?>
                                        <button type="submit" name="aksi" value="aktifkan" class="btn katalog admin-btn-sm">Aktifkan</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
