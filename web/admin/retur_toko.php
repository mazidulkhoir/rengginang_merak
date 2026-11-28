<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

$judul         = 'Retur Mitra';
$halaman_aktif = 'retur_toko.php';

require_once __DIR__ . '/db.php';

function rt_mitra_syarat_sql(string $alias = 'p'): string
{
    return "AND {$alias}.nama LIKE '%matang%' AND {$alias}.berat_gram = 150 AND {$alias}.aktif = 1";
}

function rt_stok_pair_sql(string $toko_ref): string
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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!admin_csrf_valid($csrf)) {
        admin_set_pesan('error', 'Sesi kedaluwarsa atau token tidak valid. Coba lagi.');
        header('Location: retur_toko.php');
        exit;
    }

    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'catat') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir retur sudah pernah dikirim. Retur tidak dibuat dua kali.');
            $tid = (int) ($_POST['toko_id'] ?? 0);
            $ji  = (string) ($_POST['jenis'] ?? 'stok');
            header('Location: ' . ($tid > 0 ? 'retur_toko.php?aksi=form&toko_id=' . $tid . '&jenis=' . $ji : 'retur_toko.php'));
            exit;
        }

        $toko_id     = (int) ($_POST['toko_id'] ?? 0);
        $penjualan_toko_id = (int) ($_POST['penjualan_toko_id'] ?? 0);
        $produk_id   = (int) ($_POST['produk_id'] ?? 0);
        $jenis       = (string) ($_POST['jenis'] ?? '');
        $kondisi     = (string) ($_POST['kondisi'] ?? 'layak');
        $qty         = (int) ($_POST['qty'] ?? 0);
        $tanggal     = trim((string) ($_POST['tanggal'] ?? ''));
        $catatan     = mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 255);

        $ts = strtotime($tanggal);
        $tanggal = $ts !== false ? date('Y-m-d', $ts) : date('Y-m-d');

        if ($toko_id <= 0 || $produk_id <= 0) {
            admin_set_pesan('error', 'Pilih toko dan produk terlebih dahulu.');
            header('Location: retur_toko.php?aksi=form');
            exit;
        }
        if ($jenis !== 'penjualan' && $jenis !== 'stok') {
            admin_set_pesan('error', 'Jenis retur tidak valid.');
            header('Location: retur_toko.php?aksi=form&toko_id=' . $toko_id . '&jenis=stok');
            exit;
        }
        if ($kondisi !== 'layak' && $kondisi !== 'rusak') {
            admin_set_pesan('error', 'Kondisi barang retur tidak valid.');
            header('Location: retur_toko.php?aksi=form&toko_id=' . $toko_id);
            exit;
        }
        if ($qty <= 0) {
            admin_set_pesan('error', 'Jumlah retur harus bilangan bulat lebih besar dari nol.');
            header('Location: retur_toko.php?aksi=form&toko_id=' . $toko_id);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id, nama FROM toko WHERE id = ? AND aktif = 1 FOR UPDATE');
            $stmt->execute([$toko_id]);
            $toko = $stmt->fetch();
            if (!$toko) {
                throw new RuntimeException('Toko tidak ditemukan atau sedang nonaktif.');
            }

            $stmt = $pdo->prepare('SELECT id, nama FROM produk p WHERE p.id = ? ' . rt_mitra_syarat_sql());
            $stmt->execute([$produk_id]);
            $produk = $stmt->fetch();
            if (!$produk) {
                throw new RuntimeException('Produk tidak tersedia untuk mitra (hanya Rengginang Matang 150 gram).');
            }

            $snapshot     = 0.0;
            $nilai_potong = 0.0;

            if ($jenis === 'penjualan') {
                if ($penjualan_toko_id <= 0) {
                    throw new RuntimeException('Pilih transaksi penjualan yang sudah diverifikasi terlebih dahulu.');
                }

                $stmt = $pdo->prepare(
                    'SELECT id, no_transaksi, toko_id, produk_id, qty_terjual, harga_sepakatan_snapshot, status
                     FROM penjualan_toko
                     WHERE id = ?
                     FOR UPDATE'
                );
                $stmt->execute([$penjualan_toko_id]);
                $parent = $stmt->fetch();

                if (!$parent) {
                    throw new RuntimeException('Transaksi penjualan tidak ditemukan.');
                }
                if ($parent['status'] !== 'diverifikasi') {
                    throw new RuntimeException('Retur penjualan hanya boleh merujuk transaksi penjualan berstatus diverifikasi.');
                }
                if ((int) $parent['toko_id'] !== $toko_id || (int) $parent['produk_id'] !== $produk_id) {
                    throw new RuntimeException('Transaksi penjualan tidak cocok dengan toko/produk yang dipilih.');
                }

                $stmt = $pdo->prepare(
                    "SELECT COALESCE(SUM(qty), 0) FROM retur_toko
                     WHERE penjualan_toko_id = ? AND jenis = 'penjualan' AND status IN ('tercatat','diverifikasi')"
                );
                $stmt->execute([$penjualan_toko_id]);
                $sudah_retur = (int) $stmt->fetchColumn();

                if ($sudah_retur + $qty > (int) $parent['qty_terjual']) {
                    throw new RuntimeException(
                        'Total retur untuk penjualan ' . $parent['no_transaksi'] . ' melebihi jumlah terjual. '
                        . 'Terjual: ' . (int) $parent['qty_terjual'] . ' bungkus, sudah diretur: ' . $sudah_retur . ' bungkus.'
                    );
                }

                $snapshot     = (float) $parent['harga_sepakatan_snapshot'];
                $nilai_potong = $snapshot * $qty;
            } else {
                $stmt = $pdo->prepare(
                    'SELECT ' . rt_stok_pair_sql((string) $toko_id) . ' FROM produk p WHERE p.id = ?'
                );
                $stmt->execute([$produk_id]);
                $stok = (int) $stmt->fetchColumn();
                if ($stok < $qty) {
                    throw new RuntimeException(
                        'Retur stok melebihi stok mitra tersedia. Tersedia: ' . max(0, $stok) . ' bungkus.'
                    );
                }
                $penjualan_toko_id = 0;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO retur_toko
                     (no_transaksi, toko_id, produk_id, penjualan_toko_id, tanggal, qty, jenis, kondisi, nilai_potongan, catatan, status)
                 VALUES ("", ?, ?, ?, ?, ?, ?, ?, ?, ?, "tercatat")'
            );
            $stmt->execute([
                $toko_id,
                $produk_id,
                $penjualan_toko_id,
                $tanggal,
                $qty,
                $jenis,
                $kondisi,
                $nilai_potong,
                $catatan !== '' ? $catatan : null,
            ]);
            $rt_id = (int) $pdo->lastInsertId();
            $no_trx = 'RT' . str_pad((string) $rt_id, 8, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare('UPDATE retur_toko SET no_transaksi = ? WHERE id = ?');
            $stmt->execute([$no_trx, $rt_id]);

            $pdo->commit();

            $pesan = 'Retur ' . $no_trx . ' (' . ($jenis === 'penjualan' ? 'retur penjualan' : 'retur stok')
                . ', kondisi ' . $kondisi . ') tercatat ' . $qty . ' bungkus'
                . ($jenis === 'penjualan'
                    ? '; nilai potongan Rp' . number_format($nilai_potong, 0, ',', '.') . '. Menunggu verifikasi.'
                    : '. Menunggu verifikasi.');
            admin_set_pesan('success', $pesan);
            header('Location: retur_toko.php');
            exit;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Gagal mencatat retur: ' . $e->getMessage());
            error_log('Kesalahan catat retur toko: ' . $e->getMessage());
            $back = 'retur_toko.php?aksi=form&toko_id=' . $toko_id . '&jenis=' . ($jenis === 'stok' || $jenis === 'penjualan' ? $jenis : 'stok');
            header('Location: ' . $back);
            exit;
        }
    }

    if ($aksi === 'verifikasi') {
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT id, toko_id, produk_id, penjualan_toko_id, qty, jenis, kondisi, nilai_potongan, no_transaksi, status
                 FROM retur_toko
                 WHERE id = ?
                 FOR UPDATE'
            );
            $stmt->execute([$id]);
            $rt = $stmt->fetch();

            if (!$rt) {
                throw new RuntimeException('Transaksi retur tidak ditemukan.');
            }
            if ($rt['status'] === 'diverifikasi') {
                $pdo->commit();
                admin_set_pesan('success', 'Retur ' . $rt['no_transaksi'] . ' sudah diverifikasi sebelumnya; efek tidak diterapkan dua kali.');
                header('Location: retur_toko.php');
                exit;
            }
            if ($rt['status'] !== 'tercatat') {
                throw new RuntimeException('Retur ini berstatus batal dan tidak dapat diverifikasi.');
            }

            $stmt = $pdo->prepare('SELECT id FROM toko WHERE id = ? FOR UPDATE');
            $stmt->execute([(int) $rt['toko_id']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Toko tidak ditemukan.');
            }

            if ($rt['jenis'] === 'penjualan') {
                $stmt = $pdo->prepare(
                    'SELECT id, no_transaksi, toko_id, produk_id, qty_terjual, status
                     FROM penjualan_toko
                     WHERE id = ?
                     FOR UPDATE'
                );
                $stmt->execute([(int) $rt['penjualan_toko_id']]);
                $parent = $stmt->fetch();

                if (!$parent) {
                    throw new RuntimeException('Transaksi penjualan terkait tidak ditemukan.');
                }

                $stmt = $pdo->prepare(
                    "SELECT COALESCE(SUM(qty), 0) FROM retur_toko
                     WHERE penjualan_toko_id = ? AND jenis = 'penjualan' AND status = 'diverifikasi'"
                );
                $stmt->execute([$rt['penjualan_toko_id']]);
                $sudah_div = (int) $stmt->fetchColumn();

                if ($sudah_div + (int) $rt['qty'] > (int) $parent['qty_terjual']) {
                    throw new RuntimeException(
                        'Verifikasi retur melebihi jumlah terjual pada ' . $parent['no_transaksi'] . '. '
                        . 'Terjual: ' . (int) $parent['qty_terjual'] . ' bungkus, sudah diverifikasi retur: ' . $sudah_div . ' bungkus.'
                    );
                }
            } else {
                $stmt = $pdo->prepare('SELECT id, stok FROM produk p WHERE p.id = ? ' . rt_mitra_syarat_sql() . ' FOR UPDATE');
                $stmt->execute([(int) $rt['produk_id']]);
                $produk = $stmt->fetch();
                if (!$produk) {
                    throw new RuntimeException('Produk tidak tersedia untuk mitra.');
                }

                $stmt = $pdo->prepare(
                    'SELECT ' . rt_stok_pair_sql((string) (int) $rt['toko_id']) . ' FROM produk p WHERE p.id = ?'
                );
                $stmt->execute([(int) $rt['produk_id']]);
                $stok_mitra = (int) $stmt->fetchColumn();
                if ($stok_mitra < (int) $rt['qty']) {
                    throw new RuntimeException(
                        'Stok mitra tersisa ' . max(0, $stok_mitra) . ' bungkus; verifikasi retur ' . (int) $rt['qty']
                        . ' bungkus akan membuat stok negatif.'
                    );
                }

                if ($rt['kondisi'] === 'layak') {
                    $stmt = $pdo->prepare('UPDATE produk SET stok = stok + ? WHERE id = ?');
                    $stmt->execute([(int) $rt['qty'], (int) $rt['produk_id']]);

                    $stmt = $pdo->prepare(
                        'INSERT INTO stok_log (produk_id, perubahan, keterangan, referensi_tabel, referensi_id)
                         VALUES (?, ?, ?, "retur_toko", ?)'
                    );
                    $stmt->execute([
                        (int) $rt['produk_id'],
                        (int) $rt['qty'],
                        'Retur stok ' . $rt['no_transaksi'] . ' (layak, kondisi baik): +' . (int) $rt['qty'] . ' bungkus',
                        (int) $rt['id'],
                    ]);
                }
            }

            $stmt = $pdo->prepare(
                "UPDATE retur_toko
                 SET status = 'diverifikasi', verified_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status = 'tercatat'"
            );
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                admin_set_pesan('success', 'Retur sudah diverifikasi; efek tidak diterapkan dua kali.');
                header('Location: retur_toko.php');
                exit;
            }

            $pdo->commit();

            $pesan = 'Retur ' . $rt['no_transaksi'] . ' diverifikasi.';
            if ($rt['jenis'] === 'penjualan') {
                $pesan .= ' Omzet bersih dikurangi Rp' . number_format((float) $rt['nilai_potongan'], 0, ',', '.')
                    . '; stok mitra kembali +' . (int) $rt['qty'] . ' bungkus.';
            } elseif ($rt['kondisi'] === 'layak') {
                $pesan .= ' Barang layak diterima; stok pusat diperbarui.';
            } else {
                $pesan .= ' Barang rusak; stok pusat tidak bertambah.';
            }
            admin_set_pesan('success', $pesan);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Gagal verifikasi retur: ' . $e->getMessage());
            error_log('Kesalahan verifikasi retur toko: ' . $e->getMessage());
        }
        header('Location: retur_toko.php');
        exit;
    }

    admin_set_pesan('error', 'Aksi tidak dikenal.');
    header('Location: retur_toko.php');
    exit;
}

