<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php if (($pendingTransferProofs ?? 0) > 0): ?>
    <div class="crm-alert info" style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap; margin-bottom:1rem;">
        <div>
            <strong><i class="mdi mdi-bell-ring-outline"></i> Ada <?= (int) $pendingTransferProofs ?> bukti transfer menunggu verifikasi admin.</strong>
            <span style="display:block; font-size:0.85rem;">Pelanggan sudah mengunggah bukti transfer. Segera cek mutasi &amp; konfirmasi pesanan.</span>
        </div>
        <a href="<?= site_url('admin/transaksi?payment=proof_uploaded') ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-bank-check"></i> Cek Bukti Transfer</a>
    </div>
<?php endif; ?>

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
            <div class="kpi-label">Keranjang Belum Checkout</div>
            <div class="kpi-value"><?= (int) ($activeCartCount ?? 0) ?> Pelanggan</div>
            <div class="kpi-sub"><a href="<?= site_url('admin/keranjang') ?>">Lihat Data Keranjang</a></div>
        </div>
        <span class="kpi-icon warning"><i class="mdi mdi-cart-heart"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Rating CRM Toko</div>
            <div class="kpi-value"><?= number_format((float) ($ratingSummary['avg_rating'] ?? 0), 1, ',', '.') ?> / 5,0</div>
            <div class="kpi-sub"><?= (int) ($ratingSummary['total_reviews'] ?? 0) ?> ulasan masuk</div>
        </div>
        <span class="kpi-icon info"><i class="mdi mdi-star-circle-outline"></i></span>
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
                    <?php foreach ($recentOrders as $ord): $st = order_status_badge($ord['status']); $pst = order_payment_badge($ord); ?>
                        <tr>
                            <td><strong><?= esc($ord['invoice_code']) ?></strong></td>
                            <td><?= esc($ord['customer_name'] ?? '-') ?></td>
                            <td><?= rupiah($ord['total_amount']) ?></td>
                            <td>
                                <span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span>
                                <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.2rem;"><?= esc($pst['label']) ?></span>
                            </td>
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

<?= view('shared/recent_reviews_card', [
    'baseRoute'     => 'admin',
    'ratingSummary' => $ratingSummary ?? ['avg_rating' => 0, 'total_reviews' => 0],
    'recentReviews' => $recentReviews ?? [],
]) ?>
<?= $this->endSection() ?>
