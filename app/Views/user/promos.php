<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card" style="margin-bottom:1.25rem;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Status Loyalitas RFM &amp; Kategori Member Anda</h2>
            <small style="color:var(--text-muted);">Semakin rutin berbelanja, semakin tinggi skor RFM serta akses ke keuntungan Member Loyal dan VIP.</small>
        </div>
        <?php $catBadge = customer_category_badge($rfm['customer_category'] ?? 'Baru'); ?>
        <div style="display:flex; gap:0.45rem; flex-wrap:wrap;">
            <span class="crm-badge <?= esc($catBadge['badge']) ?>" style="font-size:0.86rem; padding:0.4rem 0.85rem;">
                Kategori: <?= esc($catBadge['label']) ?>
            </span>
            <span class="crm-badge <?= esc($rfm['segment_badge']) ?>" style="font-size:0.86rem; padding:0.4rem 0.85rem;">
                <i class="mdi mdi-crown-outline"></i> <?= esc($rfm['segment_label']) ?>
            </span>
        </div>
    </div>
    <div class="kpi-grid" style="margin-bottom:0;">
        <div class="kpi-card"><div><div class="kpi-label">Skor Total RFM</div><div class="kpi-value"><?= (int) $rfm['total_score'] ?> / 15</div></div><span class="kpi-icon"><i class="mdi mdi-star-outline"></i></span></div>
        <div class="kpi-card"><div><div class="kpi-label">Recency (R)</div><div class="kpi-value">Skor <?= (int) $rfm['r_score'] ?></div><div class="kpi-sub"><?= $rfm['recency_days'] !== null ? $rfm['recency_days'] . ' hari lalu' : '-' ?></div></div><span class="kpi-icon info"><i class="mdi mdi-clock-outline"></i></span></div>
        <div class="kpi-card"><div><div class="kpi-label">Frequency (F)</div><div class="kpi-value"><?= (int) $rfm['frequency'] ?>x Belanja</div><div class="kpi-sub">Skor <?= (int) $rfm['f_score'] ?></div></div><span class="kpi-icon success"><i class="mdi mdi-repeat"></i></span></div>
        <div class="kpi-card"><div><div class="kpi-label">Monetary (M)</div><div class="kpi-value"><?= rupiah($rfm['monetary']) ?></div><div class="kpi-sub">Skor <?= (int) $rfm['m_score'] ?></div></div><span class="kpi-icon warning"><i class="mdi mdi-wallet-outline"></i></span></div>
    </div>
</section>

<section class="crm-card">
    <h2 class="crm-card-title" style="margin-bottom:0.9rem;">Voucher Promo yang Bisa Anda Klaim</h2>
    <div class="product-grid">
        <?php foreach ($eligiblePromos as $pr): ?>
            <article class="crm-card" style="border-style:dashed;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                    <span class="crm-badge primary"><?= esc($pr['code']) ?></span>
                    <span class="crm-badge info"><?= esc($segmentLabels[$pr['target_segment']] ?? $pr['target_segment']) ?></span>
                </div>
                <h3 style="margin:0.25rem 0; font-size:1rem;"><?= esc($pr['title']) ?></h3>
                <p style="font-size:0.82rem; color:var(--text-muted); margin:0 0 0.75rem;"><?= esc($pr['description']) ?></p>
                <div style="font-size:0.82rem; margin-bottom:0.8rem;">
                    <strong>Diskon:</strong> <?= $pr['discount_type'] === 'percent' ? (int) $pr['discount_value'] . '%' : rupiah($pr['discount_value']) ?> &bull;
                    <strong>Min:</strong> <?= rupiah($pr['min_purchase']) ?>
                </div>
                <button type="button" class="btn-crm btn-crm-primary btn-crm-sm" data-copy-code="<?= esc($pr['code']) ?>">
                    <i class="mdi mdi-content-copy"></i> Salin Kode <?= esc($pr['code']) ?>
                </button>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?= $this->endSection() ?>
