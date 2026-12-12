<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div style="margin-bottom: 1rem;">
    <a href="<?= site_url($baseRoute . '/pelanggan') ?>" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-arrow-left"></i> Kembali ke Data Pelanggan</a>
</div>

<div class="split-2" style="margin-bottom: 1.25rem;">
    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom: 0.75rem;">Profil Member</h2>
        <p style="margin:0.25rem 0;"><strong>Nama:</strong> <?= esc($customer['name']) ?> (@<?= esc($customer['username']) ?>)</p>
        <p style="margin:0.25rem 0;"><strong>Email:</strong> <?= esc($customer['email']) ?></p>
        <p style="margin:0.25rem 0;"><strong>WhatsApp:</strong> <?= esc($customer['phone'] ?: '-') ?></p>
        <p style="margin:0.25rem 0;"><strong>Alamat:</strong> <?= esc($customer['address'] ?: '-') ?></p>
        <p style="margin:0.25rem 0;"><strong>Bergabung:</strong> <?= esc(indo_date($customer['created_at'])) ?></p>
    </section>

    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Analisis Loyalitas RFM</h2>
            <span class="crm-badge <?= esc($rfm['segment_badge']) ?>"><?= esc($rfm['segment_label']) ?></span>
        </div>
        <p style="margin:0.25rem 0;"><strong>Skor Total:</strong> <?= (int) $rfm['total_score'] ?> / 15 (R=<?= (int) $rfm['r_score'] ?>, F=<?= (int) $rfm['f_score'] ?>, M=<?= (int) $rfm['m_score'] ?>)</p>
        <p style="margin:0.25rem 0;"><strong>Frekuensi Selesai:</strong> <?= (int) $rfm['frequency'] ?> transaksi</p>
        <p style="margin:0.25rem 0;"><strong>Total Belanja:</strong> <?= rupiah($rfm['monetary']) ?></p>
        <p style="margin:0.5rem 0 0; color:var(--text-muted); font-size:0.86rem;"><strong>Rekomendasi Aksi:</strong> <?= esc($rfm['segment_action']) ?></p>
    </section>
</div>

<section class="crm-card">
    <h2 class="crm-card-title" style="margin-bottom: 0.85rem;">Riwayat Pesanan &amp; Bukti Pembayaran Member</h2>
    <div tabindex="0" role="region" aria-label="Riwayat Pesanan Member" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Faktur</th>
                    <th>Tanggal</th>
                    <th>Item</th>
                    <th>Pembayaran &amp; Bukti Transfer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7">Belum ada pesanan tercatat.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord):
                        $st  = order_status_badge($ord['status']);
                        $pst = order_payment_badge($ord);
                        $tb  = ($ord['payment_method'] ?? '') === 'transfer' ? transfer_bank_info($ord['transfer_bank'] ?? null) : null;
                        $proof = (string) ($ord['payment_proof'] ?? '');
                        $proofUrl = $proof !== '' ? base_url($proof) : '';
                        $proofExt = $proof !== '' ? strtolower(pathinfo($proof, PATHINFO_EXTENSION)) : '';
                        $isImg = in_array($proofExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                    ?>
                        <tr>
                            <td><a href="<?= site_url($baseRoute . '/transaksi/' . $ord['id']) ?>"><strong><?= esc($ord['invoice_code']) ?></strong></a></td>
                            <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
                            <td><?= count($ord['items']) ?> item</td>
                            <td>
                                <?= esc(payment_method_label($ord['payment_method'])) ?>
                                <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.25rem;"><?= esc($pst['label']) ?></span>
                                <?php if ($tb !== null || ! empty($ord['transfer_code'])): ?>
                                    <small style="display:block; color:var(--text-muted); margin-top:0.15rem;">
                                        <?= esc($tb['name'] ?? 'Transfer') ?>
                                        <?= ! empty($ord['transfer_code']) ? '&bull; <code>' . esc($ord['transfer_code']) . '</code>' : '' ?>
                                    </small>
                                <?php endif; ?>
                                <?php if ($proofUrl !== ''): ?>
                                    <div style="margin-top:0.35rem; display:flex; align-items:center; gap:0.45rem; flex-wrap:wrap;">
                                        <?php if ($isImg): ?>
                                            <button type="button"
                                                    class="photo-reveal btn-crm btn-crm-outline btn-crm-sm"
                                                    style="padding:0.2rem 0.45rem; display:inline-flex; align-items:center; gap:0.3rem;"
                                                    data-full-src="<?= esc($proofUrl) ?>"
                                                    data-caption="Bukti Transfer <?= esc($ord['invoice_code']) ?> (<?= esc($customer['name']) ?>)">
                                                <img src="<?= esc($proofUrl) ?>" alt="SS Bukti" style="width:24px; height:24px; object-fit:cover; border-radius:4px;">
                                                <span>Lihat SS Bukti</span>
                                            </button>
                                        <?php else: ?>
                                            <a href="<?= esc($proofUrl) ?>" target="_blank" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-file-document-outline"></i> Buka Bukti PDF</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= rupiah($ord['total_amount']) ?></strong></td>
                            <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
                            <td><a href="<?= site_url($baseRoute . '/transaksi/' . $ord['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Kelola</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
