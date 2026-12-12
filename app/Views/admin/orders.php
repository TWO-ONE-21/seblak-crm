<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Daftar Pesanan Online &amp; Kasir Langsung</h2>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="<?= site_url('admin/kasir') ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-plus"></i> Catat Transaksi Kasir</a>
            <a href="<?= site_url('admin/laporan/cetak') ?>" target="_blank" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-printer"></i> Cetak Laporan</a>
        </div>
    </div>

    <div id="admin-orders-proof-banner" class="crm-alert info" style="display:<?= ($pendingTransferProofs ?? 0) > 0 ? 'flex' : 'none' ?>; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap; margin-bottom:1rem;">
        <div>
            <strong><i class="mdi mdi-bell-ring-outline"></i> <span id="admin-orders-proof-count"><?= (int) ($pendingTransferProofs ?? 0) ?></span> pesanan transfer sudah mengunggah bukti bayar.</strong>
            <span style="display:block; font-size:0.85rem;">Klik tombol di kanan untuk memfilter pesanan yang siap diverifikasi.</span>
        </div>
        <a href="<?= site_url('admin/transaksi?payment=proof_uploaded') ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-filter-check-outline"></i> Tampilkan Bukti Masuk</a>
    </div>

    <form method="get" action="<?= site_url('admin/transaksi') ?>" style="display:flex; gap:0.5rem; margin-bottom:1rem; flex-wrap:wrap;">
        <input type="search" name="q" value="<?= esc($search) ?>" class="crm-input" style="width:210px;" placeholder="Cari faktur / nama / kode...">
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
        <select name="payment" class="crm-select" style="width:auto;">
            <option value="all" <?= ($payment ?? 'all') === 'all' ? 'selected' : '' ?>>Semua Pembayaran</option>
            <option value="proof_uploaded" <?= ($payment ?? 'all') === 'proof_uploaded' ? 'selected' : '' ?>>Sudah Upload Bukti</option>
        </select>
        <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">Filter</button>
    </form>

    <div tabindex="0" role="region" aria-label="Tabel Pesanan Admin" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Faktur</th>
                    <th>Pelanggan</th>
                    <th>Layanan &amp; Bayar</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="admin-orders-tbody">
                <?= view('admin/_orders_rows', ['orders' => $orders]) ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var tbody = document.getElementById('admin-orders-tbody');
    var banner = document.getElementById('admin-orders-proof-banner');
    var countEl = document.getElementById('admin-orders-proof-count');
    var lastRows = tbody ? tbody.innerHTML : '';
    var pollUrl = <?= json_encode(site_url('admin/transaksi/data')) ?> + (window.location.search || '');
    if (typeof window.crmStartPolling === 'function') {
        window.crmStartPolling(pollUrl, function (json) {
            if (tbody && typeof json.rows_html === 'string' && json.rows_html !== lastRows) {
                lastRows = json.rows_html;
                tbody.innerHTML = json.rows_html;
            }
            if (banner && countEl && json.pending_proofs !== undefined) {
                var cnt = Number(json.pending_proofs || 0);
                countEl.textContent = String(cnt);
                banner.style.display = cnt > 0 ? 'flex' : 'none';
            }
        }, 5000);
    }
})();
</script>
<?= $this->endSection() ?>
