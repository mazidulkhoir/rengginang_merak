<?php
declare(strict_types=1);

/**
 * Manajemen Toko / Mitra Admin.
 *
 * Fitur: daftar, cari, filter status, tambah, edit, aktif/nonaktif,
 * hapus (hanya bila belum ada data terkait), dan atur harga kesepakatan.
 * Menggunakan tabel `toko` dan `produk_toko` (lihat database/schema_toko.sql).
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

$judul        = 'Manajemen Toko / Mitra';
$halaman_aktif = 'toko.php';

require_once __DIR__ . '/db.php';

/* ============================================================
   Helper
   ============================================================ */

function tabel_ada(PDO $pdo, string $nama): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?"
    );
    $stmt->execute([$nama]);
    return ((int) $stmt->fetchColumn()) > 0;
}

function toko_simpan_flash(array $data): void
{
    $_SESSION['toko_flash'] = $data;
}

function toko_ambil_flash(): ?array
{
    if (isset($_SESSION['toko_flash'])) {
        $data = $_SESSION['toko_flash'];
        unset($_SESSION['toko_flash']);
        return $data;
    }
    return null;
}

/**
 * Apakah toko masih memiliki data terkait (harga kesepakatan / distribusi)?
 * Bila ya, penghapusan ditolak demi keamanan.
 */
function toko_punya_relasi(PDO $pdo, int $id): bool
{
    if (tabel_ada($pdo, 'distribusi')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM distribusi WHERE toko_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return true;
        }
    }
    if (tabel_ada($pdo, 'penjualan_toko')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM penjualan_toko WHERE toko_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return true;
        }
    }
    if (tabel_ada($pdo, 'retur_toko')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM retur_toko WHERE toko_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return true;
        }
    }
    if (tabel_ada($pdo, 'produk_toko')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM produk_toko WHERE toko_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return true;
        }
    }
    return false;
}

/**
 * Stok toko (bungkus) untuk satu pasangan toko + produk.
 * Dihitung dari riwayat transaksi, bukan angka bebas:
 *   restock (dicatat) - penjualan (tercatat/diverifikasi) - retur (diverifikasi).
 * Retur berstatus tercatat belum berpengaruh (efek diterapkan saat verifikasi,
 * tepat satu kali, lihat Tahap C).
 *
 * $toko_ref: referensi id toko pada query luar TAPAK format yang aman:
 *   string angka hasil (int) atau alias kolom, mis. 't.id'.
 * PDO koneksi memakai emulasi prepare = false, sehingga parameter bernama
 * tidak boleh reconnect berulang dalam satu statement.
 */
function toko_stok_pair_sql(string $toko_ref): string
{
    return "COALESCE((SELECT SUM(d.qty) FROM distribusi d
              WHERE d.toko_id = {$toko_ref} AND d.produk_id = p.id AND d.status = 'dicatat'), 0)
          - COALESCE((SELECT SUM(pn.qty_terjual) FROM penjualan_toko pn
              WHERE pn.toko_id = {$toko_ref} AND pn.produk_id = p.id
                AND pn.status = 'diverifikasi'), 0)
          + COALESCE((SELECT SUM(r.qty) FROM retur_toko r
              WHERE r.toko_id = {$toko_ref} AND r.produk_id = p.id
                AND r.status = 'diverifikasi' AND r.jenis = 'penjualan'), 0)
          - COALESCE((SELECT SUM(r.qty) FROM retur_toko r
              WHERE r.toko_id = {$toko_ref} AND r.produk_id = p.id
                AND r.status = 'diverifikasi' AND r.jenis = 'stok'), 0)
          + COALESCE((SELECT SUM(k.perubahan) FROM koreksi_stok_toko k
              WHERE k.toko_id = {$toko_ref} AND k.produk_id = p.id), 0)";
}

/**
 * Syarat SQL produk mitra titip jual.
 * Saat ini mitra hanya memakai varian Matang 150 gram ("10 biji").
 * Dicocokkan dari NAMA dan BERAT di database, bukan hard-code id produk,
 * sehingga tidak ada produk duplikat yang perlu dibuat.
 */
function produk_mitra_syarat_sql(): string
{
    return "AND p.nama LIKE '%matang%' AND p.berat_gram = 150 AND p.aktif = 1";
}

/**
 * Simpan data toko (tambah / update).
 */
