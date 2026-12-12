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
                <?php $pst = order_payment_badge($ord); ?>
                <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.25rem;"><?= esc($pst['label']) ?></span>
                <?php if ($ord['payment_method'] === 'transfer'): $bankInfo = transfer_bank_info($ord['transfer_bank'] ?? null); ?>
                    <?php if ($bankInfo !== null || ! empty($ord['transfer_code'])): ?>
                        <small style="display:block; color:var(--text-muted);">
                            <?= esc($bankInfo['name'] ?? 'Transfer Bank') ?>
                            <?php if (! empty($ord['transfer_code'])): ?>
                                &bull; Kode: <code><?= esc($ord['transfer_code']) ?></code>
                            <?php endif; ?>
                        </small>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (! empty($ord['payment_proof'])): ?>
                    <small style="display:block; margin-top:0.15rem;">
                        <a href="<?= base_url($ord['payment_proof']) ?>" target="_blank" style="font-weight:600;"><i class="mdi mdi-image-outline"></i> Lihat Bukti</a>
                    </small>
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
