<?php
if (($order['payment_method'] ?? '') !== 'transfer') {
    return;
}

$canUploadProof = $canUploadProof ?? false;
$bankInfo       = transfer_bank_info($order['transfer_bank'] ?? null);
$bankName       = $bankInfo['name'] ?? 'Transfer Bank';
$accountNo      = $bankInfo['account'] ?? ($store['bank_account_info'] ?? '-');
$accountHolder  = $bankInfo['holder'] ?? ($store['owner_name'] ?? 'Seblak Nyemil Nyempil');
$transferCode   = (string) ($order['transfer_code'] ?? '');
$hasProof       = ! empty($order['payment_proof']);
$isPaid         = (($order['payment_status'] ?? 'unpaid') === 'paid');
$isCancelled    = (($order['status'] ?? '') === 'cancelled');
$pst            = order_payment_badge($order);
$proofExt       = $hasProof ? strtolower(pathinfo((string) $order['payment_proof'], PATHINFO_EXTENSION)) : '';
$isImageProof   = in_array($proofExt, ['jpg', 'jpeg', 'png', 'webp'], true);
?>
<section class="crm-card" style="margin-bottom:1.25rem;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title"><i class="mdi mdi-bank-transfer"></i> Pembayaran <?= esc($bankName) ?></h2>
            <small style="color:var(--text-muted);">
                <?php if ($isPaid): ?>
                    Pembayaran transfer telah diverifikasi lunas<?= ! empty($order['paid_at']) ? ' pada ' . esc(indo_date($order['paid_at'], true)) : '' ?>.
                <?php elseif ($isCancelled): ?>
                    Pesanan dibatalkan.
                <?php elseif ($hasProof): ?>
                    Bukti transfer sudah diunggah dan menunggu verifikasi Admin.
                <?php else: ?>
                    Silakan transfer sesuai nominal ke rekening atau kode transfer di bawah ini, lalu unggah bukti transfer.
                <?php endif; ?>
            </small>
        </div>
        <span class="crm-badge <?= esc($pst['badge']) ?>"><?= esc($pst['label']) ?></span>
    </div>

    <div class="split-2" style="align-items:start;">
        <div style="padding:0.9rem; border-radius:10px; background:var(--bg-subtle); border:1px solid var(--border-color);">
            <div style="font-size:0.82rem; color:var(--text-muted); margin-bottom:0.2rem;">Bank Tujuan</div>
            <div style="font-weight:700; font-size:1rem; margin-bottom:0.65rem;"><?= esc($bankName) ?></div>

            <div style="font-size:0.82rem; color:var(--text-muted);">Nomor Rekening</div>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.65rem;">
                <strong style="font-size:1.05rem; letter-spacing:0.02em;"><?= esc($accountNo) ?></strong>
                <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" data-copy-code="<?= esc(preg_replace('/\D+/', '', $accountNo)) ?>">
                    <i class="mdi mdi-content-copy"></i> Salin
                </button>
            </div>
            <div style="font-size:0.82rem; color:var(--text-muted); margin-bottom:0.65rem;">a.n. <?= esc($accountHolder) ?></div>

            <?php if ($transferCode !== ''): ?>
                <div style="font-size:0.82rem; color:var(--text-muted);">Kode Transfer / Virtual Account</div>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.65rem;">
                    <strong style="font-size:1.12rem; color:var(--brand); letter-spacing:0.04em;"><?= esc($transferCode) ?></strong>
                    <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" data-copy-code="<?= esc($transferCode) ?>">
                        <i class="mdi mdi-content-copy"></i> Salin Kode
                    </button>
                </div>
            <?php endif; ?>

            <div style="font-size:0.82rem; color:var(--text-muted);">Total Transfer</div>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem;">
                <strong style="font-size:1.25rem; color:var(--brand);"><?= rupiah($order['total_amount']) ?></strong>
                <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" data-copy-code="<?= (int) $order['total_amount'] ?>">
                    <i class="mdi mdi-content-copy"></i> Salin Nominal
                </button>
            </div>
        </div>

        <div>
            <?php if ($hasProof): ?>
                <div style="margin-bottom:0.85rem;">
                    <div class="crm-label">Bukti Transfer Terunggah</div>
                    <?php if ($isImageProof): ?>
                        <div class="photo-reveal"
                             style="max-width:260px; aspect-ratio:4/3;"
                             tabindex="0"
                             role="button"
                             data-full-src="<?= base_url($order['payment_proof']) ?>"
                             data-caption="Bukti Transfer <?= esc($order['invoice_code']) ?>"
                             aria-label="Perbesar bukti transfer">
                            <img src="<?= base_url($order['payment_proof']) ?>" alt="Bukti transfer <?= esc($order['invoice_code']) ?>" class="photo-reveal__cover">
                            <img src="<?= base_url($order['payment_proof']) ?>" alt="" aria-hidden="true" class="photo-reveal__full">
                            <span class="photo-reveal__hint"><i class="mdi mdi-magnify-plus-outline"></i> Perbesar</span>
                        </div>
                    <?php else: ?>
                        <a href="<?= base_url($order['payment_proof']) ?>" target="_blank" rel="noopener noreferrer" class="btn-crm btn-crm-outline btn-crm-sm">
                            <i class="mdi mdi-file-document-outline"></i> Buka File Bukti Transfer
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($canUploadProof && ! $isPaid && ! $isCancelled): ?>
                <form action="<?= site_url('user/pesanan/bukti/' . $order['id']) ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="crm-label" for="upload_payment_proof">
                        <?= $hasProof ? 'Ganti Bukti Transfer' : 'Unggah Bukti Transfer' ?>
                    </label>
                    <input type="file" id="upload_payment_proof" name="payment_proof" class="crm-input" accept="image/*,.pdf" required style="margin-bottom:0.6rem;">
                    <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">
                        <i class="mdi mdi-upload"></i> <?= $hasProof ? 'Perbarui Bukti Transfer' : 'Kirim Bukti Transfer' ?>
                    </button>
                </form>
            <?php elseif (! $hasProof && ! $canUploadProof && ! $isPaid): ?>
                <div class="crm-alert info" style="margin:0;">
                    <i class="mdi mdi-clock-outline" aria-hidden="true"></i>
                    <span>Pelanggan belum mengunggah bukti transfer.</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
