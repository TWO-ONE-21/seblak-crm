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
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8">Belum ada transaksi sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): $st = order_status_badge($ord['status']); ?>
                        <tr>
                            <td><strong><?= esc($ord['invoice_code']) ?></strong></td>
                            <td><?= esc($ord['customer_name'] ?? '-') ?></td>
                            <td>
                                <span class="crm-badge secondary"><?= $ord['order_channel'] === 'online' ? 'Online' : 'Kasir' ?></span>
                                <small style="display:block; color:var(--text-muted);"><?= esc($ord['courier_service'] ?: ($ord['fulfillment_type'] === 'pickup' ? 'Ambil Sendiri' : 'Antar Lokal')) ?></small>
                            </td>
                            <td>
                                <?= esc(payment_method_label($ord['payment_method'])) ?>
                                <?php $pst = payment_status_badge($ord['payment_status'] ?? 'unpaid'); ?>
                                <small style="display:block; color:var(--text-muted);"><?= esc($pst['label']) ?></small>
                            </td>
                            <td><strong><?= rupiah($ord['total_amount']) ?></strong></td>
                            <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
                            <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
                            <td><a href="<?= site_url('owner/transaksi/' . $ord['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
