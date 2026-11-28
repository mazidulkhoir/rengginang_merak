<?php

declare(strict_types=1);

/*
 * Modul Pembayaran & Piutang Mitra — Tahap G1.
 *
 * Prinsip (dari audit Tahap G):
 *   - Penjualan (status diverifikasi) menambah tagihan lewat kolom subtotal.
 *   - Retur penjualan (diverifikasi, jenis penjualan) mengurangi saldo via nilai_potongan.
 *   - Pembayaran (status tercatat) mengurangi saldo piutang.
 *   - Pembayaran batal tidak mempengaruhi saldo (audit trail tetap ada).
 *   - Distribusi barang bukan pendapatan dan tidak memengaruhi piutang.
 *   - Saldo kumulatif = otomatis terbawa lintas bulan.
 */

require_once __DIR__ . '/auth.php';
admin_wajib_masuk();

require_once __DIR__ . '/piutang.php';

$judul         = 'Pembayaran Mitra';
$halaman_aktif = 'pembayaran_toko.php';

require_once __DIR__ . '/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!admin_csrf_valid($csrf)) {
        admin_set_pesan('error', 'Sesi kedaluwarsa atau token tidak valid. Coba lagi.');
        header('Location: pembayaran_toko.php');
        exit;
    }

    $aksi = (string) ($_POST['aksi'] ?? '');

    /* ---------- Catat pembayaran ---------- */
    if ($aksi === 'catat') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Formulir pembayaran sudah pernah dikirim. Data tidak dikirim dua kali.');
            $tid = (int) ($_POST['toko_id'] ?? 0);
            header('Location: ' . ($tid > 0 ? 'pembayaran_toko.php?aksi=form&toko_id=' . $tid : 'pembayaran_toko.php'));
            exit;
        }

        $toko_id = (int) ($_POST['toko_id'] ?? 0);
        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $metode  = trim((string) ($_POST['metode'] ?? 'tunai'));
        $jumlah  = round((float) str_replace(',', '.', trim((string) ($_POST['jumlah'] ?? '0'))), 2);
        $catatan = mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 255);

        $ts = strtotime($tanggal);
        $tanggal = $ts !== false ? date('Y-m-d', $ts) : '';
        if ($ts === false) {
            admin_set_pesan('error', 'Tanggal pembayaran tidak valid.');
            header('Location: pembayaran_toko.php?aksi=form' . ($toko_id > 0 ? '&toko_id=' . $toko_id : ''));
            exit;
        }
        if (!in_array($metode, piutang_metode_valid(), true)) {
            $metode = 'tunai';
        }

        if ($toko_id <= 0) {
            admin_set_pesan('error', 'Pilih toko mitra terlebih dahulu.');
            header('Location: pembayaran_toko.php?aksi=form');
            exit;
        }
        if ($tanggal > date('Y-m-d')) {
            admin_set_pesan('error', 'Tanggal pembayaran tidak boleh berasal dari masa depan.');
            header('Location: pembayaran_toko.php?aksi=form&toko_id=' . $toko_id);
            exit;
        }
        if ($jumlah <= 0) {
            admin_set_pesan('error', 'Nominal pembayaran harus lebih besar dari nol.');
            header('Location: pembayaran_toko.php?aksi=form&toko_id=' . $toko_id);
            exit;
        }
        if ($jumlah > 9999999999.99) {
            admin_set_pesan('error', 'Nominal pembayaran terlalu besar.');
            header('Location: pembayaran_toko.php?aksi=form&toko_id=' . $toko_id);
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

            /* Saldo piutang toko pada tanggal pembayaran (kumulatif) — melarang overpayment. */
            $sql_saldo = piutang_saldo_sql($toko_id, $tanggal);
            $stmt = $pdo->prepare('SELECT ' . $sql_saldo);
            $stmt->execute();
            $saldo_sampai = (float) $stmt->fetchColumn();

            if ($saldo_sampai <= 0.005) {
                throw new RuntimeException(
                    'Tidak ada saldo piutang untuk toko ini s.d. tanggal ' . $tanggal .
                    ' (saldo: Rp' . number_format(max(0.0, $saldo_sampai), 2, ',', '.') . ').'
                );
            }
            if ($jumlah > $saldo_sampai + 0.005) {
                throw new RuntimeException(
                    'Pembayaran melebihi saldo piutang. Sisa piutang s.d. ' . $tanggal
                    . ': Rp' . number_format($saldo_sampai, 2, ',', '.') . '.'
                );
            }

            $admin_id = (int) ($_SESSION['admin_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT nama FROM admin WHERE id = ?');
            $stmt->execute([$admin_id]);
            $admin_nama = (string) ($stmt->fetchColumn() ?: 'Admin');

            $stmt = $pdo->prepare(
                'INSERT INTO pembayaran_toko
                     (no_transaksi, toko_id, tanggal, jumlah, metode, catatan, status, admin_id, admin_nama)
                 VALUES ("", ?, ?, ?, ?, ?, "tercatat", ?, ?)'
            );
            $stmt->execute([
                $toko_id,
                $tanggal,
                $jumlah,
                $metode,
                $catatan !== '' ? $catatan : null,
                $admin_id,
                $admin_nama,
            ]);
            $pb_id  = (int) $pdo->lastInsertId();
            $no_trx = 'PB' . str_pad((string) $pb_id, 8, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare('UPDATE pembayaran_toko SET no_transaksi = ? WHERE id = ?');
            $stmt->execute([$no_trx, $pb_id]);

            $saldo_baru = $saldo_sampai - $jumlah;
            $pdo->commit();

            admin_set_pesan(
                'success',
                'Pembayaran ' . $no_trx . ' tercatat sebesar Rp' . number_format($jumlah, 2, ',', '.')
                . ' (metode ' . $metode . '). Sisa piutang toko "' . $toko['nama'] . '" kini Rp'
                . number_format(max(0.0, $saldo_baru), 2, ',', '.') . '.'
            );
            header('Location: pembayaran_toko.php');
            exit;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Gagal mencatat pembayaran: ' . $e->getMessage());
            error_log('Kesalahan catat pembayaran toko: ' . $e->getMessage());
            header('Location: pembayaran_toko.php?aksi=form' . ($toko_id > 0 ? '&toko_id=' . $toko_id : ''));
            exit;
        }
    }

    /* ---------- Batal pembayaran (baris tetap ada untuk audit) ---------- */
    if ($aksi === 'batal') {
        if (!admin_kunci_form_cek((string) ($_POST['kunci_form'] ?? ''))) {
            admin_set_pesan('error', 'Konfirmasi pembatalan sudah pernah dikirim atau tidak valid. Batal pada baris yang tersedia.');
            header('Location: pembayaran_toko.php');
            exit;
        }
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id, toko_id, jumlah, no_transaksi, status FROM pembayaran_toko WHERE id = ? FOR UPDATE');
            $stmt->execute([(int) ($_POST['id'] ?? 0)]);
            $pb = $stmt->fetch();

            if (!$pb) {
                throw new RuntimeException('Pembayaran tidak ditemukan.');
            }
            if ($pb['status'] === 'batal') {
                $pdo->commit();
                admin_set_pesan('success', 'Pembayaran ' . e($pb['no_transaksi']) . ' sudah dibatalkan sebelumnya.');
                header('Location: pembayaran_toko.php');
                exit;
            }
            if ($pb['status'] !== 'tercatat') {
                throw new RuntimeException('Pembayaran ini tidak dapat dibatalkan.');
            }

            $stmt = $pdo->prepare('SELECT id, nama FROM toko WHERE id = ? FOR UPDATE');
            $stmt->execute([(int) $pb['toko_id']]);
            $toko = $stmt->fetch();
            if (!$toko) {
                throw new RuntimeException('Toko tidak tersedia.');
            }

            $stmt = $pdo->prepare(
                "UPDATE pembayaran_toko SET status = 'batal' WHERE id = ? AND status = 'tercatat'"
            );
            $stmt->execute([(int) $pb['id']]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                admin_set_pesan('success', 'Pembayaran sudah dibatalkan; tidak dibatalkan dua kali.');
                header('Location: pembayaran_toko.php');
                exit;
            }
            $pdo->commit();

            admin_set_pesan(
                'success',
                'Pembayaran ' . e($pb['no_transaksi']) . ' dibatal; nama toko "' . e($toko['nama']) . '" jumlah Rp'
                . number_format((float) $pb['jumlah'], 2, ',', '.') . ' tidak lagi mengurangi piutang.'
            );
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_set_pesan('error', 'Gagal membatalkan pembayaran: ' . $e->getMessage());
            error_log('Kesalahan batal pembayaran toko: ' . $e->getMessage());
        }
        header('Location: pembayaran_toko.php');
        exit;
    }

    admin_set_pesan('error', 'Aksi tidak dikenal.');
    header('Location: pembayaran_toko.php');
    exit;
}

