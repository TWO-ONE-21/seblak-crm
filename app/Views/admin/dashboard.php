<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div id="admin-dash-proof-banner" class="crm-alert info" style="display:<?= ($pendingTransferProofs ?? 0) > 0 ? 'flex' : 'none' ?>; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap; margin-bottom:1rem;">
    <div>
        <strong><i class="mdi mdi-bell-ring-outline"></i> Ada <span id="admin-dash-proof-count"><?= (int) ($pendingTransferProofs ?? 0) ?></span> bukti transfer menunggu verifikasi admin.</strong>
        <span style="display:block; font-size:0.85rem;">Pelanggan sudah mengunggah bukti transfer. Segera cek mutasi &amp; konfirmasi pesanan.</span>
    </div>
    <a href="<?= site_url('admin/transaksi?payment=proof_uploaded') ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-bank-check"></i> Cek Bukti Transfer</a>
</div>

<section class="kpi-grid">
    <article class="kpi-card">
        <div>
            <div class="kpi-label">Menunggu Verifikasi</div>
            <div class="kpi-value"><span id="kpi-pending-val"><?= (int) $pendingCount ?></span> Pesanan</div>
            <div class="kpi-sub">Perlu konfirmasi admin</div>
        </div>
        <span class="kpi-icon warning"><i class="mdi mdi-clock-alert-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Diproses / Diantar</div>
            <div class="kpi-value"><span id="kpi-active-val"><?= (int) $activeCount ?></span> Pesanan</div>
            <div class="kpi-sub">Aktif di dapur / kurir</div>
        </div>
        <span class="kpi-icon info"><i class="mdi mdi-moped-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Selesai Hari Ini</div>
            <div class="kpi-value"><span id="kpi-today-orders"><?= (int) $todayOrders ?></span> Transaksi</div>
            <div class="kpi-sub">Omzet: <span id="kpi-today-rev"><?= rupiah($todayRevenue) ?></span></div>
        </div>
        <span class="kpi-icon success"><i class="mdi mdi-check-circle-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Keranjang Belum Checkout</div>
            <div class="kpi-value"><span id="kpi-cart-val"><?= (int) ($activeCartCount ?? 0) ?></span> Pelanggan</div>
            <div class="kpi-sub"><a href="<?= site_url('admin/keranjang') ?>">Lihat Data Keranjang</a></div>
        </div>
        <span class="kpi-icon warning"><i class="mdi mdi-cart-heart"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">Rating CRM Toko</div>
            <div class="kpi-value"><span id="kpi-rating-val"><?= number_format((float) ($ratingSummary['avg_rating'] ?? 0), 1, ',', '.') ?></span> / 5,0</div>
            <div class="kpi-sub"><span id="kpi-rating-sub"><?= (int) ($ratingSummary['total_reviews'] ?? 0) ?></span> ulasan masuk</div>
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
                <tbody id="admin-dash-recent-tbody">
                    <?= view('admin/_dashboard_recent_rows', ['recentOrders' => $recentOrders]) ?>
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

<?= view('shared/executive_indicators_card', [
    'baseRoute'  => 'admin',
    'indicators' => $indicators ?? [],
]) ?>

<?= view('shared/recent_reviews_card', [
    'baseRoute'     => 'admin',
    'ratingSummary' => $ratingSummary ?? ['avg_rating' => 0, 'total_reviews' => 0],
    'recentReviews' => $recentReviews ?? [],
]) ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var tbody = document.getElementById('admin-dash-recent-tbody');
    var lastRows = tbody ? tbody.innerHTML : '';
    var banner = document.getElementById('admin-dash-proof-banner');
    var proofCnt = document.getElementById('admin-dash-proof-count');
    if (typeof window.crmStartPolling === 'function') {
        window.crmStartPolling(<?= json_encode(site_url('admin/dashboard/data')) ?>, function (json) {
            var setTxt = function (id, val) {
                var el = document.getElementById(id);
                if (el && val !== undefined) el.textContent = String(val);
            };
            setTxt('kpi-pending-val', json.pendingCount);
            setTxt('kpi-active-val', json.activeCount);
            setTxt('kpi-today-orders', json.todayOrders);
            setTxt('kpi-today-rev', json.todayRevenueFmt);
            setTxt('kpi-cart-val', json.activeCartCount);
            setTxt('kpi-rating-val', json.avgRatingFmt);
            setTxt('kpi-rating-sub', json.totalReviews);
            if (banner && proofCnt && json.pendingTransferProofs !== undefined) {
                var p = Number(json.pendingTransferProofs || 0);
                proofCnt.textContent = String(p);
                banner.style.display = p > 0 ? 'flex' : 'none';
            }
            if (tbody && typeof json.recent_orders_html === 'string' && json.recent_orders_html !== lastRows) {
                lastRows = json.recent_orders_html;
                tbody.innerHTML = json.recent_orders_html;
            }
        }, 5000);
    }
})();
</script>
<?= $this->endSection() ?>
