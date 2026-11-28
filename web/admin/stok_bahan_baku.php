<?php
declare(strict_types=1);

/**
 * Stok Bahan Baku &mdash; pengganti modul lama web/bahan_baku.php.
 *
 * Fitur: daftar bahan baku (aktif/nonaktif), tambah, edit, catat stok
 * masuk/keluar (FOR UPDATE + transaksi + stok_log), koreksi stok (alasan
 * wajib), penonaktifan/aktifkan (soft-delete lewat kolom aktif),
 * riwayat perubahan stok dengan filter, dan relasi produk-bahan baku.
 *
 * Jumlah perubahan kode stok dibatasi bilangan bulat >= 1 karena kolom
 * stok_log.perubahan bertipe INT (riwayat harus persis seperti yang terjadi).
 *
 * Referensi mayor: admin/toko.php (pola handler), partials/toko_restock.php
 * (pola form + kunci_form), arsip stok_produk.php (pola tabel/filter).
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

require_once __DIR__ . '/db.php';

$judul         = 'Stok Bahan Baku';
$halaman_aktif = 'stok_bahan_baku.php';

$pesan    = admin_ambil_pesan();
$db_error = '';

/* ============================================================
   Proses POST (semua perubahan data)
   ============================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin_db_ok) {
    $aksi = (string) ($_POST['aksi'] ?? '');
    $csrf = (string) ($_POST['csrf_token'] ?? '');

    if (!admin_csrf_valid($csrf)) {
        admin_set_pesan('error', 'Sesi tidak valid. Silakan coba lagi.');
        header('Location: stok_bahan_baku.php');
        exit;
    }

    /* ---------- Tambah bahan baku ---------- */
    if ($aksi === 'tambah') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir sudah pernah dikirim. Data tidak dikirim dua kali.');
            header('Location: stok_bahan_baku.php?aksi=tambah');
            exit;
        }

        $nama      = trim((string) ($_POST['nama'] ?? ''));
        $satuan    = trim((string) ($_POST['satuan'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $stok_awal = round((float) str_replace(',', '.', trim((string) ($_POST['stok_awal'] ?? '0'))), 2);

        if ($nama === '' || $satuan === '') {
            admin_set_pesan('error', 'Nama dan satuan wajib diisi.');
            header('Location: stok_bahan_baku.php?aksi=tambah');
            exit;
        }
        if (mb_strlen($nama) > 100 || mb_strlen($satuan) > 50) {
            admin_set_pesan('error', 'Nama maksimal 100 karakter dan satuan maksimal 50 karakter.');
            header('Location: stok_bahan_baku.php?aksi=tambah');
            exit;
        }
        if ($stok_awal < 0) {
            admin_set_pesan('error', 'Stok awal tidak boleh negatif.');
            header('Location: stok_bahan_baku.php?aksi=tambah');
            exit;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO bahan_baku (nama, satuan, stok, deskripsi) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$nama, $satuan, (float) $stok_awal, $deskripsi !== '' ? $deskripsi : null]);
            $bb_id = (int) $pdo->lastInsertId();

            if ($stok_awal > 0) {
                $stmt = $pdo->prepare(
                    'INSERT INTO stok_log (bahan_baku_id, perubahan, keterangan, referensi_tabel)
                     VALUES (?, ?, ?, "bahan_baku")'
                );
                $stmt->execute([
                    $bb_id,
                    $stok_awal,
                    'Stok awal saat pendaftaran: +' . number_format($stok_awal, 2, ',', '.') . ' ' . $satuan,
                ]);
            }

            $pdo->commit();
            admin_set_pesan('success', 'Bahan baku "' . $nama . '" berhasil ditambahkan.');
            header('Location: stok_bahan_baku.php');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                admin_set_pesan('error', 'Nama bahan baku "' . $nama . '" sudah terdaftar.');
            } else {
                admin_set_pesan('error', 'Gagal menambahkan bahan baku.');
                error_log('Kesalahan tambah bahan baku: ' . $e->getMessage());
            }
            header('Location: stok_bahan_baku.php?aksi=tambah');
        }
        exit;
    }

    /* ---------- Edit bahan baku ---------- */
    if ($aksi === 'edit') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir sudah pernah dikirim. Perubahan tidak dikirim dua kali.');
            header('Location: stok_bahan_baku.php');
            exit;
        }

        $id        = (int) ($_POST['id'] ?? 0);
        $nama      = trim((string) ($_POST['nama'] ?? ''));
        $satuan    = trim((string) ($_POST['satuan'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        if ($id <= 0 || $nama === '' || $satuan === '') {
            admin_set_pesan('error', 'Nama, satuan, dan data bahan wajib terisi.');
            header('Location: stok_bahan_baku.php?aksi=edit&id=' . max($id, 0));
            exit;
        }
        if (mb_strlen($nama) > 100 || mb_strlen($satuan) > 50) {
            admin_set_pesan('error', 'Nama maksimal 100 karakter dan satuan maksimal 50 karakter.');
            header('Location: stok_bahan_baku.php?aksi=edit&id=' . $id);
            exit;
        }

        try {
            $stmt = $pdo->prepare('SELECT id FROM bahan_baku WHERE id = ?');
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Bahan baku tidak ditemukan.');
            }

            // Nama bersifat unik; duplikat diperiksa agar pesan jelas (punya constraint DB juga).
            $stmt = $pdo->prepare('SELECT id FROM bahan_baku WHERE nama = ? AND id <> ?');
            $stmt->execute([$nama, $id]);
            if ($stmt->fetch()) {
                throw new RuntimeException('Nama "' . $nama . '" sudah dipakai bahan baku lain.');
            }

            $stmt = $pdo->prepare(
                'UPDATE bahan_baku SET nama = ?, satuan = ?, deskripsi = ? WHERE id = ?'
            );
            $stmt->execute([$nama, $satuan, $deskripsi !== '' ? $deskripsi : null, $id]);
            admin_set_pesan('success', 'Bahan baku "' . $nama . '" berhasil diperbarui.');
            header('Location: stok_bahan_baku.php');
        } catch (\Throwable $e) {
            admin_set_pesan('error', 'Edit gagal: ' . $e->getMessage());
            error_log('Kesalahan edit bahan baku: ' . $e->getMessage());
            header('Location: stok_bahan_baku.php?aksi=edit&id=' . $id);
        }
        exit;
    }

    /* ---------- Catat stok masuk / keluar ---------- */
    if ($aksi === 'stok' && in_array((string) ($_POST['tipe'] ?? ''), ['masuk', 'keluar'], true)) {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir stok sudah pernah dikirim. Data tidak dikirim dua kali.');
            header('Location: stok_bahan_baku.php');
            exit;
        }

        $id     = (int) ($_POST['id'] ?? 0);
        $tipe   = (string) $_POST['tipe'];
        $jumlah = round((float) str_replace(',', '.', trim((string) ($_POST['jumlah'] ?? '0'))), 2);
        $ket    = trim((string) ($_POST['keterangan'] ?? ''));

        if ($id <= 0) {
            admin_set_pesan('error', 'Bahan baku tidak valid.');
            header('Location: stok_bahan_baku.php');
            exit;
        }
        if ($jumlah <= 0) {
            admin_set_pesan('error', 'Jumlah harus lebih besar dari nol (boleh pecahan 2 desimal, mis. 0,50).');
            header('Location: stok_bahan_baku.php?aksi=stok&id=' . $id);
            exit;
        }
        if ($jumlah > 9999999999.99) {
            admin_set_pesan('error', 'Jumlah terlalu besar.');
            header('Location: stok_bahan_baku.php?aksi=stok&id=' . $id);
            exit;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, nama, satuan, stok FROM bahan_baku WHERE id = ? AND aktif = 1 FOR UPDATE');
            $stmt->execute([$id]);
            $bb = $stmt->fetch();
            if (!$bb) {
                throw new RuntimeException('Bahan baku tidak ditemukan atau sedang nonaktif.');
            }
            $stok_lama = (float) $bb['stok'];

            if ($tipe === 'masuk') {
                $stok_baru   = $stok_lama + $jumlah;
                $perubahan   = $jumlah;
                $keterangan  = ($ket !== '' ? $ket . ' - ' : '') . 'Stok masuk: +' . number_format($jumlah, 2, ',', '.') . ' ' . $bb['satuan'];
            } else {
                if ($stok_lama < $jumlah) {
                    throw new RuntimeException(
                        'Stok tidak cukup. Tersedia: ' . number_format($stok_lama, 2, ',', '.') . ' ' . $bb['satuan'] . '.'
                    );
                }
                $stok_baru   = $stok_lama - $jumlah;
                $perubahan   = -$jumlah;
                $keterangan  = ($ket !== '' ? $ket . ' - ' : '') . 'Pemakaian/stok keluar: -' . number_format($jumlah, 2, ',', '.') . ' ' . $bb['satuan'];
            }

            $stmt = $pdo->prepare('UPDATE bahan_baku SET stok = ? WHERE id = ?');
            $stmt->execute([$stok_baru, $id]);

            $stmt = $pdo->prepare(
                'INSERT INTO stok_log (bahan_baku_id, perubahan, keterangan, referensi_tabel)
                 VALUES (?, ?, ?, "bahan_baku")'
            );
            $stmt->execute([$id, $perubahan, $keterangan]);

            $pdo->commit();
            admin_set_pesan(
                'success',
                ($tipe === 'masuk' ? 'Stok masuk' : 'Stok keluar') . ' dicatat untuk "' . $bb['nama'] . '": '
                . ($tipe === 'masuk' ? '+' : '-') . number_format($jumlah, 2, ',', '.') . ' ' . $bb['satuan'] . '.'
            );
            header('Location: stok_bahan_baku.php');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Pencatatan stok gagal: ' . $e->getMessage());
            error_log('Kesalahan catat stok bahan baku: ' . $e->getMessage());
            header('Location: stok_bahan_baku.php?aksi=stok&id=' . $id);
        }
        exit;
    }

    /* ---------- Koreksi stok (alasan wajib) ---------- */
    if ($aksi === 'koreksi') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir koreksi sudah pernah dikirim. Data tidak dikirim dua kali.');
            header('Location: stok_bahan_baku.php');
            exit;
        }

        $id         = (int) ($_POST['id'] ?? 0);
        $stok_baru  = round((float) str_replace(',', '.', trim((string) ($_POST['stok_baru'] ?? '0'))), 2);
        $alasan     = trim((string) ($_POST['alasan'] ?? ''));

        if ($id <= 0) {
            admin_set_pesan('error', 'Bahan baku tidak valid.');
            header('Location: stok_bahan_baku.php');
            exit;
        }
        if ($stok_baru < 0) {
            admin_set_pesan('error', 'Stok baru tidak boleh negatif.');
            header('Location: stok_bahan_baku.php?aksi=koreksi&id=' . $id);
            exit;
        }
        if ($alasan === '') {
            admin_set_pesan('error', 'Alasan koreksi wajib diisi.');
            header('Location: stok_bahan_baku.php?aksi=koreksi&id=' . $id);
            exit;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, nama, satuan, stok FROM bahan_baku WHERE id = ? AND aktif = 1 FOR UPDATE');
            $stmt->execute([$id]);
            $bb = $stmt->fetch();
            if (!$bb) {
                throw new RuntimeException('Bahan baku tidak ditemukan atau sedang nonaktif.');
            }
            $stok_lama = (float) $bb['stok'];
            $perubahan = $stok_baru - $stok_lama;
            if (abs($perubahan) < 0.005) {
                throw new RuntimeException('Stok baru sama dengan stok saat ini; tidak ada yang dikoreksi. ('
                    . number_format($stok_lama, 2, ',', '.') . ' ' . $bb['satuan'] . ')');
            }

            $stmt = $pdo->prepare('UPDATE bahan_baku SET stok = ? WHERE id = ?');
            $stmt->execute([(float) $stok_baru, $id]);

            $stmt = $pdo->prepare(
                'INSERT INTO stok_log (bahan_baku_id, perubahan, keterangan, referensi_tabel)
                 VALUES (?, ?, ?, "bahan_baku")'
            );
            $stmt->execute([
                $id,
                $perubahan,
                'Koreksi stok: set ' . number_format($stok_baru, 2, ',', '.') . ' ' . $bb['satuan'] . ' - ' . $alasan,
            ]);

            $pdo->commit();
            admin_set_pesan(
                'success',
                'Koreksi stok "' . $bb['nama'] . '" dicatat: set ' . number_format($stok_baru, 2, ',', '.') . ' ' . $bb['satuan'] . '.'
            );
            header('Location: stok_bahan_baku.php');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Koreksi gagal: ' . $e->getMessage());
            error_log('Kesalahan koreksi stok bahan baku: ' . $e->getMessage());
            header('Location: stok_bahan_baku.php?aksi=koreksi&id=' . $id);
        }
        exit;
    }

    /* ---------- Penonaktifan / aktifkan (soft delete) ---------- */
    if ($aksi === 'nonaktifkan' || $aksi === 'aktifkan') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $catatan_nonaktif = '';
            try {
                if ($aksi === 'nonaktifkan') {
                    $stmt = $pdo->prepare(
                        'SELECT (SELECT COUNT(*) FROM detail_bahan_baku_produk dbhp
                                  JOIN produk p ON p.id = dbhp.produk_id
                                  WHERE dbhp.bahan_baku_id = ? AND p.aktif = 1) AS r_aktif,
                                stok FROM bahan_baku WHERE id = ?'
                    );
                    $stmt->execute([$id, $id]);
                    $c = $stmt->fetch();
                    $catatan_nonaktif = '';
                    if ($c && (int) $c['r_aktif'] > 0) {
                        $catatan_nonaktif = ' Relasi dengan ' . (int) $c['r_aktif']
                            . ' produk aktif tetap tersimpan sebagai riwayat.';
                    }
                }
                $stmt = $pdo->prepare('UPDATE bahan_baku SET aktif = ? WHERE id = ?');
                $stmt->execute([$aksi === 'aktifkan' ? 1 : 0, $id]);
                admin_set_pesan(
                    'success',
                    ($aksi === 'aktifkan'
                        ? 'Bahan baku diaktifkan kembali.'
                        : 'Bahan baku dinonaktifkan. Riwayat lama tetap tersimpan.') . $catatan_nonaktif
                );
            } catch (\Throwable $e) {
                admin_set_pesan('error', 'Gagal mengubah status bahan baku.');
                error_log('Kesalahan status bahan baku: ' . $e->getMessage());
            }
        }
        header('Location: stok_bahan_baku.php');
        exit;
    }

    /* ---------- Relasi produk - bahan baku (upsert / hapus) ---------- */
    if ($aksi === 'relasi_simpan') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir relasi sudah pernah dikirim. Data tidak dikirim dua kali.');
            header('Location: stok_bahan_baku.php?aksi=relasi');
            exit;
        }

        $produk_id    = (int) ($_POST['produk_id'] ?? 0);
        $bahan_baku_id = (int) ($_POST['bahan_baku_id'] ?? 0);
        $qty          = (int) ($_POST['qty_dibutuhkan'] ?? 0);
        $satuan       = trim((string) ($_POST['satuan'] ?? ''));

        if ($produk_id <= 0 || $bahan_baku_id <= 0) {
            admin_set_pesan('error', 'Produk dan bahan baku wajib dipilih.');
            header('Location: stok_bahan_baku.php?aksi=relasi');
            exit;
        }
        if ($qty < 1) {
            admin_set_pesan('error', 'Qty kebutuhan harus bilangan bulat minimal 1.');
            header('Location: stok_bahan_baku.php?aksi=relasi');
            exit;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id FROM produk WHERE id = ? AND aktif = 1');
            $stmt->execute([$produk_id]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Produk tidak ditemukan atau nonaktif.');
            }
            $stmt = $pdo->prepare('SELECT id, satuan FROM bahan_baku WHERE id = ? AND aktif = 1');
            $stmt->execute([$bahan_baku_id]);
            $bb = $stmt->fetch();
            if (!$bb) {
                throw new RuntimeException('Bahan baku tidak ditemukan atau nonaktif.');
            }

            $satuan_final = $satuan !== '' ? $satuan : (string) $bb['satuan'];
            if (mb_strlen($satuan_final) > 50) {
                throw new RuntimeException('Satuan maksimal 50 karakter.');
            }

            $stmt = $pdo->prepare(
                'SELECT id FROM detail_bahan_baku_produk WHERE produk_id = ? AND bahan_baku_id = ?'
            );
            $stmt->execute([$produk_id, $bahan_baku_id]);
            $ada = $stmt->fetchColumn();

            if ($ada) {
                $stmt = $pdo->prepare(
                    'UPDATE detail_bahan_baku_produk SET qty_dibutuhkan = ?, satuan = ? WHERE id = ?'
                );
                $stmt->execute([(float) $qty, $satuan_final, (int) $ada]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO detail_bahan_baku_produk (produk_id, bahan_baku_id, qty_dibutuhkan, satuan)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$produk_id, $bahan_baku_id, (float) $qty, $satuan_final]);
            }

            $pdo->commit();
            admin_set_pesan('success', 'Relasi produk-bahan baku berhasil disimpan.');
            header('Location: stok_bahan_baku.php?aksi=relasi');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Relasi gagal disimpan: ' . $e->getMessage());
            error_log('Kesalahan relasi bahan baku: ' . $e->getMessage());
            header('Location: stok_bahan_baku.php?aksi=relasi');
        }
        exit;
    }

    /* ---------- Hapus relasi (data master, bukan riwayat) ---------- */
    if ($aksi === 'relasi_hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('DELETE FROM detail_bahan_baku_produk WHERE id = ?');
                $stmt->execute([$id]);
                admin_set_pesan('success', 'Relasi berhasil dihapus.');
            } catch (\Throwable $e) {
                admin_set_pesan('error', 'Gagal menghapus relasi.');
                error_log('Kesalahan hapus relasi: ' . $e->getMessage());
            }
        }
        header('Location: stok_bahan_baku.php?aksi=relasi');
        exit;
    }

    // Aksi POST tidak dikenal: kembali ke daftar.
    header('Location: stok_bahan_baku.php');
    exit;
}

