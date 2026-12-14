<?php
$newMonth    = $indicators['new_customers_month'] ?? [];
$mostActive  = $indicators['most_active_customers'] ?? [];
$topProducts = $indicators['top_products'] ?? [];
$inactive    = $indicators['inactive_customers'] ?? [];
$idleDays    = (int) ($indicators['inactive_days'] ?? 30);
?>
<section class="crm-card" style="margin-top:1.25rem; margin-bottom:1.25rem;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Laporan &amp; 4 Indikator Analisis Pelanggan</h2>
            <p style="margin:0.2rem 0 0; font-size:0.82rem; color:var(--text-muted);">
                Ringkasan akuisisi member baru, pelanggan paling loyal, menu seblak terlaris, serta daftar pelanggan yang perlu promo penarikan kembali.
            </p>
        </div>
        <a href="<?= site_url($baseRoute . '/pelanggan') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Kelola Pelanggan</a>
    </div>

    <div class="split-2" style="gap:1rem;">
        <!-- 1. Pelanggan Baru Bulan Ini -->
        <div style="padding:0.9rem; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-subtle);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.55rem;">
                <strong style="font-size:0.9rem;"><i class="mdi mdi-account-plus-outline" style="color:var(--info);"></i> 1. Pelanggan Baru Bulan Ini</strong>
                <span class="crm-badge info"><?= count($newMonth) ?> Member</span>
            </div>
            <?php if (empty($newMonth)): ?>
                <div style="font-size:0.8rem; color:var(--text-muted);">Belum ada pendaftaran member baru pada bulan ini.</div>
            <?php else: ?>
                <div style="display:grid; gap:0.35rem; font-size:0.82rem;">
                    <?php foreach (array_slice($newMonth, 0, 5) as $nm): ?>
                        <div style="display:flex; justify-content:space-between;">
                            <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $nm['id']) ?>"><?= esc($nm['name']) ?></a>
                            <span style="color:var(--text-muted);"><?= esc(indo_date($nm['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. Pelanggan Paling Aktif -->
        <div style="padding:0.9rem; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-subtle);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.55rem;">
                <strong style="font-size:0.9rem;"><i class="mdi mdi-fire" style="color:var(--success);"></i> 2. Pelanggan Paling Aktif</strong>
                <span class="crm-badge success">Top <?= count($mostActive) ?></span>
            </div>
            <?php if (empty($mostActive)): ?>
                <div style="font-size:0.8rem; color:var(--text-muted);">Belum ada transaksi selesai tercatat.</div>
            <?php else: ?>
                <div style="display:grid; gap:0.35rem; font-size:0.82rem;">
                    <?php foreach ($mostActive as $ma): ?>
                        <div style="display:flex; justify-content:space-between;">
                            <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $ma['id']) ?>"><?= esc($ma['name']) ?></a>
                            <strong><?= (int) $ma['frequency'] ?>x &bull; <?= rupiah($ma['monetary']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 3. Produk / Menu Paling Laku -->
        <div style="padding:0.9rem; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-subtle);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.55rem;">
                <strong style="font-size:0.9rem;"><i class="mdi mdi-noodles" style="color:var(--brand);"></i> 3. Menu &amp; Topping Paling Laku</strong>
                <span class="crm-badge primary">Terlaris</span>
            </div>
            <?php if (empty($topProducts)): ?>
                <div style="font-size:0.8rem; color:var(--text-muted);">Belum ada data penjualan menu.</div>
            <?php else: ?>
                <div style="display:grid; gap:0.35rem; font-size:0.82rem;">
                    <?php foreach ($topProducts as $tp): ?>
                        <div style="display:flex; justify-content:space-between;">
                            <span><?= esc($tp['name']) ?></span>
                            <strong><?= (int) $tp['total_qty'] ?> porsi (<?= (int) $tp['order_count'] ?> nota)</strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 4. Pelanggan Lama Tidak Belanja >= 30 Hari -->
        <div style="padding:0.9rem; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-subtle);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.55rem;">
                <strong style="font-size:0.9rem;"><i class="mdi mdi-account-alert-outline" style="color:var(--warning);"></i> 4. Pelanggan Pasif (&ge; <?= $idleDays ?> Hari)</strong>
                <span class="crm-badge warning"><?= count($inactive) ?> Orang</span>
            </div>
            <?php if (empty($inactive)): ?>
                <div style="font-size:0.8rem; color:var(--text-muted);">Tidak ada pelanggan yang pasif &ge; <?= $idleDays ?> hari.</div>
            <?php else: ?>
                <div style="display:grid; gap:0.35rem; font-size:0.82rem;">
                    <?php foreach (array_slice($inactive, 0, 5) as $ia): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $ia['id']) ?>"><?= esc($ia['name']) ?></a>
                            <span style="color:var(--warning); font-weight:600;">
                                <?= $ia['recency_days'] !== null ? ((int) $ia['recency_days'] . ' hari lalu') : 'Belum belanja' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
