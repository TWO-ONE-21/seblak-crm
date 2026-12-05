<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div style="margin-bottom: 1rem;">
    <a href="<?= site_url('owner/pelanggan') ?>" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-arrow-left"></i> Kembali ke Data Pelanggan</a>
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
    <h2 class="crm-card-title" style="margin-bottom: 0.85rem;">Riwayat Pesanan Member</h2>
    <div tabindex="0" role="region" aria-label="Riwayat Pesanan Member" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Faktur</th>
                    <th>Tanggal</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="5">Belum ada pesanan tercatat.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): $st = order_status_badge($ord['status']); ?>
                        <tr>
                            <td><a href="<?= site_url('owner/transaksi/' . $ord['id']) ?>"><strong><?= esc($ord['invoice_code']) ?></strong></a></td>
                            <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
                            <td><?= count($ord['items']) ?> item</td>
                            <td><strong><?= rupiah($ord['total_amount']) ?></strong></td>
                            <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
