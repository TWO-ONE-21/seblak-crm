<?php
if (! function_exists('asset_url')) {
    helper('crm');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script>
        try {
            var s = localStorage.getItem('color-scheme');
            if (s === 'light' || s === 'dark') {
                document.querySelector('meta[name="color-scheme"]').content = s;
                document.documentElement.dataset.theme = s;
            }
        } catch (e) {}
    </script>
    <title><?= esc($title ?? 'Pembayaran QRIS') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/mdi/css/materialdesignicons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/crm-theme.css') ?>">
</head>
<body style="min-height:100dvh; display:flex; align-items:center; justify-content:center; padding:1.25rem;">
    <main style="width:100%; max-width:460px;">
        <section class="crm-card" style="box-shadow:var(--shadow-md);">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; padding-bottom:0.9rem; border-bottom:1px solid var(--border-color); margin-bottom:1rem;">
                <div style="display:flex; align-items:center; gap:0.65rem;">
                    <span class="crm-brand-icon" style="width:38px; height:38px; font-size:1.2rem;"><i class="mdi mdi-qrcode-scan"></i></span>
                    <div>
                        <strong style="display:block; font-size:1rem;"><?= esc($store['store_name']) ?></strong>
                        <small style="color:var(--text-muted);">Pembayaran QRIS</small>
                    </div>
                </div>
                <span class="crm-badge primary">QRIS</span>
            </div>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="crm-alert success" role="status">
                    <i class="mdi mdi-check-circle-outline"></i>
                    <span><?= esc(session()->getFlashdata('success')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="crm-alert error" role="alert">
                    <i class="mdi mdi-alert-circle-outline"></i>
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (! $order): ?>
                <div style="text-align:center; padding:1rem 0;">
                    <i class="mdi mdi-alert-circle-outline" style="font-size:3rem; color:var(--danger);"></i>
                    <h1 style="font-size:1.15rem; margin:0.5rem 0 0.35rem;">Tagihan Tidak Ditemukan</h1>
                    <p style="color:var(--text-muted); font-size:0.88rem; margin:0;">Tautan pembayaran QRIS tidak valid atau sudah kedaluwarsa.</p>
                </div>
            <?php else: ?>
                <?php
                $st  = order_status_badge($order['status']);
                $pst = payment_status_badge($order['payment_status'] ?? 'unpaid');
                ?>
                <div style="background:var(--bg-subtle); border:1px solid var(--border-color); border-radius:12px; padding:1rem; margin-bottom:1rem; text-align:center;">
                    <div style="font-size:0.78rem; color:var(--text-muted); text-transform:uppercase; font-weight:700;">Total Tagihan</div>
                    <div style="font-size:1.85rem; font-weight:800; color:var(--brand); margin:0.2rem 0;"><?= rupiah($order['total_amount']) ?></div>
                    <div style="font-size:0.84rem; color:var(--text-muted);">
                        Faktur <strong><?= esc($order['invoice_code']) ?></strong> &bull; <?= esc($order['customer_name']) ?>
                    </div>
                    <div style="margin-top:0.55rem; display:flex; justify-content:center; gap:0.4rem; flex-wrap:wrap;">
                        <span class="crm-badge <?= esc($pst['badge']) ?>"><?= esc($pst['label']) ?></span>
                        <span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span>
                    </div>
                </div>

                <div style="margin-bottom:1rem;">
                    <div style="font-size:0.8rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.45rem;">Rincian Pesanan</div>
                    <?php foreach ($order['items'] as $it): ?>
                        <div style="display:flex; justify-content:space-between; gap:0.5rem; font-size:0.85rem; padding:0.3rem 0; border-bottom:1px dashed var(--border-color);">
                            <span><?= (int) $it['quantity'] ?>x <?= esc($it['product_name']) ?></span>
                            <strong><?= rupiah($it['item_subtotal']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                    <?php if ((int) $order['discount_amount'] > 0): ?>
                        <div style="display:flex; justify-content:space-between; font-size:0.84rem; padding-top:0.35rem; color:var(--success);">
                            <span>Diskon Promo</span>
                            <strong>-<?= rupiah($order['discount_amount']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if ((int) $order['shipping_cost'] > 0): ?>
                        <div style="display:flex; justify-content:space-between; font-size:0.84rem; padding-top:0.25rem;">
                            <span>Ongkos Kirim</span>
                            <strong><?= rupiah($order['shipping_cost']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($order['status'] === 'cancelled'): ?>
                    <div class="crm-alert error" style="margin-bottom:0;">
                        <i class="mdi mdi-close-circle-outline"></i>
                        <span>Pesanan sudah dibatalkan sehingga pembayaran tidak dapat dilanjutkan.</span>
                    </div>
                <?php elseif (($order['payment_status'] ?? 'unpaid') === 'paid'): ?>
                    <div class="crm-alert success" style="margin-bottom:0.75rem; flex-direction:column; align-items:flex-start; gap:0.25rem;">
                        <strong><i class="mdi mdi-check-decagram"></i> Pembayaran QRIS Berhasil Diterima</strong>
                        <span style="font-size:0.82rem;">Dibayar pada <?= esc(indo_date($order['paid_at'], true)) ?>. Status pesanan Anda kini: <strong><?= esc($st['label']) ?></strong>.</span>
                    </div>
                    <?php if (session('is_logged_in')): ?>
                        <?php
                        $backUrl = match (session('user_role')) {
                            'admin' => site_url('admin/transaksi/' . $order['id']),
                            'owner' => site_url('owner/transaksi/' . $order['id']),
                            default => site_url('user/pesanan/' . $order['id']),
                        };
                        ?>
                        <a href="<?= $backUrl ?>" class="btn-crm btn-crm-outline" style="width:100%;">Lihat Detail Pesanan</a>
                    <?php else: ?>
                        <p style="text-align:center; font-size:0.82rem; color:var(--text-muted); margin:0;">
                            Anda dapat menutup halaman ini. Layar pesanan akan otomatis diperbarui.
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <form action="<?= site_url('bayar/' . $token . '/konfirmasi') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-crm btn-crm-primary" style="width:100%; padding:0.85rem 1rem; font-size:1rem;">
                            <i class="mdi mdi-check-circle-outline"></i> Bayar Sekarang — <?= rupiah($order['total_amount']) ?>
                        </button>
                    </form>
                    <p style="text-align:center; font-size:0.78rem; color:var(--text-muted); margin:0.65rem 0 0;">
                        Tekan tombol <strong>Bayar Sekarang</strong> untuk menyelesaikan pembayaran tagihan ini.
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