/* Tampilan */

$aksi_get = (string) ($_GET['aksi'] ?? '');
$pesan    = admin_ambil_pesan();

if ($aksi_get === 'form') {
    $toko_id_form = (int) ($_GET['toko_id'] ?? 0);
    $jenis_form   = (string) ($_GET['jenis'] ?? 'stok');
    if ($jenis_form !== 'stok' && $jenis_form !== 'penjualan') {
        $jenis_form = 'stok';
    }

    $daftar_toko = [];
    try {
        $stmt = $pdo->query('SELECT id, nama FROM toko WHERE aktif = 1 ORDER BY nama');
        $daftar_toko = $stmt->fetchAll();
    } catch (\Throwable $e) {
        error_log('Kesalahan daftar toko (form retur): ' . $e->getMessage());
    }

    $pasangan = [];
    $penjualan_div = [];

    if ($toko_id_form > 0) {
        try {
            $stok_sql = rt_stok_pair_sql((string) $toko_id_form);
            $stmt = $pdo->prepare(
                "SELECT p.id, p.nama, p.berat_gram,
                        pt.harga_sepakatan, pt.harga_terkonfirmasi, {$stok_sql} AS stok_resmi
                 FROM produk p
                 LEFT JOIN produk_toko pt ON pt.produk_id = p.id AND pt.toko_id = {$toko_id_form}
                 WHERE 1 = 1 " . rt_mitra_syarat_sql() . "
                 ORDER BY p.nama"
            );
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) {
                if ((int) ($row['harga_terkonfirmasi'] ?? 0) === 1 && (float) $row['harga_sepakatan'] > 0) {
                    $row['stok_resmi'] = (int) $row['stok_resmi'];
                    $pasangan[] = $row;
                }
            }
        } catch (\Throwable $e) {
            error_log('Kesalahan pasangan produk (form retur): ' . $e->getMessage());
        }

        if ($jenis_form === 'penjualan') {
            try {
                $stmt = $pdo->prepare(
                    "SELECT pn.id, pn.no_transaksi, pn.tanggal, pn.qty_terjual, pn.harga_sepakatan_snapshot,
                            pr.nama AS produk_nama, pr.berat_gram, pn.produk_id,
                            COALESCE((SELECT SUM(r.qty) FROM retur_toko r
                                      WHERE r.penjualan_toko_id = pn.id AND r.jenis = 'penjualan'
                                        AND r.status IN ('tercatat','diverifikasi')), 0) AS sudah_retur
                     FROM penjualan_toko pn
                     JOIN produk pr ON pr.id = pn.produk_id
                     WHERE pn.toko_id = ? AND pn.status = 'diverifikasi' " . rt_mitra_syarat_sql('pr') . "
                     ORDER BY pn.id DESC"
                );
                $stmt->execute([$toko_id_form]);
                foreach ($stmt->fetchAll() as $row) {
                    if ((int) $row['sudah_retur'] < (int) $row['qty_terjual']) {
                        $row['sisa_retur'] = (int) $row['qty_terjual'] - (int) $row['sudah_retur'];
                        $penjualan_div[] = $row;
                    }
                }
            } catch (\Throwable $e) {
                error_log('Kesalahan penjualan diverifikasi (form retur): ' . $e->getMessage());
            }
        }
    }

    require_once __DIR__ . '/partials/header.php';
    require __DIR__ . '/partials/retur_form.php';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

