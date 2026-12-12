<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Pesanan Saya &amp; Pelacakan Pengiriman</h2>
        <a href="<?= site_url('user/katalog') ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-plus"></i> Pesan Lagi</a>
    </div>

    <?php if (empty($orders)): ?>
        <p style="color:var(--text-muted);">Anda belum memiliki riwayat pesanan.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Pesanan Saya" class="table-wrapper">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Faktur</th>
                        <th>Tanggal</th>
                        <th>Item</th>
                        <th>Layanan &amp; Pengiriman</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): $st = order_status_badge($ord['status']); ?>
                        <tr>
                            <td><strong><?= esc($ord['invoice_code']) ?></strong></td>
                            <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
                            <td><?= count($ord['items']) ?> item</td>
                            <td>
                                <?= $ord['fulfillment_type'] === 'delivery' ? 'Antar Lokal' : 'Ambil Sendiri' ?>
                                <small style="display:block; color:var(--text-muted);"><?= esc($ord['tracking_note'] ?: '-') ?></small>
                            </td>
                            <td><strong><?= rupiah($ord['total_amount']) ?></strong></td>
                            <td>
                                <span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span>
                                <?php if (in_array($ord['payment_method'], ['qris', 'transfer'], true) && $ord['status'] !== 'cancelled'): $pst = order_payment_badge($ord); ?>
                                    <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-top:0.25rem;"><?= esc($pst['label']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <?php if ($ord['payment_method'] === 'qris' && ($ord['payment_status'] ?? 'unpaid') === 'unpaid' && $ord['status'] !== 'cancelled'): ?>
                                    <a href="<?= site_url('user/pesanan/' . $ord['id']) ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-qrcode-scan"></i> Bayar QRIS</a>
                                <?php elseif ($ord['payment_method'] === 'transfer' && ($ord['payment_status'] ?? 'unpaid') === 'unpaid' && empty($ord['payment_proof']) && $ord['status'] !== 'cancelled'): ?>
                                    <a href="<?= site_url('user/pesanan/' . $ord['id']) ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-bank-transfer"></i> Bayar / Upload Bukti</a>
                                <?php else: ?>
                                    <a href="<?= site_url('user/pesanan/' . $ord['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Lacak</a>
                                <?php endif; ?>
                                <?php if (in_array($ord['status'], ['delivering', 'ready_for_pickup'], true)): ?>
                                    <form action="<?= site_url('user/pesanan/terima/' . $ord['id']) ?>" method="post" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-crm btn-crm-success btn-crm-sm">Pesanan Diterima</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($ord['status'] === 'completed'): $ordRating = $ratingsMap[(int) $ord['id']] ?? null; ?>
                                    <?php if ($ordRating): ?>
                                        <span class="crm-badge warning" title="Rating Anda"><i class="mdi mdi-star"></i> <?= (int) $ordRating['rating'] ?>/5</span>
                                    <?php else: ?>
                                        <a href="<?= site_url('user/pesanan/' . $ord['id']) ?>#rating-section" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-star-outline"></i> Beri Rating</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