/* ============================================================
   Data halaman (GET)
   ============================================================ */

$aksi_get = (string) ($_GET['aksi'] ?? '');
$pesan    = admin_ambil_pesan();

$f_toko_id = (int) ($_GET['toko_id'] ?? 0);
$f_status  = (string) ($_GET['status'] ?? 'semua');
$f_bulan   = (int) ($_GET['bulan'] ?? 0);
$f_tahun   = (int) ($_GET['tahun'] ?? 0);

if (!in_array($f_status, ['semua', 'tercatat', 'batal'], true)) {
    $f_status = 'semua';
}

$daftar_toko = [];
try {
    $stmt = $pdo->query('SELECT id, nama FROM toko ORDER BY nama');
    $daftar_toko = $stmt->fetchAll();
} catch (\Throwable $e) {
    error_log('Kesalahan daftar toko (pembayaran): ' . $e->getMessage());
}

/* Form pencatatan: toko aktif gasal saldo ini. */
$toko_pilihan = null;
$saldo_pilihan = 0.0;
if ($aksi_get === 'form' && $f_toko_id > 0) {
    try {
        $stmt = $pdo->prepare('SELECT id, nama FROM toko WHERE id = ? AND aktif = 1');
        $stmt->execute([$f_toko_id]);
        $toko_pilihan = $stmt->fetch() ?: null;
        if ($toko_pilihan === null) {
            admin_set_pesan('error', 'Toko tidak ditemukan atau sedang nonaktif.');
        } else {
            $stmt = $pdo->prepare('SELECT ' . piutang_saldo_sql((int) $f_toko_id));
            $stmt->execute();
            $saldo_pilihan = max(0.0, (float) $stmt->fetchColumn());
        }
    } catch (\Throwable $e) {
        error_log('Kesalahan saldo (form pembayaran): ' . $e->getMessage());
    }
}