$f_toko_id = (int) ($_GET['toko_id'] ?? 0);
$f_status  = (string) ($_GET['status'] ?? 'semua');
$f_dari    = trim((string) ($_GET['dari'] ?? ''));
$f_sampai  = trim((string) ($_GET['sampai'] ?? ''));

if (!in_array($f_status, ['semua', 'tercatat', 'diverifikasi', 'batal'], true)) {
    $f_status = 'semua';
}

$dari_ok   = $f_dari !== '' && strtotime($f_dari) !== false;
$sampai_ok = $f_sampai !== '' && strtotime($f_sampai) !== false;

$rows = [];
try {
    $sql = "SELECT
                rt.id, rt.no_transaksi, rt.tanggal, rt.qty, rt.jenis, rt.kondisi,
                rt.nilai_potongan, rt.status, rt.verified_at, rt.catatan, rt.created_at,
                rt.penjualan_toko_id,
                pn.no_transaksi AS penjualan_no,
                t.id AS toko_id, t.nama AS toko_nama,
                pr.nama AS produk_nama, pr.berat_gram
            FROM retur_toko rt
            JOIN toko t  ON t.id = rt.toko_id
            JOIN produk pr ON pr.id = rt.produk_id
            LEFT JOIN penjualan_toko pn ON pn.id = rt.penjualan_toko_id
            WHERE 1 = 1";
    $params = [];

    if ($f_toko_id > 0) {
        $sql .= ' AND rt.toko_id = ' . $f_toko_id;
    }
    if ($f_status !== 'semua') {
        $sql .= " AND rt.status = '" . str_replace("'", '', $f_status) . "'";
    }
    if ($dari_ok) {
        $sql .= ' AND rt.tanggal >= ?';
        $params[] = date('Y-m-d', strtotime($f_dari));
    }
    if ($sampai_ok) {
        $sql .= ' AND rt.tanggal <= ?';
        $params[] = date('Y-m-d', strtotime($f_sampai));
    }
    $sql .= ' ORDER BY rt.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (\Throwable $e) {
    error_log('Kesalahan daftar retur toko: ' . $e->getMessage());
}

$daftar_toko_filter = [];
try {
    $stmt = $pdo->query('SELECT id, nama FROM toko ORDER BY nama');
    $daftar_toko_filter = $stmt->fetchAll();
} catch (\Throwable $e) {
    error_log('Kesalahan toko filter (retur): ' . $e->getMessage());
}

require_once __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/retur_list.php';
require_once __DIR__ . '/partials/footer.php';
