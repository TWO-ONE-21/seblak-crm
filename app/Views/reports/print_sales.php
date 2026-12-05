<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Cetak Laporan Penjualan') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/print.css') ?>">
</head>
<body>
    <div class="print-toolbar no-print">
        <a href="javascript:history.back()" class="print-btn">&larr; Kembali</a>
        <button type="button" class="print-btn primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <main class="print-sheet">
        <header class="letterhead">
            <div>
                <h1><?= esc($store['store_name']) ?></h1>
                <p><?= esc($store['address']) ?></p>
                <p>WhatsApp: <?= esc($store['contact_whatsapp']) ?> | Jam Buka: <?= esc($store['operating_hours']) ?></p>
            </div>
            <div style="text-align:right;">
                <strong>LAPORAN PENJUALAN &amp; CRM</strong>
                <p>Periode: <?= esc(indo_date($startDate)) ?> s.d. <?= esc(indo_date($endDate)) ?></p>
                <p>Dicetak: <?= esc(indo_date(date('Y-m-d H:i:s'), true)) ?></p>
            </div>
        </header>

        <section class="summary-boxes">
            <div class="summary-box">
                <small>Total Omzet Selesai</small>
                <strong><?= rupiah($report['total_revenue']) ?></strong>
            </div>
            <div class="summary-box">
                <small>Jumlah Transaksi</small>
                <strong><?= (int) $report['total_orders'] ?> Pesanan (AOV <?= rupiah($report['avg_order']) ?>)</strong>
            </div>
            <div class="summary-box">
                <small>Efektivitas Promo</small>
                <strong><?= (int) $report['promo_used'] ?>x (<?= rupiah($report['total_discount']) ?>)</strong>
            </div>
            <div class="summary-box">
                <small>Retensi &amp; Target Bulan</small>
                <strong><?= (int) $kpis['retention_rate'] ?>% | <?= rupiah($monthTarget) ?></strong>
            </div>
        </section>

        <h3 style="margin:0 0 0.5rem;">Rincian Transaksi Penjualan Selesai</h3>
        <table class="report-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>No. Faktur</th>
                    <th>Pelanggan</th>
                    <th>Kanal</th>
                    <th>Promo</th>
                    <th class="text-right">Diskon</th>
                    <th class="text-right">Total Bayar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($report['orders'])): ?>
                    <tr><td colspan="8" style="text-align:center;">Tidak ada data transaksi selesai pada periode ini.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($report['orders'] as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= esc(indo_date($row['created_at'])) ?></td>
                            <td><?= esc($row['invoice_code']) ?></td>
                            <td><?= esc($row['customer_name'] ?? '-') ?></td>
                            <td><?= $row['order_channel'] === 'online' ? 'Online' : 'Kasir' ?></td>
                            <td><?= esc($row['promo_code'] ?: '-') ?></td>
                            <td class="text-right"><?= rupiah($row['discount_amount']) ?></td>
                            <td class="text-right"><strong><?= rupiah($row['total_amount']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-right">TOTAL KESELURUHAN</th>
                    <th class="text-right"><?= rupiah($report['total_discount']) ?></th>
                    <th class="text-right"><?= rupiah($report['total_revenue']) ?></th>
                </tr>
            </tfoot>
        </table>

        <h3 style="margin:0 0 0.5rem;">Ringkasan Distribusi Segmen Pelanggan (RFM)</h3>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Champions (13–15)</th>
                    <th>Loyal Customers (10–12)</th>
                    <th>Potential Loyalist (7–9)</th>
                    <th>At Risk (5–6)</th>
                    <th>Lost / Hibernating (3–4)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= (int) ($segments['champions'] ?? 0) ?> Member</td>
                    <td><?= (int) ($segments['loyal'] ?? 0) ?> Member</td>
                    <td><?= (int) ($segments['potential'] ?? 0) ?> Member</td>
                    <td><?= (int) ($segments['at_risk'] ?? 0) ?> Member</td>
                    <td><?= (int) ($segments['lost'] ?? 0) ?> Member</td>
                </tr>
            </tbody>
        </table>

        <div class="signature-area">
            <div class="signature-box">
                <div>Asahan, <?= esc(indo_date(date('Y-m-d'))) ?></div>
                <div>Pemilik UMKM <?= esc($store['store_name']) ?></div>
                <div class="signature-space"></div>
                <strong><u><?= esc($store['owner_name']) ?></u></strong>
            </div>
        </div>
    </main>
</body>
</html>
