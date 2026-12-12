<?php if (empty($orders)): ?>
    <tr><td colspan="8">Belum ada transaksi sesuai filter.</td></tr>
<?php else: ?>
    <?php foreach ($orders as $ord): $st = order_status_badge($ord['status']); $pst = order_payment_badge($ord); ?>
        <tr>
            <td><strong><?= esc($ord['invoice_code']) ?></strong></td>
            <td><?= esc($ord['customer_name'] ?? '-') ?></td>
            <td>
                <span class="crm-badge secondary"><?= $ord['order_channel'] === 'online' ? 'Online' : 'Kasir' ?></span>
                <small style="display:block; color:var(--text-muted);"><?= esc($ord['courier_service'] ?: ($ord['fulfillment_type'] === 'pickup' ? 'Ambil Sendiri' : 'Antar Lokal')) ?></small>
            </td>
            <td>
                <?= esc(payment_method_label($ord['payment_method'])) ?>
                <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.2rem;"><?= esc($pst['label']) ?></span>
            </td>
            <td><strong><?= rupiah($ord['total_amount']) ?></strong></td>
            <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
            <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
            <td><a href="<?= site_url('owner/transaksi/' . $ord['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Detail</a></td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>
