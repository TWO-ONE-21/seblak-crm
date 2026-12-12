<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
$avg         = (float) ($ratingSummary['avg_rating'] ?? 0);
$totalRev    = (int) ($ratingSummary['total_reviews'] ?? 0);
$breakdown   = $ratingSummary['breakdown'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$starFilter  = $starFilter ?? null;
$onlyUnreplied = (bool) ($onlyUnreplied ?? false);
$canReply    = (bool) ($canReply ?? false);
$filterUrl   = site_url($listRoute);
?>

<div class="split-2" style="margin-bottom:1.25rem;">
    <section class="crm-card" style="display:flex; align-items:center; gap:1.25rem; flex-wrap:wrap;">
        <div style="text-align:center; min-width:120px;">
            <div style="font-size:2.4rem; font-weight:800; line-height:1; color:var(--brand);"><?= number_format($avg, 1, ',', '.') ?></div>
            <div style="color:#f59e0b; font-size:1.1rem; margin:0.35rem 0;">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="mdi <?= $s <= round($avg) ? 'mdi-star' : 'mdi-star-outline' ?>" aria-hidden="true"></i>
                <?php endfor; ?>
            </div>
            <small style="color:var(--text-muted);"><?= $totalRev ?> ulasan pelanggan</small>
        </div>
        <div style="flex:1; min-width:200px; display:flex; flex-direction:column; gap:0.3rem;">
            <?php for ($s = 5; $s >= 1; $s--):
                $cnt = (int) ($breakdown[$s] ?? 0);
                $pct = $totalRev > 0 ? round(($cnt / $totalRev) * 100) : 0;
            ?>
                <div style="display:flex; align-items:center; gap:0.5rem; font-size:0.8rem;">
                    <span style="width:36px; white-space:nowrap; color:#d97706; font-weight:700;"><?= $s ?> <i class="mdi mdi-star"></i></span>
                    <div style="flex:1; height:8px; background:var(--bg-subtle); border-radius:999px; overflow:hidden; border:1px solid var(--border-color);">
                        <div style="width:<?= $pct ?>%; height:100%; background:#f59e0b;"></div>
                    </div>
                    <span style="width:28px; text-align:right; color:var(--text-muted);"><?= $cnt ?></span>
                </div>
            <?php endfor; ?>
        </div>
    </section>

    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.65rem;">Filter Ulasan Pelanggan</h2>
        <div class="chip-row" style="margin-bottom:0.75rem;">
            <a href="<?= $filterUrl ?>" class="chip <?= ($starFilter === null && ! $onlyUnreplied) ? 'active' : '' ?>">Semua (<?= $totalRev ?>)</a>
            <?php for ($s = 5; $s >= 1; $s--): ?>
                <a href="<?= $filterUrl . '?bintang=' . $s ?>" class="chip <?= $starFilter === $s ? 'active' : '' ?>">
                    <?= $s ?> Bintang (<?= (int) ($breakdown[$s] ?? 0) ?>)
                </a>
            <?php endfor; ?>
            <?php if ($canReply): ?>
                <a href="<?= $filterUrl . '?belum_dibalas=1' ?>" class="chip <?= $onlyUnreplied ? 'active' : '' ?>">Belum Dibalas</a>
            <?php endif; ?>
        </div>
        <p style="margin:0; font-size:0.84rem; color:var(--text-muted);">
            <?php if ($canReply): ?>
                Semua admin dan owner dapat membaca masukan pelanggan dan membalas langsung setiap ulasan di bawah ini.
            <?php else: ?>
                Ulasan asli dari pelanggan setelah pesanan diterima, lengkap dengan tanggapan resmi dari Seblak Nyemil Nyempil.
            <?php endif; ?>
        </p>
    </section>
</div>

<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title"><i class="mdi mdi-comment-quote-outline"></i> Daftar Rating &amp; Ulasan</h2>
        <span class="crm-badge primary"><?= count($reviews) ?> Ulasan Ditampilkan</span>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="crm-alert info" style="margin-bottom:0;">
            <i class="mdi mdi-information-outline"></i>
            <span>Belum ada ulasan yang cocok dengan filter ini.</span>
        </div>
    <?php else: ?>
        <div style="display:grid; gap:1rem;">
            <?php foreach ($reviews as $rv): ?>
                <article style="padding:1rem; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-subtle);">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.45rem;">
                        <div>
                            <?php if ($canReply && ! empty($rv['user_id'])): ?>
                                <a href="<?= site_url($baseRoute . '/pelanggan/' . $rv['user_id']) ?>"><strong><?= esc($rv['customer_name'] ?? 'Pelanggan') ?></strong></a>
                            <?php else: ?>
                                <strong><?= esc($rv['customer_name'] ?? 'Pelanggan') ?></strong>
                            <?php endif; ?>
                            <?php if ($canReply && ! empty($rv['order_id'])): ?>
                                &bull; <a href="<?= site_url($baseRoute . '/transaksi/' . $rv['order_id']) ?>"><code><?= esc($rv['invoice_code'] ?? '-') ?></code></a>
                            <?php else: ?>
                                &bull; <code style="font-size:0.78rem;"><?= esc($rv['invoice_code'] ?? '-') ?></code>
                            <?php endif; ?>
                            <?php if (! empty($rv['items_summary'])): ?>
                                <small style="display:block; color:var(--text-muted); margin-top:0.15rem;">Menu: <?= esc($rv['items_summary']) ?></small>
                            <?php endif; ?>
                        </div>
                        <div style="text-align:right;">
                            <div style="color:#f59e0b; font-size:1rem;">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="mdi <?= $s <= (int) $rv['rating'] ? 'mdi-star' : 'mdi-star-outline' ?>" aria-hidden="true"></i>
                                <?php endfor; ?>
                                <span class="crm-badge warning" style="margin-left:0.25rem;"><?= (int) $rv['rating'] ?>/5</span>
                            </div>
                            <small style="color:var(--text-muted);"><?= ! empty($rv['created_at']) ? esc(indo_date($rv['created_at'], true)) : '-' ?></small>
                        </div>
                    </div>

                    <p style="margin:0.35rem 0 0; font-size:0.92rem;"><?= esc($rv['review_text'] ?: 'Pelanggan memberikan rating tanpa komentar teks.') ?></p>

                    <?php if (! empty($rv['admin_reply'])): ?>
                        <div style="margin-top:0.75rem; padding:0.75rem 0.9rem; border-radius:10px; background:var(--bg-surface); border-left:3px solid var(--brand);">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.25rem; flex-wrap:wrap;">
                                <strong style="font-size:0.83rem; color:var(--brand);">
                                    <i class="mdi mdi-reply"></i> Balasan <?= esc(ucfirst((string) ($rv['replied_role'] ?? 'Admin'))) ?>
                                    <?= ! empty($rv['replier_name']) ? '(' . esc($rv['replier_name']) . ')' : '' ?>
                                </strong>
                                <?php if (! empty($rv['replied_at'])): ?>
                                    <small style="color:var(--text-muted);"><?= esc(indo_date($rv['replied_at'], true)) ?></small>
                                <?php endif; ?>
                            </div>
                            <p style="margin:0; font-size:0.87rem;"><?= esc($rv['admin_reply']) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($canReply): ?>
                        <form action="<?= site_url($baseRoute . '/ulasan/balas/' . $rv['id']) ?>" method="post" style="margin-top:0.75rem; display:flex; gap:0.5rem; align-items:flex-start; flex-wrap:wrap;">
                            <?= csrf_field() ?>
                            <input type="text"
                                   name="admin_reply"
                                   class="crm-input"
                                   style="flex:1; min-width:220px;"
                                   value="<?= esc($rv['admin_reply'] ?? '') ?>"
                                   placeholder="<?= ! empty($rv['admin_reply']) ? 'Perbarui balasan ulasan...' : 'Tulis balasan untuk ulasan pelanggan ini...' ?>"
                                   required>
                            <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">
                                <i class="mdi mdi-send-outline"></i> <?= ! empty($rv['admin_reply']) ? 'Update Balasan' : 'Kirim Balasan' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