function toko_proses_simpan(PDO $pdo, string $mode): array
{
    $errors = [];
    $input  = $_POST;

    $id          = (int) ($_POST['id'] ?? 0);
    $nama        = trim((string) ($_POST['nama'] ?? ''));
    $kontak      = trim((string) ($_POST['kontak_person'] ?? ''));
    $no_wa       = trim((string) ($_POST['no_wa'] ?? ''));
    $alamat      = trim((string) ($_POST['alamat'] ?? ''));
    $catatan     = trim((string) ($_POST['catatan'] ?? ''));
    $jenis       = (string) ($_POST['jenis_kerja_sama'] ?? 'titip_jual');
    $aktif       = isset($_POST['aktif']) ? 1 : 0;

    if ($nama === '') {
        $errors['nama'] = 'Nama toko wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors['nama'] = 'Nama toko maksimal 100 karakter.';
    }

    // Jenis kerja sama: saat ini hanya titip_jual.
    if (!in_array($jenis, ['titip_jual'], true)) {
        $jenis = 'titip_jual';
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
                'UPDATE toko
                 SET nama = ?, kontak_person = ?, no_wa = ?, alamat = ?, catatan = ?,
                     jenis_kerja_sama = ?, aktif = ?
                 WHERE id = ?'
            );
            $stmt->execute([$nama, $kontak, $no_wa, $alamat, $catatan, $jenis, $aktif, $id]);
            $ok_id = $id;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO toko (nama, kontak_person, no_wa, alamat, catatan, jenis_kerja_sama, aktif)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$nama, $kontak, $no_wa, $alamat, $catatan, $jenis, $aktif]);
            $ok_id = (int) $pdo->lastInsertId();
        }

        return [
            'ok'    => true,
            'pesan' => $mode === 'update' ? 'Toko berhasil diperbarui.' : 'Toko berhasil ditambahkan.',
            'id'    => $ok_id,
        ];
    } catch (\Throwable $e) {
        error_log('Kesalahan simpan toko: ' . $e->getMessage());
        return [
            'ok'     => false,
            'pesan'  => 'Gagal menyimpan toko ke database.',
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
        header('Location: toko.php');
        exit;
    }

    if ($aksi === 'simpan' || $aksi === 'update') {
        $hasil = toko_proses_simpan($pdo, $aksi);

        if (!empty($hasil['ok'])) {
            admin_set_pesan('success', (string) $hasil['pesan']);
            header('Location: toko.php');
            exit;
        }

        toko_simpan_flash([
            'tipe'   => 'error',
            'pesan'  => (string) ($hasil['pesan'] ?? 'Periksa kembali data yang diisi.'),
            'errors' => (array) ($hasil['errors'] ?? []),
            'input'  => (array) ($hasil['input'] ?? []),
            'mode'   => $aksi === 'update' ? 'edit' : 'tambah',
            'id'     => $hasil['id'] ?? null,
        ]);

        $target = $aksi === 'update'
            ? 'toko.php?aksi=edit&id=' . (int) ($hasil['id'] ?? 0)
            : 'toko.php?aksi=tambah';
        header('Location: ' . $target);
        exit;
    }

    if ($aksi === 'nonaktifkan' || $aksi === 'aktifkan') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('UPDATE toko SET aktif = ? WHERE id = ?');
                $stmt->execute([$aksi === 'aktifkan' ? 1 : 0, $id]);
                admin_set_pesan(
                    'success',
                    $aksi === 'aktifkan' ? 'Toko diaktifkan kembali.' : 'Toko dinonaktifkan.'
                );
            } catch (\Throwable $e) {
                admin_set_pesan('error', 'Gagal mengubah status toko.');
                error_log('Kesalahan status toko: ' . $e->getMessage());
            }
        }
        header('Location: toko.php');
        exit;
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                if (toko_punya_relasi($pdo, $id)) {
                    admin_set_pesan(
                        'error',
                        'Toko belum dapat dihapus karena masih memiliki data terkait. Silakan nonaktifkan toko ini.'
                    );
                } else {
                    $stmt = $pdo->prepare('DELETE FROM toko WHERE id = ?');
                    $stmt->execute([$id]);
                    admin_set_pesan('success', 'Toko berhasil dihapus.');
                }
            } catch (\Throwable $e) {
                admin_set_pesan('error', 'Gagal menghapus toko.');
                error_log('Kesalahan hapus toko: ' . $e->getMessage());
            }
        }
        header('Location: toko.php');
        exit;
    }

    if ($aksi === 'simpan_harga') {
        $toko_id = (int) ($_POST['toko_id'] ?? 0);
        if ($toko_id > 0) {
            $errors_harga = [];
            try {
                foreach (($_POST['harga'] ?? []) as $produk_id => $nilai_harga) {
                    $produk_id = (int) $produk_id;
                    $nilai_harga = trim((string) $nilai_harga);

                    if ($produk_id <= 0) {
                        continue;
                    }

                    // Kosong = lewati (tidak mengubah harga yang sudah ada)
                    if ($nilai_harga === '') {
                        continue;
                    }

                    // Input harga selalu angka Rupiah bulat; pemisah ribuan (./,)
                    // diterima tetapi tidak dianggap desimal: "10.000" = 10000.
                    $digits_harga = preg_replace('/[^0-9]/', '', $nilai_harga);
                    if ($digits_harga === '' || (int) $digits_harga <= 0) {
                        $errors_harga[] = 'Harga untuk produk #' . $produk_id . ' harus diisi angka Rupiah bulat lebih besar dari nol, mis. 10000.';
                        continue;
                    }
                    $harga_bersih = (int) $digits_harga;

                    $stmt = $pdo->prepare(
                        'SELECT id FROM produk_toko WHERE toko_id = ? AND produk_id = ?'
                    );
                    $stmt->execute([$toko_id, $produk_id]);
                    $ada = (bool) $stmt->fetch();

                    if ($ada) {
                        $stmt = $pdo->prepare(
                            'UPDATE produk_toko
                             SET harga_sepakatan = ?, harga_terkonfirmasi = 0
                             WHERE toko_id = ? AND produk_id = ?'
                        );
                        $stmt->execute([(float) $harga_bersih, $toko_id, $produk_id]);
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO produk_toko
                                 (toko_id, produk_id, harga_sepakatan, harga_terkonfirmasi)
                             VALUES (?, ?, ?, 0)'
                        );
                        $stmt->execute([$toko_id, $produk_id, (float) $harga_bersih]);
                    }                }

                if (!empty($errors_harga)) {
                    admin_set_pesan('error', implode(' ', $errors_harga));
                } else {
                    admin_set_pesan('success', 'Harga kesepakatan berhasil disimpan.');
                }
            } catch (\Throwable $e) {
                admin_set_pesan('error', 'Gagal menyimpan harga kesepakatan.');
                error_log('Kesalahan harga toko: ' . $e->getMessage());
            }
        }
        header('Location: toko.php?aksi=harga&id=' . $toko_id);
        exit;
    }

    if ($aksi === 'koreksi_stok') {
        $back = 'toko.php?aksi=detail&id=' . (int) ($_POST['toko_id'] ?? 0);
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir koreksi sudah pernah dikirim. Data tidak diubah dua kali.');
            header('Location: ' . $back);
            exit;
        }

        $toko_id   = (int) ($_POST['toko_id'] ?? 0);
        $produk_id = (int) ($_POST['produk_id'] ?? 0);
        $arah      = (string) ($_POST['arah'] ?? '');
        $jumlah    = (int) ($_POST['jumlah'] ?? 0);
        $tanggal   = trim((string) ($_POST['tanggal'] ?? ''));
        $alasan    = trim((string) ($_POST['alasan'] ?? ''));
        $password  = (string) ($_POST['password'] ?? '');
        $back      = 'toko.php?aksi=detail&id=' . $toko_id;

        if ($jumlah <= 0) {
            admin_set_pesan('error', 'Jumlah koreksi harus lebih besar dari nol.');
            header('Location: ' . $back);
            exit;
        }
        if ($arah !== 'tambah' && $arah !== 'kurang') {
            admin_set_pesan('error', 'Arah koreksi tidak valid.');
            header('Location: ' . $back);
            exit;
        }
        if ($alasan === '' || mb_strlen($alasan) > 255) {
            admin_set_pesan('error', 'Alasan koreksi wajib diisi (maksimal 255 karakter).');
            header('Location: ' . $back);
            exit;
        }
        $ts = strtotime($tanggal);
        if ($ts === false) {
            admin_set_pesan('error', 'Tanggal koreksi tidak valid.');
            header('Location: ' . $back);
            exit;
        }
        $tanggal = date('Y-m-d', $ts);

        $admin_id = (int) ($_SESSION['admin_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT nama, password_hash FROM admin WHERE id = ?');
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch();
        if (!$admin || !password_verify($password, (string) $admin['password_hash'])) {
            admin_set_pesan('error', 'Konfirmasi password admin salah. Koreksi tidak dicatat.');
            header('Location: ' . $back);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id, nama FROM toko WHERE id = ?');
            $stmt->execute([$toko_id]);
            $toko = $stmt->fetch();
            if (!$toko) {
                throw new RuntimeException('Toko tidak ditemukan.');
            }

            $stmt = $pdo->prepare('SELECT id, nama FROM produk p WHERE p.id = ? ' . produk_mitra_syarat_sql());
            $stmt->execute([$produk_id]);
            $produk = $stmt->fetch();
            if (!$produk) {
                throw new RuntimeException('Produk tidak tersedia untuk mitra (hanya Rengginang Matang 150 gram).');
            }

            // Stok toko pasangan saat ini (formula konsisten, termasuk koreksi lama).
            $sql_pair = sprintf(
                "SELECT COALESCE((SELECT SUM(d.qty) FROM distribusi d
                        WHERE d.toko_id = %d AND d.produk_id = %d AND d.status = 'dicatat'), 0)
                    - COALESCE((SELECT SUM(pn.qty_terjual) FROM penjualan_toko pn
                        WHERE pn.toko_id = %d AND pn.produk_id = %d
                          AND pn.status = 'diverifikasi'), 0)
                    + COALESCE((SELECT SUM(r.qty) FROM retur_toko r
                        WHERE r.toko_id = %d AND r.produk_id = %d
                          AND r.status = 'diverifikasi' AND r.jenis = 'penjualan'), 0)
                    - COALESCE((SELECT SUM(r.qty) FROM retur_toko r
                        WHERE r.toko_id = %d AND r.produk_id = %d
                          AND r.status = 'diverifikasi' AND r.jenis = 'stok'), 0)
                    + COALESCE((SELECT SUM(k.perubahan) FROM koreksi_stok_toko k
                        WHERE k.toko_id = %d AND k.produk_id = %d), 0)",
                $toko_id, $produk_id, $toko_id, $produk_id, $toko_id, $produk_id, $toko_id, $produk_id, $toko_id, $produk_id
            );
            $stok_saat_ini = (int) $pdo->query($sql_pair)->fetchColumn();

            $delta = ($arah === 'tambah') ? $jumlah : -$jumlah;
            if ($stok_saat_ini + $delta < 0) {
                throw new RuntimeException(
                    'Koreksi akan membuat stok toko menjadi negatif. Stok toko saat ini: ' . $stok_saat_ini . ' bungkus.'
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO koreksi_stok_toko
                     (no_transaksi, toko_id, produk_id, tanggal, perubahan, alasan, admin_id, admin_nama)
                 VALUES ("", ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$toko_id, $produk_id, $tanggal, $delta, $alasan, $admin_id, (string) $admin['nama']]);
            $koreksi_id = (int) $pdo->lastInsertId();
            $no_trx     = 'KS' . str_pad((string) $koreksi_id, 8, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare('UPDATE koreksi_stok_toko SET no_transaksi = ? WHERE id = ?');
            $stmt->execute([$no_trx, $koreksi_id]);

            $pdo->commit();
            admin_set_pesan(
                'success',
                'Koreksi ' . $no_trx . ' dicatat (' . ($arah === 'tambah' ? '+' : '-') . $jumlah . ' bungkus, alasan disimpan), stok toko kini ' . ($stok_saat_ini + $delta) . ' bungkus.'
            );
            header('Location: ' . $back);
            exit;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Koreksi gagal: ' . $e->getMessage());
            error_log('Kesalahan koreksi stok toko: ' . $e->getMessage());
            header('Location: ' . $back);
            exit;
        }
    }

    if ($aksi === 'restock') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir restock sudah pernah dikirim. Data tidak dikirim dua kali.');
            $tid = (int) ($_POST['toko_id'] ?? 0);
            header('Location: ' . ($tid > 0 ? 'toko.php?aksi=restock&id=' . $tid : 'toko.php'));
            exit;
        }

        $toko_id   = (int) ($_POST['toko_id'] ?? 0);
        $produk_id = (int) ($_POST['produk_id'] ?? 0);
        $qty       = (int) ($_POST['qty'] ?? 0);
        $tanggal   = trim((string) ($_POST['tanggal'] ?? ''));
        $catatan   = trim((string) ($_POST['catatan'] ?? ''));

        if ($qty <= 0) {
            admin_set_pesan('error', 'Jumlah bungkus harus lebih besar dari nol.');
        } else {
            $ts = strtotime($tanggal);
            $tanggal = $ts !== false ? date('Y-m-d', $ts) : date('Y-m-d');
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('SELECT id, nama FROM toko WHERE id = ? AND aktif = 1 FOR UPDATE');
                $stmt->execute([$toko_id]);
                $toko = $stmt->fetch();
                if (!$toko) {
                    throw new RuntimeException('Toko tidak ditemukan atau sedang nonaktif.');
                }

                $stmt = $pdo->prepare(
                    'SELECT harga_sepakatan FROM produk_toko
                     WHERE toko_id = ? AND produk_id = ?
                       AND harga_terkonfirmasi = 1 AND harga_sepakatan > 0'
                );
                $stmt->execute([$toko_id, $produk_id]);
                $snapshot = $stmt->fetchColumn();
                if ($snapshot === false || (float) $snapshot <= 0) {
                    throw new RuntimeException(
                        'Harga kesepakatan untuk produk ini belum dikonfirmasi. Atur harga, lalu pasang konfirmasi di halaman Harga terlebih dahulu.'
                    );
                }

                $stmt = $pdo->prepare('SELECT id, nama, stok FROM produk p WHERE p.id = ? ' . produk_mitra_syarat_sql() . ' FOR UPDATE');
                $stmt->execute([$produk_id]);
                $produk = $stmt->fetch();
                if (!$produk) {
                    throw new RuntimeException(
                        'Produk tidak tersedia untuk mitra (hanya Rengginang Matang 150 gram).'
                    );
                }

                /* Stok pusat tidak digunakan: Rengginang Merak mengirim barang
                   langsung dari produksi, sehingga pengiriman ke toko boleh
                   melebihi angka stok produk. Kirim barang hanya dicatat di
                   riwayat distribusi; stok toko dihitung dari riwayat
                   distribusi/penjualan/retur/koreksi. */

                $stmt = $pdo->prepare(
                    'INSERT INTO distribusi
                         (no_transaksi, toko_id, produk_id, tanggal, qty, harga_sepakatan_snapshot, catatan, status)
                     VALUES ("", ?, ?, ?, ?, ?, ?, "dicatat")'
                );
                $stmt->execute([$toko_id, $produk_id, $tanggal, $qty, (float) $snapshot, $catatan !== '' ? $catatan : null]);
                $dist_id = (int) $pdo->lastInsertId();
                $no_trx  = 'DS' . str_pad((string) $dist_id, 8, '0', STR_PAD_LEFT);

                $stmt = $pdo->prepare('UPDATE distribusi SET no_transaksi = ? WHERE id = ?');
                $stmt->execute([$no_trx, $dist_id]);

                $pdo->commit();
                admin_set_pesan(
                    'success',
                    'Restock ' . $no_trx . ' dicatat: ' . $qty . ' bungkus "' . $produk['nama'] . '" ke ' . $toko['nama'] . '.'
                );
                header('Location: toko.php?aksi=riwayat&id=' . $toko_id);
                exit;
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                admin_set_pesan('error', 'Restock gagal: ' . $e->getMessage());
                error_log('Kesalahan restock: ' . $e->getMessage());
                header('Location: toko.php?aksi=restock&id=' . $toko_id);
                exit;
            }
        }
        header('Location: toko.php?aksi=restock&id=' . $toko_id);
        exit;
    }

    if ($aksi === 'batal_restock') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Permintaan pembatalan sudah pernah dikirim. Restock tidak dibatalkan dua kali.');
            header('Location: toko.php?aksi=riwayat&id=' . (int) ($_POST['toko_id'] ?? 0));
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $toko_id = (int) ($_POST['toko_id'] ?? 0);
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT d.id, d.toko_id, d.produk_id, d.qty, d.no_transaksi, d.status, d.created_at
                 FROM distribusi d WHERE d.id = ? FOR UPDATE'
            );
            $stmt->execute([$id]);
            $dist = $stmt->fetch();

            if (!$dist) {
                throw new RuntimeException('Transaksi restock tidak ditemukan.');
            }
            if ($dist['status'] !== 'dicatat') {
                throw new RuntimeException('Restock ini sudah dibatal atau tidak dapat dibatalkan.');
            }

            /* Pembatalan hanya aman jika BELUM ada transaksi lanjutan untuk
               (toko, produk) yang dibuat setelah distribusi ini:
               laporan penjualan atau retur yang bergantung pada barang
               yang dikirim padre restock ini. */
            $dept = [];
            $stmt = $pdo->prepare(
                "SELECT no_transaksi FROM penjualan_toko
                 WHERE toko_id = ? AND produk_id = ?
                   AND status <> 'batal' AND created_at >= ?
                 ORDER BY id ASC LIMIT 3"
            );
            $stmt->execute([(int) $dist['toko_id'], (int) $dist['produk_id'], (string) $dist['created_at']]);
            foreach ($stmt->fetchAll() as $r) {
                $dept[] = 'laporan penjualan ' . $r['no_transaksi'];
            }
            $stmt = $pdo->prepare(
                "SELECT no_transaksi FROM retur_toko
                 WHERE toko_id = ? AND produk_id = ?
                   AND status <> 'batal' AND created_at >= ?
                 ORDER BY id ASC LIMIT 3"
            );
            $stmt->execute([(int) $dist['toko_id'], (int) $dist['produk_id'], (string) $dist['created_at']]);
            foreach ($stmt->fetchAll() as $r) {
                $dept[] = 'retur ' . $r['no_transaksi'];
            }
            if ($dept !== []) {
                throw new RuntimeException(
                    'Restock ini tidak dapat dibatalkan karena sudah ada transaksi lanjutan yang bergantung padanya: '
                    . implode(', ', $dept) . '. Batalkan terlebih dahulu transaksi tersebut atau lakukan retur stok.'
                );
            }

            /* Stok pusat tidak digunakan: pembatalan hanya menandai distribusi
               batal; stok toko otomatis berkurang kembali karena riwayat
               distribusi batal tidak ikut dihitung stok toko. */

            $stmt = $pdo->prepare("UPDATE distribusi SET status = 'batal' WHERE id = ?");
            $stmt->execute([(int) $dist['id']]);

            $pdo->commit();
            admin_set_pesan(
                'success',
                'Restock ' . $dist['no_transaksi'] . ' dibatalkan; ditandai batal di riwayat distribusi dan dikurangi dari stok toko.'
            );
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Gagal membatalkan restock: ' . $e->getMessage());
            error_log('Kesalahan batal restock: ' . $e->getMessage());
        }
        header('Location: toko.php?aksi=riwayat&id=' . $toko_id);
        exit;
    }

    if ($aksi === 'konfirmasi_harga') {
        $pt_id   = (int) ($_POST['produk_toko_id'] ?? 0);
        $toko_id = (int) ($_POST['toko_id'] ?? 0);
        try {
            $stmt = $pdo->prepare(
                'UPDATE produk_toko SET harga_terkonfirmasi = 1
                 WHERE id = ? AND toko_id = ? AND harga_sepakatan > 0'
            );
            $stmt->execute([$pt_id, $toko_id]);
            if ($stmt->rowCount() > 0) {
                admin_set_pesan('success', 'Harga kesepakatan dikonfirmasi. Produk ini kini diizinkan untuk restock.');
            } else {
                admin_set_pesan(
                    'error',
                    'Konfirmasi gagal: harga belum tersimpan atau masih 0. Simpan harga yang valid terlebih dahulu.'
                );
            }
        } catch (\Throwable $e) {
            admin_set_pesan('error', 'Gagal mengonfirmasi harga.');
            error_log('Kesalahan konfirmasi harga: ' . $e->getMessage());
        }
        header('Location: toko.php?aksi=harga&id=' . $toko_id);
        exit;
    }

    admin_set_pesan('error', 'Aksi tidak dikenal.');
    header('Location: toko.php');
    exit;
}

