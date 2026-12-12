<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Pesanan Saya &amp; Pelacakan Pengiriman</h2>
        <a href="<?= site_url('user/katalog') ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-plus"></i> Pesan Lagi</a>
    </div>

    <?php if (empty($orders)): ?>
        <p style="color:var(--text-muted);">Anda belum memiliki riwayat pesanan.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Pesanan Saya" class="table-wrapper">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Faktur</th>
                        <th>Tanggal</th>
                        <th>Item</th>
                        <th>Layanan &amp; Pengiriman</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="user-orders-tbody">
                    <?= view('user/_orders_rows', ['orders' => $orders, 'ratingsMap' => $ratingsMap]) ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var tbody = document.getElementById('user-orders-tbody');
    var lastRows = tbody ? tbody.innerHTML : '';
    if (tbody && typeof window.crmStartPolling === 'function') {
        window.crmStartPolling(<?= json_encode(site_url('user/pesanan/data')) ?>, function (json) {
            if (typeof json.rows_html === 'string' && json.rows_html !== lastRows) {
                lastRows = json.rows_html;
                tbody.innerHTML = json.rows_html;
            }
        }, 5000);
    }
})();
</script>
<?= $this->endSection() ?>