/* Riwayat pembayaran */
$rows = [];
try {
    $sql = "SELECT
                pb.id, pb.no_transaksi, pb.tanggal, pb.jumlah, pb.metode, pb.status,
                pb.catatan, pb.admin_nama, pb.created_at,
                t.id AS toko_id, t.nama AS toko_nama
            FROM pembayaran_toko pb
            JOIN toko t ON t.id = pb.toko_id
            WHERE 1 = 1";
    $params = [];
    if ($f_toko_id > 0) {
        $sql .= ' AND pb.toko_id = ' . $f_toko_id;
    }
    if ($f_status !== 'semua') {
        $sql .= " AND pb.status = '" . str_replace("'", '', $f_status) . "'";
    }
    if ($f_bulan >= 1 && $f_bulan <= 12) {
        $sql .= ' AND MONTH(pb.tanggal) = ?';
        $params[] = $f_bulan;
    }
    if ($f_tahun >= 2000 && $f_tahun <= 2100) {
        $sql .= ' AND YEAR(pb.tanggal) = ?';
        $params[] = $f_tahun;
    }
    $sql .= ' ORDER BY pb.tanggal DESC, pb.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (\Throwable $e) {
    error_log('Kesalahan daftar pembayaran: ' . $e->getMessage());
}

/* Ringkasan saldo piutang per toko (kumulatif, saat ini). */
$ringkas_piutang = [];
try {
    $rows_toko = $pdo->query('SELECT id, nama, aktif FROM toko ORDER BY nama')->fetchAll();
    foreach ($rows_toko as $t) {
        $stmt = $pdo->prepare('SELECT ' . piutang_saldo_sql((int) $t['id']));
        $stmt->execute();
        $ringkas_piutang[] = [
            'id'    => (int) $t['id'],
            'nama'  => $t['nama'],
            'aktif' => (int) $t['aktif'],
            'saldo' => max(0.0, (float) $stmt->fetchColumn()),
        ];
    }
} catch (\Throwable $e) {
    error_log('Kesalahan ringkasan piutang per toko: ' . $e->getMessage());
}

$total_piutang = 0.0;
foreach ($ringkas_piutang as $r) {
    $total_piutang += $r['saldo'];
}
$total_tercatat = 0.0;
foreach ($rows as $r) {
    if ((string) $r['status'] === 'tercatat') {
        $total_tercatat += (float) $r['jumlah'];
    }
}

require_once __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/pembayaran_page.php';
require_once __DIR__ . '/partials/footer.php';
