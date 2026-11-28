<?php

declare(strict_types=1);

/*
 * Helper piutang bersama — Tahap G1.
 * Dipakai admin/pembayaran_toko.php, admin/keuangan.php, admin/laporan.php.
 *
 * Prinsip (audit Tahap G):
 *   Tagihan toko = Σ penjualan_toko.subtotal (status = diverifikasi)
 *                − Σ retur_toko.nilai_potongan (diverifikasi, jenis = penjualan)
 *                − Σ pembayaran_toko.jumlah (status = tercatat).
 *
 * Tidak pernah menghitung distribusi barang sebagai pendapatan; pembayaran
 * yang dibatalkan tidak berpengaruh. Saldo dihitung kumulatif sehingga
 * otomatis terbawa lintas bulan.
 *
 * Rumus semua helper lewat string SQL diawasi per pemanggil dengan parameter
 * int toko dan tanggal $batas ditawarkan ketat oleh pemangaian strtotime.
 */

function piutang_saldo_sql(int $toko_id, ?string $batas = null): string
{
    $t = (int) $toko_id;
    $batas_1 = '';
    $batas_2 = '';
    $batas_3 = '';
    if ($batas !== null) {
        $b = date('Y-m-d', strtotime((string) $batas));
        $batas_1 = " AND pn.tanggal <= '$b'";
        $batas_2 = " AND rt.tanggal <= '$b'";
        $batas_3 = " AND pb.tanggal <= '$b'";
    }

    return
        "COALESCE((SELECT SUM(pn.subtotal) FROM penjualan_toko pn
            WHERE pn.toko_id = {$t} AND pn.status = 'diverifikasi'{$batas_1}), 0)
      - COALESCE((SELECT SUM(rt.nilai_potongan) FROM retur_toko rt
            WHERE rt.toko_id = {$t} AND rt.status = 'diverifikasi'
              AND rt.jenis = 'penjualan'{$batas_2}), 0)
      - COALESCE((SELECT SUM(pb.jumlah) FROM pembayaran_toko pb
            WHERE pb.toko_id = {$t} AND pb.status = 'tercatat'{$batas_3}), 0)";
}

/* Bagian laporan laporan.php: total keseluruhan lintas toko (as-of tanggal). */
function piutang_total_sql(?string $batas = null): string
{
    $batas_1 = '';
    $batas_2 = '';
    $batas_3 = '';
    if ($batas !== null) {
        $b = date('Y-m-d', strtotime((string) $batas));
        $batas_1 = " AND pn.tanggal <= '$b'";
        $batas_2 = " AND rt.tanggal <= '$b'";
        $batas_3 = " AND pb.tanggal <= '$b'";
    }
    return
        "COALESCE((SELECT SUM(pn.subtotal) FROM penjualan_toko pn
            WHERE pn.status = 'diverifikasi'{$batas_1}), 0)
      - COALESCE((SELECT SUM(rt.nilai_potongan) FROM retur_toko rt
            WHERE rt.status = 'diverifikasi' AND rt.jenis = 'penjualan'{$batas_2}), 0)
      - COALESCE((SELECT SUM(pb.jumlah) FROM pembayaran_toko pb
            WHERE pb.status = 'tercatat'{$batas_3}), 0)";
}

/* Tambah metode pembayaran ke daftar metode yang tersedia. */
function piutang_metode_valid(): array
{
    return ['tunai', 'transfer', 'lainnya'];
}
