<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php $st = order_status_badge($order['status']); ?>
<div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; margin-bottom:1rem; flex-wrap:wrap;">
    <a href="<?= site_url('owner/transaksi') ?>" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-arrow-left"></i> Kembali</a>
    <span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span>
</div>

<div class="split-2" style="margin-bottom:1.25rem;">
    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Informasi Faktur</h2>
        <p style="margin:0.25rem 0;"><strong>No. Faktur:</strong> <?= esc($order['invoice_code']) ?></p>
        <p style="margin:0.25rem 0;"><strong>Pelanggan:</strong> <?= esc($order['customer_name']) ?></p>
        <p style="margin:0.25rem 0;"><strong>Kanal:</strong> <?= $order['order_channel'] === 'online' ? 'Pemesanan Online' : 'Kasir Langsung' ?></p>
        <p style="margin:0.25rem 0;"><strong>Pemenuhan:</strong> <?= $order['fulfillment_type'] === 'delivery' ? 'Antar Lokal' : 'Ambil Sendiri' ?> <?= $order['courier_service'] ? '(' . esc($order['courier_service']) . ')' : '' ?></p>
        <p style="margin:0.25rem 0;"><strong>Alamat:</strong> <?= esc($order['shipping_address'] ?: '-') ?></p>
        <p style="margin:0.25rem 0;"><strong>Catatan Pelacakan:</strong> <?= esc($order['tracking_note'] ?: '-') ?></p>
    </section>

    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Ringkasan Pembayaran</h2>
        <p style="margin:0.25rem 0;"><strong>Metode:</strong> <?= esc(payment_method_label($order['payment_method'])) ?>
            <?php $pst = order_payment_badge($order); ?>
            <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.35rem;"><?= esc($pst['label']) ?></span>
        </p>
        <?php if ($order['payment_method'] === 'transfer'): $bankInfo = transfer_bank_info($order['transfer_bank'] ?? null); ?>
            <?php if ($bankInfo !== null || ! empty($order['transfer_code'])): ?>
                <p style="margin:0.25rem 0;">
                    <?php if ($bankInfo !== null): ?>
                        <strong>Bank Tujuan:</strong> <?= esc($bankInfo['name']) ?> (<?= esc($bankInfo['account']) ?>)
                    <?php endif; ?>
                    <?php if (! empty($order['transfer_code'])): ?>
                        <?= $bankInfo !== null ? '&bull;' : '' ?> <strong>Kode Transfer:</strong> <code><?= esc($order['transfer_code']) ?></code>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>
        <p style="margin:0.25rem 0;"><strong>Subtotal:</strong> <?= rupiah($order['subtotal']) ?></p>
        <p style="margin:0.25rem 0;"><strong>Diskon Promo:</strong> -<?= rupiah($order['discount_amount']) ?> <?= $order['promo_code'] ? '(' . esc($order['promo_code']) . ')' : '' ?></p>
        <p style="margin:0.25rem 0;"><strong>Ongkir:</strong> <?= rupiah($order['shipping_cost']) ?></p>
        <p style="margin:0.4rem 0; font-size:1.1rem;"><strong>Total Bayar:</strong> <?= rupiah($order['total_amount']) ?></p>
        <?php if (! empty($order['payment_proof'])): ?>
            <p style="margin-top:0.75rem;">
                <a href="<?= base_url($order['payment_proof']) ?>" target="_blank" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-image-outline"></i> Lihat Bukti Transfer</a>
            </p>
        <?php endif; ?>
    </section>
</div>

<section class="crm-card">
    <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Rincian Item Pesanan</h2>
    <div tabindex="0" role="region" aria-label="Rincian Item" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Produk / Menu</th>
                    <th>Catatan / Level Pedas</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order['items'] as $it): ?>
                    <tr>
                        <td><strong><?= esc($it['product_name']) ?></strong></td>
                        <td><?= esc($it['notes'] ?: '-') ?></td>
                        <td><?= rupiah($it['unit_price']) ?></td>
                        <td><?= (int) $it['quantity'] ?>x</td>
                        <td><strong><?= rupiah($it['item_subtotal']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?= view('shared/order_rating_box', [
    'baseRoute' => 'owner',
    'order'     => $order,
    'rating'    => $rating ?? null,
]) ?>
<?= $this->endSection() ?>
