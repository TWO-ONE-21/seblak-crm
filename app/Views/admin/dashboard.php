<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="kpi-grid">
    <article class="kpi-card">
        <div>
            <div class="kpi-label">Menunggu Verifikasi</div>
            <div class="kpi-value"><?= (int) $pendingCount ?> Pesanan</div>
            <div class="kpi-sub">Perlu konfirmasi admin</div>
        </div>
        <span class="kpi-icon warning"><i class="mdi mdi-clock-alert-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Diproses / Diantar</div>
            <div class="kpi-value"><?= (int) $activeCount ?> Pesanan</div>
            <div class="kpi-sub">Aktif di dapur / kurir</div>
        </div>
        <span class="kpi-icon info"><i class="mdi mdi-moped-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Selesai Hari Ini</div>
            <div class="kpi-value"><?= (int) $todayOrders ?> Transaksi</div>
            <div class="kpi-sub">Omzet: <?= rupiah($todayRevenue) ?></div>
        </div>
        <span class="kpi-icon success"><i class="mdi mdi-check-circle-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Aksi Cepat Kasir</div>
            <div class="kpi-value" style="font-size:1rem; margin-top:0.25rem;">
                <a href="<?= site_url('admin/kasir') ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-point-of-sale"></i> Buka Kasir Langsung</a>
            </div>
            <div class="kpi-sub"><a href="<?= site_url('admin/laporan/cetak') ?>" target="_blank">Cetak Laporan Harian</a></div>
        </div>
        <span class="kpi-icon"><i class="mdi mdi-cash-register"></i></span>
    </article>
</section>

<div class="split-2">
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Antrean Pesanan Terbaru</h2>
            <a href="<?= site_url('admin/transaksi') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Kelola Semua</a>
        </div>
        <div tabindex="0" role="region" aria-label="Antrean Pesanan Admin" class="table-wrapper">
            <table class="crm-table">
                <thead><tr><th>Faktur</th><th>Pelanggan</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($recentOrders as $ord): $st = order_status_badge($ord['status']); ?>
                        <tr>
                            <td><strong><?= esc($ord['invoice_code']) ?></strong></td>
                            <td><?= esc($ord['customer_name'] ?? '-') ?></td>
                            <td><?= rupiah($ord['total_amount']) ?></td>
                            <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
                            <td><a href="<?= site_url('admin/transaksi/' . $ord['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Proses</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Pantauan Stok Menu &amp; Topping</h2>
            <a href="<?= site_url('admin/produk') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Update Stok</a>
        </div>
        <?php if (empty($lowStocks)): ?>
            <div class="crm-alert success">Semua stok menu &amp; topping dalam kondisi aman (&gt; 15 porsi).</div>
        <?php else: ?>
            <div tabindex="0" role="region" aria-label="Stok Menipis" class="table-wrapper">
                <table class="crm-table">
                    <thead><tr><th>Menu</th><th>Harga</th><th>Sisa Stok</th></tr></thead>
                    <tbody>
                        <?php foreach ($lowStocks as $ls): ?>
                            <tr>
                                <td><strong><?= esc($ls['name']) ?></strong></td>
                                <td><?= rupiah($ls['price']) ?></td>
                                <td><span class="crm-badge warning"><?= (int) $ls['stock'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
