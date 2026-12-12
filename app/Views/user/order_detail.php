<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
$st = order_status_badge($order['status']);
$stepIndex = match ($order['status']) {
    'pending' => 1,
    'processing' => 2,
    'ready_for_pickup', 'delivering' => 3,
    'completed' => 4,
    default => 0,
};
?>
<div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; margin-bottom:1rem; flex-wrap:wrap;">
    <a href="<?= site_url('user/pesanan') ?>" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-arrow-left"></i> Kembali</a>
    <div style="display:flex; gap:0.5rem; align-items:center;">
        <span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span>
        <a href="<?= site_url('user/pesanan/struk/' . $order['id']) ?>" target="_blank" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-printer"></i> Cetak Faktur</a>
    </div>
</div>

<?= $this->include('shared/qris_box') ?>
<?= view('shared/transfer_box', ['order' => $order, 'canUploadProof' => true]) ?>

<section class="crm-card" style="margin-bottom:1.25rem;">
    <h2 class="crm-card-title">Status Pesanan <?= esc($order['invoice_code']) ?></h2>

    <?php if ($order['status'] === 'cancelled'): ?>
        <div class="crm-alert error" style="margin-top:0.85rem;">Pesanan ini dibatalkan: <?= esc($order['tracking_note'] ?: '-') ?></div>
    <?php else: ?>
        <div class="order-stepper">
            <div class="step-box <?= $stepIndex > 1 ? 'done' : ($stepIndex === 1 ? 'current' : '') ?>">1. Menunggu Konfirmasi</div>
            <div class="step-box <?= $stepIndex > 2 ? 'done' : ($stepIndex === 2 ? 'current' : '') ?>">2. Diproses di Dapur</div>
            <div class="step-box <?= $stepIndex > 3 ? 'done' : ($stepIndex === 3 ? 'current' : '') ?>">
                3. <?= $order['fulfillment_type'] === 'delivery' ? 'Sedang Diantar Kurir' : 'Siap Diambil' ?>
            </div>
            <div class="step-box <?= $stepIndex === 4 ? 'done' : '' ?>">4. Selesai Diterima</div>
        </div>
    <?php endif; ?>

    <p style="margin:0.5rem 0; font-size:0.9rem;">
        <strong>Info Pengiriman / Driver:</strong> <?= esc($order['tracking_note'] ?: '-') ?>
    </p>

    <?php if (in_array($order['status'], ['delivering', 'ready_for_pickup'], true)): ?>
        <div class="crm-alert info" style="justify-content:space-between; flex-wrap:wrap; margin-top:0.9rem; margin-bottom:0;">
            <span>Pesanan sudah <?= $order['status'] === 'delivering' ? 'dikirim oleh driver kurir' : 'siap diambil' ?>. Klik tombol jika pesanan sudah Anda terima:</span>
            <form action="<?= site_url('user/pesanan/terima/' . $order['id']) ?>" method="post" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn-crm btn-crm-success">
                    <i class="mdi mdi-check-decagram"></i> Pesanan Diterima
                </button>
            </form>
        </div>
    <?php endif; ?>
</section>