/* ============================================================
   Koneksi database gagal (pesan aman)
   ============================================================ */

if (!($pdo instanceof PDO)) {
    require_once __DIR__ . '/partials/header.php';
    echo '<div class="admin-alert admin-alert-error">Tidak dapat terhubung ke database. Perubahan tidak dapat disimpan.</div>';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

$flash   = toko_ambil_flash();
$aksi_get = (string) ($_GET['aksi'] ?? '');

/* ============================================================
   Tampilan form tambah / edit
   ============================================================ */

if ($aksi_get === 'tambah') {
    $mode   = 'tambah';
    $nilai  = $flash['input'] ?? [];
    $errors = $flash['errors'] ?? [];
    require_once __DIR__ . '/partials/toko_form.php';
    exit;
}

if ($aksi_get === 'edit') {
    $id  = (int) ($_GET['id'] ?? 0);
    $toko = null;
    try {
        $stmt = $pdo->prepare(
            'SELECT id, nama, kontak_person, no_wa, alamat, catatan, jenis_kerja_sama, aktif
             FROM toko WHERE id = ?'
        );
        $stmt->execute([$id]);
        $toko = $stmt->fetch();
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat data toko.');
        error_log('Kesalahan muat toko: ' . $e->getMessage());
    }

    if (!$toko) {
        admin_set_pesan('error', 'Toko tidak ditemukan.');
        header('Location: toko.php');
        exit;
    }

    $mode  = 'edit';
    $nilai = [
        'nama'          => $toko['nama'],
        'kontak_person' => $toko['kontak_person'],
        'no_wa'         => $toko['no_wa'],
        'alamat'        => $toko['alamat'],
        'catatan'       => $toko['catatan'],
        'aktif'         => $toko['aktif'],
    ];
    $errors = [];
    require_once __DIR__ . '/partials/toko_form.php';
    exit;
}

/* ============================================================
   Tampilan atur harga kesepakatan per toko
   ============================================================ */

if ($aksi_get === 'harga') {
    $id = (int) ($_GET['id'] ?? 0);
    $toko = null;
    try {
        $stmt = $pdo->prepare('SELECT id, nama FROM toko WHERE id = ?');
        $stmt->execute([$id]);
        $toko = $stmt->fetch();
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat data toko.');
    }

    if (!$toko) {
        admin_set_pesan('error', 'Toko tidak ditemukan.');
        header('Location: toko.php');
        exit;
    }

    $produk = [];
    $harga_toko = [];
    $produk_toko_ada = tabel_ada($pdo, 'produk_toko');

    try {
        $stmt = $pdo->prepare(
            'SELECT p.id, p.nama, p.berat_gram, p.harga, k.nama AS kategori,
                    pt.harga_sepakatan AS harga_toko, pt.harga_terkonfirmasi, pt.id AS produk_toko_id
             FROM produk p
             JOIN kategori k ON k.id = p.kategori_id
             LEFT JOIN produk_toko pt ON pt.produk_id = p.id AND pt.toko_id = ?
             WHERE p.aktif = 1 ORDER BY k.nama, p.nama'
        );
        $stmt->execute([$id]);
        $produk = $stmt->fetchAll();

        if ($produk_toko_ada) {
            $stmt = $pdo->prepare('SELECT produk_id, harga_sepakatan FROM produk_toko WHERE toko_id = ?');
            $stmt->execute([$id]);
            foreach ($stmt->fetchAll() as $row) {
                $harga_toko[(int) $row['produk_id']] = $row['harga_sepakatan'];
            }
        }
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat data harga.');
        error_log('Kesalahan data harga toko: ' . $e->getMessage());
    }

    $pesan = admin_ambil_pesan();
    require_once __DIR__ . '/partials/header.php';
    ?>

    <?php if ($pesan !== null): ?>
        <div class="admin-alert admin-alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['pesan']) ?></div>
    <?php endif; ?>

    <div class="admin-card">
        <h2><i class="fas fa-tags"></i> Harga Kesepakatan &mdash; <?= e($toko['nama']) ?></h2>
        <p class="admin-muted">
            Harga kesepakatan berbeda dari harga katalog publik. Perubahan harga hanya berlaku
            untuk transaksi baru; riwayat transaksi lama tetap memakai harga saat transaksi dibuat.
            Setiap perubahan harga membuat harga harus dikonfirmasi ulang sebelum restock.
            Produk mitra saat ini hanya <strong>Rengginang Matang 150 gram</strong> (10 biji); harga
            produk lain tetap dapat diatur tetapi tidak dapat dipakai untuk restock mitra.
        </p>

        <?php if (!$produk_toko_ada): ?>
            <div class="admin-alert admin-alert-error">
                Tabel <code>produk_toko</code> belum ada. Jalankan <code>database/schema_toko.sql</code> terlebih dahulu.
            </div>
        <?php else: ?>
            <form method="POST" action="toko.php">
                <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                <input type="hidden" name="aksi" value="simpan_harga">
                <input type="hidden" name="toko_id" value="<?= (int) $id ?>">

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga Katalog</th>
                                <th>Harga Kesepakatan (Rp)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produk as $p): ?>
                                <?php
                                    $pt_id    = (int) ($p['produk_toko_id'] ?? 0);
                                    $terkonf  = ((int) ($p['harga_terkonfirmasi'] ?? 0)) === 1;
                                ?>
                                <tr>
                                    <td><?= e($p['nama']) ?> (<?= (int) $p['berat_gram'] ?> g)</td>
                                    <td>Rp<?= number_format((float) $p['harga'], 0, ',', '.') ?></td>
                                    <td>
                                        <input type="text"
                                               name="harga[<?= (int) $p['id'] ?>]"
                                               value="<?= e(isset($harga_toko[(int) $p['id']]) ? number_format((float) $harga_toko[(int) $p['id']], 0, ',', '') : '') ?>"
                                               class="admin-filter-input"
                                               style="max-width:150px;"
                                               inputmode="decimal"
                                               placeholder="Kosong = belum diatur">
                                    </td>
                                    <td>
                                        <?php if ($pt_id > 0 && $terkonf): ?>
                                            <span class="admin-badge admin-badge-ok">Terkonfirmasi</span>
                                        <?php elseif ($pt_id > 0): ?>
                                            <form method="POST" action="toko.php" class="admin-cell-form" onsubmit="return confirm('Konfirmasi harga kesepakatan ini? (Harga katalog publik tidak berubah.)');">
                                                <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                                <input type="hidden" name="aksi" value="konfirmasi_harga">
                                                <input type="hidden" name="produk_toko_id" value="<?= $pt_id ?>">
                                                <input type="hidden" name="toko_id" value="<?= (int) $id ?>">
                                                <button type="submit" class="btn pesan admin-btn-sm">Konfirmasi</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="admin-muted">belum diatur</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <p class="admin-muted">
                    Kosongkan harga bila produk belum ditetapkan harganya. Harga harus lebih besar dari nol.
                    Isi harga sebagai angka bulat Rupiah, mis. <code>10000</code> atau <code>10.000</code> (tampil sebagai <code>Rp10.000</code>).
                    Pemisah titik dibaca sebagai ribuan, bukan desimal.
                </p>

                <button type="submit" class="btn pesan"><i class="fas fa-save"></i> Simpan Harga</button>
                <a href="toko.php" class="btn katalog">Kembali</a>
            </form>
        <?php endif; ?>
    </div>

    <?php require_once __DIR__ . '/partials/footer.php'; ?>
    <?php exit; }

