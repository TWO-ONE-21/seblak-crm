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
