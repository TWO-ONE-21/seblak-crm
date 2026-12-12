<section class="crm-card" style="margin-top:1.25rem;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title"><i class="mdi mdi-star-circle-outline" style="color:var(--warning);"></i> Rating &amp; Ulasan Kepuasan Pelanggan CRM</h2>
            <small style="color:var(--text-muted);">
                Rata-rata Toko: <strong><?= number_format((float) ($ratingSummary['avg_rating'] ?? 0), 1, ',', '.') ?> / 5,0</strong>
                (<?= (int) ($ratingSummary['total_reviews'] ?? 0) ?> ulasan)
            </small>
        </div>
        <a href="<?= site_url($baseRoute . '/ulasan') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Lihat &amp; Balas Semua Ulasan</a>
    </div>
    <?php if (empty($recentReviews)): ?>
        <p style="margin:0; color:var(--text-muted); font-size:0.86rem;">Belum ada ulasan dari pesanan selesai.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Ulasan Pelanggan Terbaru" class="table-wrapper">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Faktur</th>
                        <th>Pelanggan</th>
                        <th>Rating</th>
                        <th>Ulasan &amp; Balasan</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReviews as $rv): ?>
                        <tr>
                            <td><a href="<?= site_url($baseRoute . '/transaksi/' . $rv['order_id']) ?>"><strong><?= esc($rv['invoice_code'] ?? '-') ?></strong></a></td>
                            <td><?= esc($rv['customer_name'] ?? '-') ?></td>
                            <td><span class="crm-badge warning"><i class="mdi mdi-star"></i> <?= (int) $rv['rating'] ?> / 5</span></td>
                            <td>
                                <div><?= esc($rv['review_text'] ?: '-') ?></div>
                                <?php if (! empty($rv['admin_reply'])): ?>
                                    <small style="display:block; color:var(--brand); margin-top:0.2rem;">
                                        <i class="mdi mdi-reply"></i> Balasan <?= esc(ucfirst((string) ($rv['replied_role'] ?? 'Admin'))) ?>: <?= esc($rv['admin_reply']) ?>
                                    </small>
                                <?php else: ?>
                                    <small style="display:block; color:var(--text-muted); margin-top:0.2rem;">
                                        <a href="<?= site_url($baseRoute . '/ulasan?belum_dibalas=1') ?>">Belum dibalas &bull; Balas sekarang</a>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= esc(indo_date($rv['created_at'], true)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