/* ============================================================
   Tampilan detail toko: stok per produk (Tahap B)
   ============================================================ */

if ($aksi_get === 'detail') {
    $id = (int) ($_GET['id'] ?? 0);
    try {
        $stmt = $pdo->prepare('SELECT id, nama, jenis_kerja_sama, aktif FROM toko WHERE id = ?');
        $stmt->execute([$id]);
        $toko = $stmt->fetch();
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat data toko.');
        error_log('Kesalahan muat toko (detail): ' . $e->getMessage());
        $toko = null;
    }
    if (!$toko) {
        admin_set_pesan('error', 'Toko tidak ditemukan.');
        header('Location: toko.php');
        exit;
    }

    $stok_sql_pair = toko_stok_pair_sql((string) $id);
    $produk_rows = [];
    try {
        $stmt = $pdo->prepare(
            "SELECT p.id, p.nama, p.berat_gram,
                COALESCE((SELECT pt.harga_sepakatan FROM produk_toko pt
                          WHERE pt.toko_id = {$id} AND pt.produk_id = p.id), 0) AS harga,
                COALESCE((SELECT pt.harga_terkonfirmasi FROM produk_toko pt
                          WHERE pt.toko_id = {$id} AND pt.produk_id = p.id), 0) AS harga_terkonfirmasi,
                COALESCE({$stok_sql_pair}, 0) AS stok_toko
             FROM produk p
             WHERE 1 = 1 " . produk_mitra_syarat_sql() . "
             ORDER BY p.nama"
        );
        $stmt->execute();
        $produk_rows = $stmt->fetchAll();
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat detail stok toko (pastikan skema transaksi toko dijalankan).');
        error_log('Kesalahan detail toko: ' . $e->getMessage());
    }

    $pesan = admin_ambil_pesan();
    require_once __DIR__ . '/partials/header.php';
    require __DIR__ . '/partials/toko_detail.php';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

/* ============================================================
   Tampilan form restock (Tahap B)
   ============================================================ */

if ($aksi_get === 'restock') {
    $id = (int) ($_GET['id'] ?? 0);
    $toko = null;
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare('SELECT id, nama, aktif FROM toko WHERE id = ?');
            $stmt->execute([$id]);
            $toko = $stmt->fetch();
            if (!$toko) {
                admin_set_pesan('error', 'Toko tidak ditemukan.');
                header('Location: toko.php');
                exit;
            }
        } catch (\Throwable $e) {
            admin_set_pesan('error', 'Gagal memuat data toko.');
            error_log('Kesalahan muat toko (restock): ' . $e->getMessage());
            $toko = null;
        }
    }

    $daftar_toko = [];
    try {
        $daftar_toko = $pdo->query('SELECT id, nama FROM toko WHERE aktif = 1 ORDER BY nama')->fetchAll();
    } catch (\Throwable $e) {
        error_log('Kesalahan daftar toko (restock): ' . $e->getMessage());
    }

    $pasangan = [];
    if ($toko) {
        try {
            $stmt = $pdo->prepare(
                'SELECT pt.produk_id, pt.harga_sepakatan, p.nama, p.berat_gram
                 FROM produk_toko pt
                 JOIN produk p ON p.id = pt.produk_id
                 WHERE pt.toko_id = ? AND pt.harga_terkonfirmasi = 1
                   AND pt.harga_sepakatan > 0
                   ' . produk_mitra_syarat_sql() . '
                 ORDER BY p.nama'
            );
            $stmt->execute([(int) $toko['id']]);
            $pasangan = $stmt->fetchAll();
        } catch (\Throwable $e) {
            admin_set_pesan('error', 'Gagal memuat daftar harga kesepakatan.');
            error_log('Kesalahan pasangan restock: ' . $e->getMessage());
        }
    }

    $pesan = admin_ambil_pesan();
    require_once __DIR__ . '/partials/header.php';
    require __DIR__ . '/partials/toko_restock.php';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

