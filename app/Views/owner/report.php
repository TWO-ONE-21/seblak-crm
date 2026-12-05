<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card" style="margin-bottom:1.25rem;">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Filter Laporan Penjualan &amp; Retensi CRM</h2>
        <div style="display:flex; gap:0.5rem;">
            <a href="<?= site_url('owner/laporan/cetak?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" target="_blank" class="btn-crm btn-crm-primary">
                <i class="mdi mdi-printer"></i> Cetak Laporan Penjualan
            </a>
        </div>
    </div>

    <form method="get" action="<?= site_url('owner/laporan') ?>" class="form-grid" style="align-items:end; max-width:650px;">
        <div>
            <label class="crm-label" for="start_date">Dari Tanggal</label>
            <input type="date" id="start_date" name="start_date" class="crm-input" value="<?= esc($startDate) ?>">
        </div>
        <div>
            <label class="crm-label" for="end_date">Sampai Tanggal</label>
            <input type="date" id="end_date" name="end_date" class="crm-input" value="<?= esc($endDate) ?>">
        </div>
        <div>
            <button type="submit" class="btn-crm btn-crm-outline" style="width:100%;">Terapkan Filter</button>
        </div>
    </form>
</section>

<div class="kpi-grid">
    <article class="kpi-card">
        <div>
            <div class="kpi-label">Omzet Periode</div>
            <div class="kpi-value"><?= rupiah($report['total_revenue']) ?></div>
            <div class="kpi-sub"><?= (int) $report['total_orders'] ?> transaksi selesai</div>
        </div>
        <span class="kpi-icon success"><i class="mdi mdi-cash"></i></span>
    </article>
    <article class="kpi-card">
        <div>
            <div class="kpi-label">Rata-rata Order (AOV)</div>
            <div class="kpi-value"><?= rupiah($report['avg_order']) ?></div>
            <div class="kpi-sub">Online: <?= (int) $report['online_count'] ?> | Kasir: <?= (int) $report['walk_in_count'] ?></div>
        </div>
        <span class="kpi-icon"><i class="mdi mdi-chart-line"></i></span>
    </article>
    <article class="kpi-card">
        <div>
            <div class="kpi-label">Total Diskon Promo</div>
            <div class="kpi-value"><?= rupiah($report['total_discount']) ?></div>
            <div class="kpi-sub">Dipakai pada <?= (int) $report['promo_used'] ?> transaksi</div>
        </div>
        <span class="kpi-icon warning"><i class="mdi mdi-ticket-percent"></i></span>
    </article>
    <article class="kpi-card">
        <div>
            <div class="kpi-label">Target Bulan Berakhir</div>
            <div class="kpi-value"><?= rupiah($monthTarget) ?></div>
            <div class="kpi-sub">Indeks Loyalitas: <?= (int) $kpis['retention_rate'] ?>%</div>
        </div>
        <span class="kpi-icon info"><i class="mdi mdi-bullseye-arrow"></i></span>
    </article>
</div>

<section class="crm-card">
    <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Rekap Transaksi Selesai</h2>
    <div tabindex="0" role="region" aria-label="Rekap Laporan Penjualan" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. Faktur</th>
                    <th>Pelanggan</th>
                    <th>Kanal</th>
                    <th>Promo</th>
                    <th>Diskon</th>
                    <th>Ongkir</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($report['orders'])): ?>
                    <tr><td colspan="8">Tidak ada transaksi selesai pada rentang tanggal ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($report['orders'] as $row): ?>
                        <tr>
                            <td><?= esc(indo_date($row['created_at'])) ?></td>
                            <td><strong><?= esc($row['invoice_code']) ?></strong></td>
                            <td><?= esc($row['customer_name'] ?? '-') ?></td>
                            <td><?= $row['order_channel'] === 'online' ? 'Online' : 'Kasir' ?></td>
                            <td><?= esc($row['promo_code'] ?: '-') ?></td>
                            <td><?= rupiah($row['discount_amount']) ?></td>
                            <td><?= rupiah($row['shipping_cost']) ?></td>
                            <td><strong><?= rupiah($row['total_amount']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