/* ============================================================
   Data halaman (GET)
   ============================================================ */

$daftar_bahan  = [];
$relasi        = [];
$bb_edit       = null;
$rows_log      = [];
$daftar_produk = [];
$batas_menipis = 5;
$db_error      = '';
$f_status      = (string) ($_GET['status'] ?? 'aktif');
if (!in_array($f_status, ['aktif', 'nonaktif', 'semua'], true)) {
    $f_status = 'aktif';
}
$q        = trim((string) ($_GET['q'] ?? ''));
$f_bb     = (int) ($_GET['bahan_id'] ?? 0);
$f_tipe   = (string) ($_GET['tipe'] ?? 'semua');
if (!in_array($f_tipe, ['semua', 'masuk', 'keluar'], true)) {
    $f_tipe = 'semua';
}
$f_dari   = trim((string) ($_GET['dari'] ?? ''));
$f_sampai = trim((string) ($_GET['sampai'] ?? ''));
$daftar_bahan_filter = [];

try {
    /* --- daftar bahan baku (+ filter status & pencarian nama) --- */
    $where_status = $f_status === 'aktif' ? 'WHERE aktif = 1'
        : ($f_status === 'nonaktif' ? 'WHERE aktif = 0' : 'WHERE 1');
    $sql_daftar = "SELECT id, nama, satuan, stok, deskripsi, aktif, tanggal_dibuat,
            (SELECT COUNT(*) FROM detail_bahan_baku_produk dd WHERE dd.bahan_baku_id = bahan_baku.id) AS jumlah_relasi
        FROM bahan_baku {$where_status}"
        . ($q !== '' ? " AND nama LIKE :q" : '')
        . " ORDER BY aktif DESC, nama ASC";
    $stmt = $pdo->prepare($sql_daftar);
    if ($q !== '') {
        $stmt->bindValue(':q', '%' . $q . '%');
    }
    $stmt->execute();
    $daftar_bahan = $stmt->fetchAll();

    /* --- bahan untuk form edit --- */
    if (($_GET['aksi'] ?? '') === 'edit' && (int) ($_GET['id'] ?? 0) > 0) {
        $stmt = $pdo->prepare('SELECT * FROM bahan_baku WHERE id = ?');
        $stmt->execute([(int) $_GET['id']]);
        $bb_edit = $stmt->fetch() ?: null;
    }

    /* --- produk (hanya aktif) untuk relasi --- */
    $daftar_produk = $pdo->query('SELECT id, nama, berat_gram FROM produk WHERE aktif = 1 ORDER BY nama')->fetchAll();

    /* --- relasi produk - bahan baku --- */
    $relasi = $pdo->query(
        "SELECT dbhp.id, dbhp.produk_id, dbhp.bahan_baku_id, dbhp.qty_dibutuhkan, dbhp.satuan,
                p.nama AS produk_nama, p.aktif AS produk_aktif,
                bb.nama AS bahan_nama, bb.satuan AS bahan_satuan, bb.aktif AS bahan_aktif
         FROM detail_bahan_baku_produk dbhp
         JOIN produk p ON p.id = dbhp.produk_id
         JOIN bahan_baku bb ON bb.id = dbhp.bahan_baku_id
         ORDER BY p.nama, bb.nama, dbhp.id"
    )->fetchAll();

    /* --- riwayat stok_log bahan baku (filter) --- */
    $whr = ["s.bahan_baku_id IS NOT NULL"];
    $par = [];
    if ($f_bb > 0)        { $whr[] = "s.bahan_baku_id = :f_bb";   $par[':f_bb'] = $f_bb; }
    if ($f_tipe !== 'semua') {
        $whr[] = $f_tipe === 'masuk' ? "s.perubahan > 0" : "s.perubahan < 0";
    }
    if ($f_dari !== '' && strtotime($f_dari) !== false)  { $whr[] = "s.tanggal >= :dari";  $par[':dari']  = date('Y-m-d 00:00:00', strtotime($f_dari)); }
    if ($f_sampai !== '' && strtotime($f_sampai) !== false) { $whr[] = "s.tanggal <= :sampai"; $par[':sampai'] = date('Y-m-d 23:59:59', strtotime($f_sampai)); }

    $sql_log = "SELECT s.id, s.bahan_baku_id, s.perubahan, s.keterangan, s.referensi_tabel, s.tanggal,
                       bb.nama AS bahan_nama, bb.satuan AS bahan_satuan, bb.aktif AS bahan_aktif
                FROM stok_log s
                LEFT JOIN bahan_baku bb ON bb.id = s.bahan_baku_id
                WHERE " . implode(' AND ', $whr) . "
                ORDER BY s.tanggal DESC, s.id DESC
                LIMIT 300";
    $stmt = $pdo->prepare($sql_log);
    foreach ($par as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $rows_log = $stmt->fetchAll();

    $daftar_bahan_filter = $pdo->query(
        'SELECT id, nama, satuan FROM bahan_baku ORDER BY nama ASC'
    )->fetchAll();
} catch (\Throwable $e) {
    $db_error = 'Data bahan baku tidak dapat dimuat saat ini. Silakan coba beberapa saat lagi.';
    error_log('Kesalahan halaman stok bahan baku: ' . $e->getMessage());
}

require_once __DIR__ . '/partials/header.php';
?>

<?php if ($pesan !== null): ?>
    <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e(str_replace('&mdash;', '-', $pesan['pesan'])) ?></div>
<?php endif; ?>

<?php if (!$admin_db_ok): ?>
    <div class="admin-alert admin-alert-error">Koneksi database gagal, silakan coba beberapa saat lagi.</div>
<?php endif; ?>

<?php if ($db_error !== ''): ?>
    <div class="admin-alert admin-alert-error"><?= e($db_error) ?></div>
<?php endif; ?>

<?php /* ================= Aksi: tambah ================= */
if (($_GET['aksi'] ?? '') === 'tambah' && $admin_db_ok): ?>
<div class="admin-card">
    <h2><i class="fas fa-plus"></i> Tambah Bahan Baku Baru</h2>
    <p class="admin-muted">
        Bahan baku usaha: beras ketan (kg), bumbu rempah (kg), garam (kg), plastik, stiker (lembar), minyak (liter).
        Usulan satuan hanya saran &mdash; nilai tersimpan tidak diubah otomatis.
    </p>
    <form method="POST" action="stok_bahan_baku.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('bahan_tambah')) ?>">
        <input type="hidden" name="aksi" value="tambah">

        <div class="form-group">
            <label for="bb_nama">Nama Bahan Baku</label>
            <input type="text" id="bb_nama" name="nama" maxlength="100" required placeholder="mis. Beras ketan">
        </div>
        <div class="form-group">
            <label for="bb_satuan">Satuan</label>
            <input type="text" id="bb_satuan" name="satuan" maxlength="50" required list="daftar_satuan" placeholder="mis. kg">
            <datalist id="daftar_satuan">
                <option value="kg"><option value="lembar"><option value="liter">
            </datalist>
        </div>
        <div class="form-group">
            <label for="bb_deskripsi">Deskripsi (opsional)</label>
            <textarea id="bb_deskripsi" name="deskripsi" rows="2" maxlength="255" placeholder="opsional"></textarea>
        </div>
        <div class="form-group">
            <label for="bb_stok_awal">Stok Awal (bilangan bulat, opsional)</label>
      <input type="number" id="bb_stok_awal" name="stok_awal" min="0" step="0.01" value="0">
            <p class="admin-muted" style="margin-top:4px;">
                Bila diisi, tercatat sebagai riwayat &ldquo;Stok awal&rdquo; di stok_log.
            </p>
        </div>

        <button type="submit" class="btn pesan"><i class="fas fa-floppy-disk"></i> Simpan</button>
        <a href="stok_bahan_baku.php" class="btn katalog">Batal</a>
    </form>
</div>
<?php endif; ?>

<?php /* ================= Aksi: edit ================= */
if (($_GET['aksi'] ?? '') === 'edit' && $bb_edit !== null && $admin_db_ok):
    $satuan_awal_edit = (string) $bb_edit['satuan'];
    $aktif_edit       = (int) $bb_edit['aktif'];
?>
<div class="admin-card">
    <h2><i class="fas fa-pen-to-square"></i> Edit Bahan Baku: <?= e($bb_edit['nama']) ?></h2>
    <p class="admin-muted">
        Satuan tersimpan saat ini: <strong><?= e($satuan_awal_edit) ?></strong>.
        Hanya ubah bila memang berbeda &mdash; nilai yang sudah dipakai riwayat tidak diubah otomatis.
    </p>
    <form method="POST" action="stok_bahan_baku.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('bahan_edit_' . (int) $bb_edit['id'])) ?>">
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="id" value="<?= (int) $bb_edit['id'] ?>">

        <div class="form-group">
            <label for="bb_nama">Nama</label>
            <input type="text" id="bb_nama" name="nama" maxlength="100" required
                   value="<?= e($bb_edit['nama']) ?>">
        </div>
        <div class="form-group">
            <label for="bb_satuan">Satuan</label>
            <input type="text" id="bb_satuan" name="satuan" maxlength="50" required list="daftar_satuan"
                   value="<?= e($satuan_awal_edit) ?>">
            <datalist id="daftar_satuan">
                <option value="kg"><option value="lembar"><option value="liter">
            </datalist>
        </div>
        <div class="form-group">
            <label for="bb_deskripsi">Deskripsi</label>
            <textarea id="bb_deskripsi" name="deskripsi" rows="2" maxlength="255"><?= e((string) $bb_edit['deskripsi']) ?></textarea>
        </div>

        <button type="submit" class="btn pesan"><i class="fas fa-floppy-disk"></i> Simpan</button>
        <a href="stok_bahan_baku.php" class="btn katalog">Batal</a>
    </form>
</div>
<?php endif; ?>

<?php if (($_GET['aksi'] ?? '') === 'edit' && $bb_edit === null && $admin_db_ok): ?>
    <div class="admin-alert admin-alert-error">Bahan baku tidak ditemukan.</div>
<?php endif; ?>

<?php /* ================= Aksi: catat stok ================= */
if (($_GET['aksi'] ?? '') === 'stok' && (int) ($_GET['id'] ?? 0) > 0 && $admin_db_ok):
    $stmt = $pdo->prepare(
        'SELECT id, nama, satuan, stok, aktif FROM bahan_baku WHERE id = ?'
    );
    $stmt->execute([(int) $_GET['id']]);
    $bb_stok = $stmt->fetch() ?: null;
    if ($bb_stok !== null):
?>
<div class="admin-card">
    <h2><i class="fas fa-scale-balanced"></i> Catat Stok &mdash; <?= e($bb_stok['nama']) ?></h2>
    <p class="admin-muted">
        Stok saat ini: <strong><?= number_format((float) $bb_stok['stok'], 2, ',', '.') ?> <?= e($bb_stok['satuan']) ?></strong>
        <?php if ((int) $bb_stok['aktif'] !== 1): ?>
            &mdash; <span class="admin-badge admin-badge-netral">Nonaktif</span>, transaksi baru ditolak.
        <?php endif; ?>
        Setiap pencatatan otomatis menghasilkan baris riwayat (stok_log).
    </p>
    <?php if ((int) $bb_stok['aktif'] === 1): ?>
    <form method="POST" action="stok_bahan_baku.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('bahan_stok_' . (int) $bb_stok['id'])) ?>">
        <input type="hidden" name="aksi" value="stok">
        <input type="hidden" name="id" value="<?= (int) $bb_stok['id'] ?>">

        <div class="form-group">
            <label>Jenis Pencatatan</label>
            <label style="display:inline-flex;gap:6px;align-items:center;margin-right:18px;">
                <input type="radio" name="tipe" value="masuk" checked> Stok Masuk
            </label>
            <label style="display:inline-flex;gap:6px;align-items:center;">
                <input type="radio" name="tipe" value="keluar"> Pemakaian / Stok Keluar
            </label>
        </div>
        <div class="form-group">
            <label for="bb_jumlah">Jumlah (bilangan bulat, <?= e($bb_stok['satuan']) ?>)</label>
            <input type="number" id="bb_jumlah" name="jumlah" min="0.01" step="0.01" required placeholder="mis. 0,50">
        </div>
        <div class="form-group">
            <label for="bb_ket">Keterangan (opsional)</label>
            <input type="text" id="bb_ket" name="keterangan" maxlength="180" placeholder="mis. pembelian dari vendor">
        </div>

        <button type="submit" class="btn pesan"><i class="fas fa-check"></i> Catat</button>
        <a href="stok_bahan_baku.php" class="btn katalog">Batal</a>
    </form>
    <?php endif; ?>
</div>
<?php endif;
endif; ?>

<?php /* ================= Aksi: koreksi stok ================= */
if (($_GET['aksi'] ?? '') === 'koreksi' && (int) ($_GET['id'] ?? 0) > 0 && $admin_db_ok):
    $stmt = $pdo->prepare('SELECT id, nama, satuan, stok, aktif FROM bahan_baku WHERE id = ?');
    $stmt->execute([(int) $_GET['id']]);
    $bb_kor = $stmt->fetch() ?: null;
    if ($bb_kor !== null):
?>
<div class="admin-card">
    <h2><i class="fas fa-clipboard-check"></i> Koreksi Stok &mdash; <?= e($bb_kor['nama']) ?></h2>
    <p class="admin-muted">
        Set stok baru bilangan bulat (min 0). Alasan wajib diisi dan tercatat di riwayat.
        Stok saat ini: <strong><?= number_format((float) $bb_kor['stok'], 2, ',', '.') ?> <?= e($bb_kor['satuan']) ?></strong>
        <?php if ((int) $bb_kor['aktif'] !== 1): ?>
            &mdash; <span class="admin-badge admin-badge-netral">Nonaktif</span>, tidak bisa dikoreksi.
        <?php endif; ?>
    </p>
    <?php if ((int) $bb_kor['aktif'] === 1): ?>
    <form method="POST" action="stok_bahan_baku.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('bahan_koreksi_' . (int) $bb_kor['id'])) ?>">
        <input type="hidden" name="aksi" value="koreksi">
        <input type="hidden" name="id" value="<?= (int) $bb_kor['id'] ?>">

        <div class="form-group">
            <label for="bb_stok_baru">Stok Baru (<?= e($bb_kor['satuan']) ?>)</label>
     <input type="number" id="bb_stok_baru" name="stok_baru" min="0" step="0.01" required
              value="<?= e((string) (float) $bb_kor['stok']) ?>">
        </div>
        <div class="form-group">
            <label for="bb_alasan">Alasan Koreksi (wajib)</label>
            <textarea id="bb_alasan" name="alasan" rows="2" maxlength="180" required placeholder="mis. pemborosan / stok opname"></textarea>
        </div>

        <button type="submit" class="btn pesan"><i class="fas fa-check"></i> Koreksi Stok</button>
        <a href="stok_bahan_baku.php" class="btn katalog">Batal</a>
    </form>
    <?php endif; ?>
</div>
<?php endif;
endif; ?>

<?php /* ================= Aksi: relasi ================= */
if (($_GET['aksi'] ?? '') === 'relasi' && $admin_db_ok): ?>
<div class="admin-card">
    <h2><i class="fas fa-link"></i> Relasi Produk &mdash; Bahan Baku</h2>
    <p class="admin-muted">
        Menyatakan berapa jumlah bahan baku yang dibutuhkan untuk membuat 1 unit produk.
        Gunakan bilangan bulat; satuan opsional (default dari bahan baku).
    </p>
    <form method="POST" action="stok_bahan_baku.php">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="kunci_form" value="<?= e(admin_kunci_form_buat('bahan_relasi')) ?>">
        <input type="hidden" name="aksi" value="relasi_simpan">

        <div class="form-group">
            <label for="rel_produk">Produk (aktif)</label>
            <?php if (!empty($daftar_produk)): ?>
            <select id="rel_produk" name="produk_id" required>
                <option value="">-- Pilih produk --</option>
                <?php foreach ($daftar_produk as $p): ?>
                    <option value="<?= (int) $p['id'] ?>">
                        <?= e($p['nama']) ?> (<?= (int) $p['berat_gram'] ?> g)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
                <div class="admin-alert admin-alert-error">Belum ada produk aktif.</div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="rel_bahan">Bahan Baku (aktif)</label>
            <?php $bahan_aktif_prose = array_values(array_filter($daftar_bahan, static fn ($r) => (int) $r['aktif'] === 1)); ?>
            <?php if (!empty($bahan_aktif_prose)): ?>
            <select id="rel_bahan" name="bahan_baku_id" required>
                <option value="">-- Pilih bahan baku --</option>
                <?php foreach ($bahan_aktif_prose as $r): ?>
                    <option value="<?= (int) $r['id'] ?>"><?= e($r['nama']) ?> (<?= e($r['satuan']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
                <div class="admin-alert admin-alert-error">Belum ada bahan baku aktif.</div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="rel_qty">Qty Kebutuhan</label>
            <input type="number" id="rel_qty" name="qty_dibutuhkan" min="1" step="1" required placeholder="mis. 1">
        </div>
        <div class="form-group">
            <label for="rel_satuan">Satuan (opsional)</label>
            <input type="text" id="rel_satuan" name="satuan" maxlength="50" placeholder="default mengikuti bahan baku">
        </div>

        <?php if (!empty($daftar_produk) && !empty($bahan_aktif_prose)): ?>
        <button type="submit" class="btn pesan"><i class="fas fa-floppy-disk"></i> Simpan Relasi</button>
        <?php endif; ?>
        <a href="stok_bahan_baku.php" class="btn katalog">Kembali ke Daftar</a>
    </form>

    <h3 style="margin-top:20px;">Daftar Relasi</h3>
    <?php if (empty($relasi)): ?>
        <div class="admin-empty">
            <i class="fas fa-link-slash"></i>
            <p class="admin-muted">Belum ada relasi produk-bahan baku.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper" style="margin-top:0;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Bahan Baku</th>
                        <th class="text-center">Qty</th>
                        <th class="text-center">Satuan</th>
                        <th class="text-center">Status Bahan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($relasi as $r): ?>
                        <tr>
                            <td>
                                <a href="produk.php?aksi=edit&id=<?= (int) $r['produk_id'] ?>" style="text-decoration:none;color:inherit;">
                                    <?= e($r['produk_nama']) ?>
                                </a>
                            </td>
                            <td><?= e($r['bahan_nama']) ?></td>
                            <td class="text-center"><?= (float) $r['qty_dibutuhkan'] ?></td>
                            <td class="text-center"><?= e($r['satuan']) ?></td>
                            <td class="text-center">
                                <?php if ((int) $r['bahan_aktif'] !== 1): ?>
                                    <span class="admin-badge admin-badge-netral">Bahan nonaktif</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-ok">Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <form method="POST" action="stok_bahan_baku.php"
                                      onsubmit="return confirm('Hapus relasi <?= e($r['produk_nama']) ?> - <?= e($r['bahan_nama']) ?>?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                    <input type="hidden" name="aksi" value="relasi_hapus">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="admin-btn-sm admin-btn-merah">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php /* ================= Daftar bahan baku ================= */
if ($admin_db_ok): ?>
<div class="admin-card">
    <h2><i class="fas fa-flask"></i> Stok Bahan Baku</h2>
    <p class="admin-muted">
        Stok bahan baku tidak otomatis berkurang saat produk dibuat; pencatatan dilakukan manual lewat
        <strong>Catat Stok</strong> / <strong>Koreksi</strong> dan selalu menghasilkan riwayat.
    </p>

    <div class="admin-stats">
        <?php
        $bm_aman = 0; $bm_menipis = 0; $bm_habis = 0;
        foreach ($daftar_bahan as $r) {
            if ((int) $r['aktif'] !== 1) { continue; }
            $st = (float) $r['stok'];
            if ($st <= 0) { $bm_habis++; }
            elseif ($st <= $batas_menipis) { $bm_menipis++; }
            else { $bm_aman++; }
        }
        ?>
        <div class="admin-stat teal">
            <p class="label">Stok Aman</p>
            <p class="value"><?= $bm_aman ?></p>
            <p class="hint">&gt; <?= $batas_menipis ?> satuan</p>
        </div>
        <div class="admin-stat warn">
            <p class="label">Stok Menipis</p>
            <p class="value"><?= $bm_menipis ?></p>
            <p class="hint">1&ndash;<?= $batas_menipis ?> satuan</p>
        </div>
        <div class="admin-stat danger">
            <p class="label">Stok Habis</p>
            <p class="value"><?= $bm_habis ?></p>
            <p class="hint">0 satuan</p>
        </div>
    </div>

    <form method="GET" action="stok_bahan_baku.php" class="admin-filter-form">
        <select name="status" class="admin-filter-select" aria-label="Filter status bahan">
            <option value="aktif" <?= $f_status === 'aktif' ? 'selected' : '' ?>>Hanya Aktif</option>
            <option value="nonaktif" <?= $f_status === 'nonaktif' ? 'selected' : '' ?>>Hanya Nonaktif</option>
            <option value="semua" <?= $f_status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
        </select>
        <input type="text" name="q" value="<?= e($q) ?>" class="admin-filter-input" placeholder="cari nama bahan" aria-label="Cari nama">
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Filter</button>
        <a href="stok_bahan_baku.php" class="btn katalog">Reset</a>
        <a href="?aksi=tambah" class="admin-btn-sm"><i class="fas fa-plus"></i> Tambah Bahan</a>
        <a href="?aksi=relasi" class="admin-btn-sm"><i class="fas fa-link"></i> Relasi Produk</a>
    </form>

    <?php if (empty($daftar_bahan)): ?>
        <div class="admin-empty">
            <i class="fas fa-flask"></i>
            <p class="admin-muted">Tidak ada bahan baku yang cocok dengan filter.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Bahan Baku</th>
                        <th class="text-center">Satuan</th>
                        <th class="text-center">Stok</th>
                        <th>Status Stok</th>
                        <th class="text-center">Data Bahan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_bahan as $r):
                        $st      = (float) $r['stok'];
                        $aktif_r = (int) $r['aktif'];
                    ?>
                        <tr>
                            <td>
                                <strong><?= e($r['nama']) ?></strong>
                                <?php if ($aktif_r !== 1): ?>
                                    <span class="admin-badge admin-badge-netral">Nonaktif</span>
                                <?php endif; ?>
                                <?php if ((string) $r['deskripsi'] !== ''): ?>
                                    <br><span class="admin-muted"><?= e((string) $r['deskripsi']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= e($r['satuan']) ?></td>
                            <td class="text-center"><strong><?= number_format($st, 2, ',', '.') ?></strong></td>
                            <td>
                                <?php if ($aktif_r !== 1): ?>
                                    <span class="admin-badge admin-badge-netral">Nonaktif</span>
                                <?php elseif ($st <= 0): ?>
                                    <span class="admin-badge admin-badge-habis">Habis</span>
                                <?php elseif ($st <= $batas_menipis): ?>
                                    <span class="admin-badge admin-badge-menipis">Menipis</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-ok">Aman</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= (int) $r['jumlah_relasi'] ?> relasi</td>
                            <td class="text-center">
                                <span style="display:inline-flex;gap:4px;flex-wrap:wrap;justify-content:center;">
                                    <a href="?aksi=edit&id=<?= (int) $r['id'] ?>" class="admin-btn-sm">Edit</a>
                                    <?php if ($aktif_r === 1): ?>
                                        <a href="?aksi=stok&id=<?= (int) $r['id'] ?>" class="admin-btn-sm admin-btn-biru">Catat Stok</a>
                                        <a href="?aksi=koreksi&id=<?= (int) $r['id'] ?>" class="admin-btn-sm admin-btn-biru">Koreksi</a>
                                    <?php endif; ?>
                                    <form method="POST" action="stok_bahan_baku.php" style="display:inline;"
                                          onsubmit="return confirm('<?= e($aktif_r === 1 ? 'Nonaktifkan' : 'Aktifkan kembali') ?> bahan baku <?= e($r['nama']) ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                        <input type="hidden" name="aksi" value="<?= $aktif_r === 1 ? 'nonaktifkan' : 'aktifkan' ?>">
                                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                        <button type="submit" class="admin-btn-sm admin-btn-merah">
                                            <?= e($aktif_r === 1 ? 'Nonaktifkan' : 'Aktifkan') ?>
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php /* ================= Riwayat ================= */ ?>
<div class="admin-card">
    <h2><i class="fas fa-clock-rotate-left"></i> Riwayat Perubahan Stok Bahan Baku</h2>

    <form method="GET" action="stok_bahan_baku.php" class="admin-filter-form">
        <select name="bahan_id" class="admin-filter-select" aria-label="Filter bahan">
            <option value="0">Semua Bahan Baku</option>
            <?php foreach ($daftar_bahan_filter as $dpr): ?>
                <option value="<?= (int) $dpr['id'] ?>" <?= $f_bb === (int) $dpr['id'] ? 'selected' : '' ?>>
                    <?= e($dpr['nama']) ?> (<?= e($dpr['satuan']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <select name="tipe" class="admin-filter-select" aria-label="Jenis perubahan">
            <option value="semua" <?= $f_tipe === 'semua' ? 'selected' : '' ?>>Masuk &amp; Keluar</option>
            <option value="masuk" <?= $f_tipe === 'masuk' ? 'selected' : '' ?>>Masuk saja</option>
            <option value="keluar" <?= $f_tipe === 'keluar' ? 'selected' : '' ?>>Keluar saja</option>
        </select>
        <input type="date" name="dari" value="<?= e($f_dari) ?>" class="admin-filter-input" aria-label="Tanggal mulai">
        <input type="date" name="sampai" value="<?= e($f_sampai) ?>" class="admin-filter-input" aria-label="Tanggal sampai">
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Terapkan</button>
        <a href="stok_bahan_baku.php" class="btn katalog">Reset</a>
    </form>

    <?php if (empty($rows_log)): ?>
        <div class="admin-empty">
            <i class="fas fa-scroll"></i>
            <p class="admin-muted">Belum ada riwayat stok bahan baku yang cocok dengan filter.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Bahan Baku</th>
                        <th class="text-right">Perubahan</th>
                        <th>Sumber</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows_log as $l):
                        $ubah = (int) $l['perubahan'];
                        $sat  = (string) ($l['bahan_satuan'] ?? '');
                        $nm   = (string) ($l['bahan_nama'] ?? '-');
                        if ($nm === '' ) { $nm = '-'; }
                        $src_map = [
                            'bahan_baku'   => 'Catatan Stok Bahan',
                            'distribusi'   => 'Restock / Distribusi',
                            'penyesuaian'  => 'Penyesuaian Produk',
                            'pos'          => 'POS',
                            'retur_stok'   => 'Retur Stok',
                        ];
                        $src = $src_map[(string) $l['referensi_tabel']] ?? (string) $l['referensi_tabel'];
                    ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime((string) $l['tanggal']))) ?></td>
                            <td>
                                <?= e($nm) ?>
                                <?php if ((int) ($l['bahan_aktif'] ?? 1) !== 1): ?>
                                    <span class="admin-badge admin-badge-netral">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <strong><?= $ubah > 0 ? '+' : '' ?><?= number_format($ubah, 0, ',', '.') ?></strong>
                                <?= e($sat) ?>
                                <span class="<?= $ubah > 0 ? 'admin-badge admin-badge-ok' : 'admin-badge admin-badge-habis' ?>">
                                    <?= $ubah > 0 ? 'masuk' : 'keluar' ?>
                                </span>
                            </td>
                            <td><?= e($src) ?></td>
                            <td><?= e(str_replace('&mdash;', '-', (string) $l['keterangan'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
