<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Daftar Transaksi &amp; Pengiriman</h2>
        <form method="get" action="<?= site_url('owner/transaksi') ?>" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <input type="search" name="q" value="<?= esc($search) ?>" class="crm-input" style="width:200px;" placeholder="Cari faktur / nama...">
            <select name="channel" class="crm-select" style="width:auto;">
                <option value="all" <?= $channel === 'all' ? 'selected' : '' ?>>Semua Kanal</option>
                <option value="online" <?= $channel === 'online' ? 'selected' : '' ?>>Online</option>
                <option value="walk_in" <?= $channel === 'walk_in' ? 'selected' : '' ?>>Kasir Langsung</option>
            </select>
            <select name="status" class="crm-select" style="width:auto;">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <?php foreach (\App\Models\OrderModel::STATUS_META as $k => $m): ?>
                    <option value="<?= esc($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= esc($m['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">Filter</button>
        </form>
    </div>

    <div tabindex="0" role="region" aria-label="Daftar Transaksi Owner" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Faktur</th>
                    <th>Pelanggan</th>
                    <th>Kanal &amp; Kurir</th>
                    <th>Pembayaran</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="owner-orders-tbody">
                <?= view('owner/_orders_rows', ['orders' => $orders]) ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var tbody = document.getElementById('owner-orders-tbody');
    var lastRows = tbody ? tbody.innerHTML : '';
    var pollUrl = <?= json_encode(site_url('owner/transaksi/data')) ?> + (window.location.search || '');
    if (typeof window.crmStartPolling === 'function') {
        window.crmStartPolling(pollUrl, function (json) {
            if (tbody && typeof json.rows_html === 'string' && json.rows_html !== lastRows) {
                lastRows = json.rows_html;
                tbody.innerHTML = json.rows_html;
            }
        }, 5000);
    }
})();
</script>
<?= $this->endSection() ?>
