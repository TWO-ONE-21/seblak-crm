<?php
$stepIndex = match ($order['status']) {
    'pending' => 1,
    'processing' => 2,
    'ready_for_pickup', 'delivering' => 3,
    'completed' => 4,
    default => 0,
};
?>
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