<div class="split-2">
    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Rincian Item</h2>
        <div tabindex="0" role="region" aria-label="Rincian Item Pelanggan" class="table-wrapper">
            <table class="crm-table">
                <thead><tr><th>Menu</th><th>Catatan</th><th>Qty</th><th>Subtotal</th></tr></thead>
                <tbody>
                    <?php foreach ($order['items'] as $it): ?>
                        <tr>
                            <td><strong><?= esc($it['product_name']) ?></strong></td>
                            <td><?= esc($it['notes'] ?: '-') ?></td>
                            <td><?= (int) $it['quantity'] ?>x</td>
                            <td><strong><?= rupiah($it['item_subtotal']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Rincian Pembayaran</h2>
        <p style="margin:0.25rem 0;"><strong>Layanan:</strong> <?= $order['fulfillment_type'] === 'delivery' ? esc($order['courier_service']) : 'Ambil Sendiri' ?></p>
        <p style="margin:0.25rem 0;"><strong>Alamat:</strong> <?= esc($order['shipping_address']) ?></p>
        <p style="margin:0.25rem 0;"><strong>Metode:</strong> <?= esc(payment_method_label($order['payment_method'])) ?>
            <?php $pst = order_payment_badge($order); ?>
            <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.35rem;"><?= esc($pst['label']) ?></span>
        </p>
        <?php if ($order['payment_method'] === 'transfer' && ($tb = transfer_bank_info($order['transfer_bank'] ?? null))): ?>
            <p style="margin:0.25rem 0;"><strong>Bank Tujuan:</strong> <?= esc($tb['name']) ?> (<?= esc($tb['account']) ?>)</p>
            <?php if (! empty($order['transfer_code'])): ?>
                <p style="margin:0.25rem 0;"><strong>Kode Transfer:</strong> <code><?= esc($order['transfer_code']) ?></code></p>
            <?php endif; ?>
        <?php endif; ?>
        <hr style="border:none; border-top:1px solid var(--border-color); margin:0.75rem 0;">
        <p style="margin:0.25rem 0;">Subtotal: <strong><?= rupiah($order['subtotal']) ?></strong></p>
        <p style="margin:0.25rem 0;">Diskon Promo: <strong style="color:var(--success);">-<?= rupiah($order['discount_amount']) ?></strong></p>
        <p style="margin:0.25rem 0;">Ongkos Kirim: <strong><?= rupiah($order['shipping_cost']) ?></strong></p>
        <p style="margin:0.45rem 0; font-size:1.1rem;">Total Bayar: <strong style="color:var(--brand);"><?= rupiah($order['total_amount']) ?></strong></p>
    </section>
</div>

<?php if ($order['status'] === 'completed'): ?>
    <section class="crm-card" style="margin-top:1.25rem;" id="rating-section">
        <div class="crm-card-header">
            <h2 class="crm-card-title"><i class="mdi mdi-star-circle-outline" style="color:var(--warning);"></i> Penilaian &amp; Ulasan Pesanan</h2>
            <?php if (! empty($rating)): ?>
                <span class="crm-badge success"><?= (int) $rating['rating'] ?> / 5 Bintang</span>
            <?php endif; ?>
        </div>
        <?php if (! empty($rating)): ?>
            <div style="font-size:1.2rem; color:#f59e0b; letter-spacing:0.1rem; margin-bottom:0.35rem;">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="mdi <?= $s <= (int) $rating['rating'] ? 'mdi-star' : 'mdi-star-outline' ?>" aria-hidden="true"></i>
                <?php endfor; ?>
            </div>
            <p style="margin:0; font-size:0.9rem;"><?= esc($rating['review_text'] ?: 'Pelanggan tidak menulis komentar tambahan.') ?></p>
            <small style="display:block; margin-top:0.35rem; color:var(--text-muted);">Dinilai pada <?= esc(indo_date($rating['created_at'], true)) ?></small>
        <?php else: ?>
            <p style="margin:0 0 0.75rem; font-size:0.86rem; color:var(--text-muted);">Bagaimana rasa seblak dan pelayanan kami? Penilaian Anda sangat membantu peningkatan layanan CRM.</p>
            <form action="<?= site_url('user/pesanan/rating/' . $order['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div style="margin-bottom:0.75rem;">
                    <label class="crm-label">Pilih Bintang</label>
                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <label style="display:inline-flex; align-items:center; gap:0.25rem; padding:0.35rem 0.65rem; border:1px solid var(--border-color); border-radius:8px; cursor:pointer; font-size:0.86rem;">
                                <input type="radio" name="rating" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?> required>
                                <span style="color:#f59e0b;"><i class="mdi mdi-star"></i> <?= $s ?></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div style="margin-bottom:0.85rem;">
                    <label class="crm-label" for="review_text">Ulasan Singkat (Opsional)</label>
                    <textarea id="review_text" name="review_text" class="crm-textarea" rows="2" placeholder="Ceritakan pengalaman pesan Anda (rasa, porsi, kecepatan pengiriman)..."></textarea>
                </div>
                <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-send-outline"></i> Kirim Rating</button>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?= $this->endSection() ?>
