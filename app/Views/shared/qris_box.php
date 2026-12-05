<?php
use App\Libraries\QrSvgGenerator;

if (($order['payment_method'] ?? '') !== 'qris' || empty($order['payment_token'])) {
    return;
}

$payUrl  = site_url('bayar/' . $order['payment_token']);
$isPaid  = (($order['payment_status'] ?? 'unpaid') === 'paid');
$isCancl = (($order['status'] ?? '') === 'cancelled');
?>
<section class="crm-card" style="margin-bottom:1.25rem;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title"><i class="mdi mdi-qrcode-scan"></i> Pembayaran QRIS</h2>
            <small style="color:var(--text-muted);">
                <?php if ($isPaid): ?>
                    Pembayaran QRIS telah terverifikasi lunas pada <?= esc(indo_date($order['paid_at'], true)) ?>.
                <?php elseif ($isCancl): ?>
                    Pesanan dibatalkan.
                <?php else: ?>
                    Pindai kode QR di bawah memakai kamera ponsel lalu tekan tombol Bayar.
                <?php endif; ?>
            </small>
        </div>
        <span class="crm-badge <?= $isPaid ? 'success' : ($isCancl ? 'danger' : 'warning') ?>">
            <?= $isPaid ? 'QRIS Lunas' : ($isCancl ? 'Dibatalkan' : 'Menunggu Pembayaran') ?>
        </span>
    </div>

    <?php if (! $isPaid && ! $isCancl): ?>
        <div style="display:flex; gap:1.5rem; align-items:center; flex-wrap:wrap;">
            <div style="background:#ffffff; padding:0.9rem; border-radius:12px; border:1px solid var(--border-color); display:inline-flex;">
                <?= QrSvgGenerator::renderSvg($payUrl, 210) ?>
            </div>
            <div style="flex:1; min-width:220px;">
                <p style="margin:0 0 0.35rem; font-size:0.84rem; color:var(--text-muted);">Total yang harus dibayar</p>
                <div style="font-size:1.6rem; font-weight:800; color:var(--brand); margin-bottom:0.75rem;">
                    <?= rupiah($order['total_amount']) ?>
                </div>
                <p style="margin:0 0 0.85rem; font-size:0.85rem; color:var(--text-muted);">
                    Setelah tombol <strong>Bayar</strong> ditekan dari halaman hasil pindai, status pesanan otomatis naik ke <strong>Sedang Diproses</strong>.
                </p>
                <a href="<?= esc($payUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-crm btn-crm-primary btn-crm-sm">
                    <i class="mdi mdi-open-in-new"></i> Buka Halaman Bayar
                </a>
            </div>
        </div>

        <script>
        (function () {
            var statusUrl = '<?= site_url('bayar/' . $order['payment_token'] . '/status') ?>';
            var timer = setInterval(function () {
                fetch(statusUrl, { cache: 'no-store' })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res && res.found && (res.payment_status === 'paid' || res.status === 'cancelled')) {
                            clearInterval(timer);
                            window.location.reload();
                        }
                    })
                    .catch(function () {});
            }, 3000);
        })();
        </script>
    <?php endif; ?>
</section>
