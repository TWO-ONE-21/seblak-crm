<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php $st = order_status_badge($order['status']); ?>
<div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; margin-bottom:1rem; flex-wrap:wrap;">
    <a href="<?= site_url('admin/transaksi') ?>" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-arrow-left"></i> Kembali</a>
    <div style="display:flex; gap:0.5rem; align-items:center;">
        <span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span>
        <a href="<?= site_url('admin/transaksi/struk/' . $order['id']) ?>" target="_blank" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-printer"></i> Cetak Struk</a>
    </div>
</div>

<?= $this->include('shared/qris_box') ?>
<?= view('shared/transfer_box', ['order' => $order, 'canUploadProof' => false]) ?>

<div class="split-2" style="margin-bottom:1.25rem;">
    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Detail Pelanggan &amp; Pengiriman</h2>
        <p style="margin:0.25rem 0;"><strong>Faktur:</strong> <?= esc($order['invoice_code']) ?></p>
        <p style="margin:0.25rem 0;"><strong>Nama:</strong> <?= esc($order['customer_name']) ?> <?= $order['member_phone'] ? '(' . esc($order['member_phone']) . ')' : '' ?></p>
        <p style="margin:0.25rem 0;"><strong>Layanan:</strong> <?= $order['fulfillment_type'] === 'delivery' ? 'Antar Lokal' : 'Ambil Sendiri' ?> <?= $order['courier_service'] ? '— ' . esc($order['courier_service']) : '' ?></p>
        <p style="margin:0.25rem 0;"><strong>Alamat:</strong> <?= esc($order['shipping_address'] ?: '-') ?></p>
        <p style="margin:0.25rem 0;"><strong>Pembayaran:</strong> <?= esc(payment_method_label($order['payment_method'])) ?>
            <?php $pst = order_payment_badge($order); ?>
            <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin:0 0.35rem;"><?= esc($pst['label']) ?></span>
            &bull; <strong>Total:</strong> <?= rupiah($order['total_amount']) ?>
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
        <?php if (! empty($order['payment_proof'])): ?>
            <p style="margin-top:0.6rem;">
                <a href="<?= base_url($order['payment_proof']) ?>" target="_blank" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-image-outline"></i> Cek Bukti Transfer</a>
            </p>
        <?php endif; ?>
    </section>

    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Perbarui Status &amp; Pengiriman Driver</h2>
        <p style="margin:0 0 0.75rem; font-size:0.86rem; color:var(--text-muted);">
            <strong>Catatan Terakhir:</strong> <?= esc($order['tracking_note'] ?: '-') ?>
        </p>

        <?php if (in_array($order['status'], ['completed', 'cancelled'], true)): ?>
            <div class="crm-alert <?= $order['status'] === 'completed' ? 'success' : 'error' ?>">
                Pesanan sudah berstatus akhir (<?= esc($st['label']) ?>).
            </div>
        <?php else: ?>
            <form action="<?= site_url('admin/transaksi/status/' . $order['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div style="margin-bottom:0.85rem;">
                    <label class="crm-label" for="next-status">Pilih Status Berikutnya</label>
                    <select id="next-status" name="status" class="crm-select" required>
                        <?php if ($order['status'] === 'pending'): ?>
                            <option value="processing">Verifikasi &amp; Diproses di Dapur</option>
                            <option value="cancelled">Batalkan Pesanan (Stok Dikembalikan)</option>
                        <?php elseif ($order['status'] === 'processing'): ?>
                            <?php if ($order['fulfillment_type'] === 'delivery'): ?>
                                <option value="delivering">Kirim via Driver Kurir Lokal</option>
                            <?php else: ?>
                                <option value="ready_for_pickup">Siap Diambil di Outlet</option>
                            <?php endif; ?>
                            <option value="completed">Tandai Langsung Selesai</option>
                            <option value="cancelled">Batalkan Pesanan</option>
                        <?php else: ?>
                            <option value="completed">Konfirmasi Selesai (Diterima/Diambil)</option>
                            <option value="cancelled">Batalkan Pesanan</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div style="margin-bottom:0.85rem;">
                    <label class="crm-label" for="tracking-note">Catatan Pelacakan / Nama Driver</label>
                    <input type="text" id="tracking-note" name="tracking_note" class="crm-input" placeholder="Misal: Driver Bang Riko sedang menuju lokasi">
                </div>

                <button type="submit" class="btn-crm btn-crm-primary">Simpan Perubahan Status</button>
            </form>
        <?php endif; ?>
    </section>
</div>

<section class="crm-card">
    <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Daftar Item Pesanan</h2>
    <div tabindex="0" role="region" aria-label="Item Pesanan Admin" class="table-wrapper">
        <table class="crm-table">
            <thead><tr><th>Menu / Topping</th><th>Level Pedas / Catatan</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr></thead>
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
    'baseRoute' => 'admin',
    'order'     => $order,
    'rating'    => $rating ?? null,
]) ?>
<?= $this->endSection() ?>
