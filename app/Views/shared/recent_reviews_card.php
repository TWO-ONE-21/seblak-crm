<section class="crm-card" style="margin-top:1.25rem;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title"><i class="mdi mdi-star-circle-outline" style="color:var(--warning);"></i> Rating &amp; Ulasan Kepuasan Pelanggan CRM</h2>
            <small style="color:var(--text-muted);">
                Rata-rata Toko: <strong><?= number_format((float) ($ratingSummary['avg_rating'] ?? 0), 1, ',', '.') ?> / 5,0</strong>
                (<?= (int) ($ratingSummary['total_reviews'] ?? 0) ?> ulasan)
            </small>
        </div>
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
                        <th>Ulasan</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReviews as $rv): ?>
                        <tr>
                            <td><a href="<?= site_url($baseRoute . '/transaksi/' . $rv['order_id']) ?>"><strong><?= esc($rv['invoice_code'] ?? '-') ?></strong></a></td>
                            <td><?= esc($rv['customer_name'] ?? '-') ?></td>
                            <td><span class="crm-badge warning"><i class="mdi mdi-star"></i> <?= (int) $rv['rating'] ?> / 5</span></td>
                            <td><?= esc($rv['review_text'] ?: '-') ?></td>
                            <td><?= esc(indo_date($rv['created_at'], true)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