/* ============================================================
   Tampilan riwayat transaksi toko (Tahap B: restock)
   ============================================================ */

if ($aksi_get === 'riwayat') {
    $id = (int) ($_GET['id'] ?? 0);
    try {
        $stmt = $pdo->prepare('SELECT id, nama, aktif FROM toko WHERE id = ?');
        $stmt->execute([$id]);
        $toko = $stmt->fetch();
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat data toko.');
        error_log('Kesalahan muat toko (riwayat): ' . $e->getMessage());
        $toko = null;
    }
    if (!$toko) {
        admin_set_pesan('error', 'Toko tidak ditemukan.');
        header('Location: toko.php');
        exit;
    }

    $restock_rows = [];
    try {
        $stmt = $pdo->prepare(
            'SELECT d.id, d.no_transaksi, d.tanggal, d.qty, d.harga_sepakatan_snapshot,
                    d.catatan, d.status, p.nama AS produk_nama, p.berat_gram
             FROM distribusi d
             JOIN produk p ON p.id = d.produk_id
             WHERE d.toko_id = ?
             ORDER BY d.id ASC'
        );
        $stmt->execute([$id]);
        $restock_rows = $stmt->fetchAll();
    } catch (\Throwable $e) {
        admin_set_pesan('error', 'Gagal memuat riwayat restock.');
        error_log('Kesalahan riwayat restock: ' . $e->getMessage());
    }

    $koreksi_rows = [];
    try {
        $stmt = $pdo->prepare(
            'SELECT k.id, k.no_transaksi, k.tanggal, k.perubahan, k.alasan,
                    k.admin_nama, k.created_at, p.nama AS produk_nama, p.berat_gram
             FROM koreksi_stok_toko k
             JOIN produk p ON p.id = k.produk_id
             WHERE k.toko_id = ?
             ORDER BY k.id ASC'
        );
        $stmt->execute([$id]);
        $koreksi_rows = $stmt->fetchAll();
    } catch (\Throwable $e) {
        error_log('Kesalahan riwayat koreksi: ' . $e->getMessage());
    }

    $pesan = admin_ambil_pesan();
    require_once __DIR__ . '/partials/header.php';
    require __DIR__ . '/partials/toko_riwayat.php';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

/* ============================================================
   Tampilan daftar toko
   ============================================================ */

$flash = null;
$cari    = trim((string) ($_GET['cari'] ?? ''));
$status  = (string) ($_GET['status'] ?? 'semua');

if (!in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
    $status = 'semua';
}

$stok_sql_list = toko_stok_pair_sql('t.id');
$distribusi_ada = tabel_ada($pdo, 'distribusi');
$restok_terakhir_sql = $distribusi_ada
    ? "(SELECT MAX(d.tanggal) FROM distribusi d WHERE d.toko_id = t.id AND d.status = 'dicatat')"
    : 'NULL';
$sql = "SELECT t.id, t.nama, t.kontak_person, t.no_wa, t.alamat, t.catatan, t.aktif,
    SUM(CASE WHEN p.id IS NOT NULL THEN COALESCE($stok_sql_list, 0) ELSE 0 END) AS stok_toko,
    $restok_terakhir_sql AS restok_terakhir,
    (SELECT MIN(pt.harga_sepakatan) FROM produk_toko pt
      WHERE pt.toko_id = t.id AND pt.harga_terkonfirmasi = 1) AS harga_min,
    (SELECT MAX(pt.harga_sepakatan) FROM produk_toko pt
      WHERE pt.toko_id = t.id AND pt.harga_terkonfirmasi = 1) AS harga_max,
    (SELECT COUNT(*) FROM produk_toko pt
      WHERE pt.toko_id = t.id AND pt.harga_terkonfirmasi = 1) AS harga_jumlah
  FROM toko t
  LEFT JOIN produk p ON p.aktif = 1
  WHERE 1 = 1";
$params = [];

if ($cari !== '') {
    $sql .= ' AND t.nama LIKE ?';
    $params[] = '%' . $cari . '%';
}
if ($status === 'aktif') {
    $sql .= ' AND t.aktif = 1';
} elseif ($status === 'nonaktif') {
    $sql .= ' AND t.aktif = 0';
}
$sql .= ' GROUP BY t.id ORDER BY t.aktif DESC, t.nama';

$toko_list = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $toko_list = $stmt->fetchAll();
} catch (\Throwable $e) {
    admin_set_pesan('error', 'Gagal memuat daftar toko.');
    error_log('Kesalahan daftar toko: ' . $e->getMessage());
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
    <h2><i class="fas fa-store"></i> Daftar Toko / Mitra</h2>

    <form method="GET" action="toko.php" class="admin-filter-form">
        <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama toko..." class="admin-filter-input">
        <select name="status" class="admin-filter-select">
            <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
            <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn pesan"><i class="fas fa-filter"></i> Terapkan</button>
        <a href="toko.php" class="btn katalog">Reset</a>
    </form>

    <a href="toko.php?aksi=tambah" class="btn pesan"><i class="fas fa-plus"></i> Tambah Toko</a>

    <?php if (empty($toko_list)): ?>
        <p class="admin-muted">Belum ada toko yang cocok.</p>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Status</th>
                        <th>Stok di Toko</th>
                        <th>Harga Kesepakatan</th>
                        <th>Restock Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($toko_list as $t): ?>
                        <tr>
                            <td><?= (int) $t['id'] ?></td>
                            <td>
                                <?= e($t['nama']) ?><br>
                                <span class="admin-muted hint-key-suffix">
                                    <?= e($t['kontak_person'] !== null && $t['kontak_person'] !== '' ? $t['kontak_person'] : '') ?>
                                    <?= ($t['no_wa'] !== null && $t['no_wa'] !== '') ? ' &middot; WA ' . e($t['no_wa']) : '' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int) $t['aktif'] === 1): ?>
                                    <span class="admin-badge admin-badge-ok">Aktif</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-habis">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format((float) $t['stok_toko'], 0, ',', '.') ?> bungkus</td>
                            <td>
                                <?php if ((int) $t['harga_jumlah'] === 0): ?>
                                    <span class="admin-muted">belum diatur</span>
                                <?php elseif ((float) $t['harga_min'] === (float) $t['harga_max']): ?>
                                    Rp<?= number_format((float) $t['harga_min'], 0, ',', '.') ?>
                                <?php else: ?>
                                    Rp<?= number_format((float) $t['harga_min'], 0, ',', '.') ?>&ndash;<?= number_format((float) $t['harga_max'], 0, ',', '.') ?>
                                    <span class="admin-muted hint-key-suffix">(<?= (int) $t['harga_jumlah'] ?> produk)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($t['restok_terakhir'])): ?>
                                    <?= e(date('d-m-Y', strtotime((string) $t['restok_terakhir']))) ?>
                                <?php else: ?>
                                    <span class="admin-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="admin-cell-actions">
                                    <a href="toko.php?aksi=detail&id=<?= (int) $t['id'] ?>" class="btn katalog admin-btn-sm">Detail</a>
                                    <a href="toko.php?aksi=restock&id=<?= (int) $t['id'] ?>" class="btn pesan admin-btn-sm">Restock</a>
                                    <a href="toko.php?aksi=riwayat&id=<?= (int) $t['id'] ?>" class="btn katalog admin-btn-sm">Riwayat</a>
                                    <a href="toko.php?aksi=harga&id=<?= (int) $t['id'] ?>" class="btn katalog admin-btn-sm">Harga</a>
                                    <a href="toko.php?aksi=edit&id=<?= (int) $t['id'] ?>" class="btn katalog admin-btn-sm">Edit</a>
                                    <form method="POST" action="toko.php" class="admin-cell-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                        <?php if ((int) $t['aktif'] === 1): ?>
                                            <button type="submit" name="aksi" value="nonaktifkan" class="btn katalog admin-btn-sm">Nonaktifkan</button>
                                        <?php else: ?>
                                            <button type="submit" name="aksi" value="aktifkan" class="btn katalog admin-btn-sm">Aktifkan</button>
                                        <?php endif; ?>
                                    </form>
                                    <form method="POST" action="toko.php" class="admin-cell-form" onsubmit="return confirm('Hapus toko ini? Tindakan ini tidak dapat dibatalkan.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                        <button type="submit" name="aksi" value="hapus" class="hapus-pos admin-btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
