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

    <form method="get" action="<?= site_url('admin/transaksi') ?>" style="display:flex; gap:0.5rem; margin-bottom:1rem; flex-wrap:wrap;">
        <input type="search" name="q" value="<?= esc($search) ?>" class="crm-input" style="width:210px;" placeholder="Cari faktur / nama...">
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
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7">Tidak ada pesanan sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): $st = order_status_badge($ord['status']); ?>
                        <tr>
                            <td><strong><?= esc($ord['invoice_code']) ?></strong></td>
                            <td>
                                <?= esc($ord['customer_name'] ?? '-') ?>
                                <small style="display:block; color:var(--text-muted);"><?= $ord['order_channel'] === 'online' ? 'Online' : 'Kasir' ?></small>
                            </td>
                            <td>
                                <?= $ord['fulfillment_type'] === 'delivery' ? 'Antar Lokal' : 'Ambil Sendiri' ?> &bull; <?= esc(payment_method_label($ord['payment_method'])) ?>
                                <?php if ($ord['payment_method'] === 'qris'): $pst = payment_status_badge($ord['payment_status'] ?? 'unpaid'); ?>
                                    <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.25rem;"><?= esc($pst['label']) ?></span>
                                <?php endif; ?>
                                <?php if (! empty($ord['courier_service'])): ?>
                                    <small style="display:block; color:var(--text-muted);"><?= esc($ord['courier_service']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= rupiah($ord['total_amount']) ?></strong></td>
                            <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
                            <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="<?= site_url('admin/transaksi/' . $ord['id']) ?>" class="btn-crm btn-crm-primary btn-crm-sm">Kelola</a>
                                <a href="<?= site_url('admin/transaksi/struk/' . $ord['id']) ?>" target="_blank" class="btn-crm btn-crm-outline btn-crm-sm">Struk</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
