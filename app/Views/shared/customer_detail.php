<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
$catBadge     = customer_category_badge($customer['customer_category'] ?? 'Baru');
$pipeMeta     = pipeline_stage_meta($customer['pipeline_stage'] ?? 'prospek');
$interactions = $interactions ?? [];
$complaints   = $complaints ?? [];
$channels     = $channels ?? \App\Models\InteractionModel::CHANNELS;
$intTypes     = $intTypes ?? \App\Models\InteractionModel::TYPES;
?>
<div style="margin-bottom:1rem; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
    <a href="<?= site_url($baseRoute . '/pelanggan') ?>" class="btn-crm btn-crm-outline btn-crm-sm">
        <i class="mdi mdi-arrow-left"></i> Kembali ke Data Pelanggan
    </a>
    <div style="display:flex; flex-wrap:wrap; gap:0.45rem;">
        <span class="crm-badge <?= esc($catBadge['badge']) ?>">Kategori: <?= esc($catBadge['label']) ?></span>
        <span class="crm-badge <?= esc($pipeMeta['badge']) ?>">Pipeline: <?= esc($pipeMeta['label']) ?></span>
        <span class="crm-badge <?= esc($rfm['segment_badge']) ?>">RFM: <?= esc($rfm['segment_label']) ?></span>
    </div>
</div>

<!-- Profil Member + RFM & Pipeline -->
<div class="split-2" style="margin-bottom:1.25rem;">
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Profil 360° Pelanggan</h2>
            <?php if (! empty($customer['phone'])): ?>
                <a href="<?= esc(wa_link($customer['phone'], 'Halo ' . $customer['name'] . ', terima kasih sudah berlangganan di Seblak Nyemil Nyempil!')) ?>"
                   target="_blank" rel="noopener noreferrer" class="btn-crm btn-crm-success btn-crm-sm">
                    <i class="mdi mdi-whatsapp"></i> Chat WhatsApp
                </a>
            <?php endif; ?>
        </div>
        <div style="font-size:0.88rem; display:grid; gap:0.35rem;">
            <div><strong>Nama:</strong> <?= esc($customer['name']) ?> (@<?= esc($customer['username']) ?>)</div>
            <div><strong>Email:</strong> <?= esc($customer['email']) ?></div>
            <div><strong>WhatsApp:</strong> <?= esc($customer['phone'] ?: '-') ?></div>
            <div><strong>Tanggal Lahir:</strong> <?= ! empty($customer['birth_date']) ? esc(indo_date($customer['birth_date'])) : 'Belum diisi' ?></div>
            <div><strong>Alamat:</strong> <?= esc($customer['address'] ?: '-') ?></div>
            <div><strong>Bergabung:</strong> <?= esc(indo_date($customer['created_at'])) ?></div>
        </div>
    </section>

    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">RFM &amp; Tahap Sales Pipeline</h2>
            <span class="crm-badge <?= esc($rfm['segment_badge']) ?>">Skor <?= (int) $rfm['total_score'] ?> / 15</span>
        </div>
        <div style="font-size:0.88rem; display:grid; gap:0.35rem; margin-bottom:0.85rem;">
            <div><strong>Komponen RFM:</strong> R=<?= (int) $rfm['r_score'] ?> &bull; F=<?= (int) $rfm['f_score'] ?> &bull; M=<?= (int) $rfm['m_score'] ?></div>
            <div><strong>Frekuensi Selesai:</strong> <?= (int) $rfm['frequency'] ?> transaksi &bull; <strong>Total Belanja:</strong> <?= rupiah($rfm['monetary']) ?></div>
            <div style="color:var(--text-muted); font-size:0.82rem;"><strong>Rekomendasi:</strong> <?= esc($rfm['segment_action']) ?></div>
        </div>

        <form action="<?= site_url($baseRoute . '/pipeline/pindah/' . (int) $customer['id']) ?>" method="post"
              style="padding-top:0.8rem; border-top:1px solid var(--border-color); display:flex; flex-wrap:wrap; gap:0.5rem; align-items:end;">
            <?= csrf_field() ?>
            <div style="min-width:130px;">
                <label class="crm-label">Ubah Tahap Pipeline</label>
                <select name="pipeline_stage" class="crm-select">
                    <?php foreach (['prospek' => 'Prospek', 'negosiasi' => 'Negosiasi', 'deal' => 'Deal', 'loyal' => 'Loyal'] as $sk => $sl): ?>
                        <option value="<?= esc($sk) ?>" <?= ($customer['pipeline_stage'] ?? 'prospek') === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="flex:1; min-width:180px;">
                <label class="crm-label">Catatan Follow-Up</label>
                <input type="text" name="pipeline_notes" value="<?= esc($customer['pipeline_notes'] ?? '') ?>" placeholder="Catatan tahap penjualan..." class="crm-input">
            </div>
            <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">Update Pipeline</button>
        </form>
    </section>
</div>

<!-- Catat Interaksi Cepat & Jejak Komunikasi -->
<div class="split-2" style="margin-bottom:1.25rem;">
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Catat Interaksi / Janji Baru</h2>
        </div>
        <form action="<?= site_url($baseRoute . '/interaksi/simpan') ?>" method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= (int) $customer['id'] ?>">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.65rem;">
                <div>
                    <label class="crm-label">Saluran</label>
                    <select name="channel" class="crm-select">
                        <?php foreach ($channels as $ck => $cl): ?>
                            <option value="<?= esc($ck) ?>"><?= esc($cl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Jenis Interaksi</label>
                    <select name="interaction_type" class="crm-select">
                        <?php foreach ($intTypes as $tk => $tl): ?>
                            <option value="<?= esc($tk) ?>"><?= esc($tl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="crm-label">Topik / Ringkasan</label>
                <input type="text" name="subject" required placeholder="Misal: Konfirmasi pesanan antar jam 16.00 / keluhan level pedas" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Detail Catatan &amp; Janji</label>
                <textarea name="notes" rows="2" placeholder="Isi percakapan, janji follow-up, atau penawaran menu..." class="crm-textarea"></textarea>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.65rem; align-items:end;">
                <div>
                    <label class="crm-label">Jadwal Follow-Up (Opsional)</label>
                    <input type="datetime-local" name="follow_up_date" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Status</label>
                    <select name="status" class="crm-select">
                        <option value="done">Selesai</option>
                        <option value="open">Perlu Tindak Lanjut</option>
                        <option value="scheduled">Terjadwal</option>
                    </select>
                </div>
            </div>
            <div>
                <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-content-save-outline"></i> Simpan Catatan Interaksi</button>
            </div>
        </form>
    </section>

    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Jejak Interaksi &amp; Tiket Komplain</h2>
            <span class="crm-badge info"><?= count($interactions) ?> Log &bull; <?= count($complaints) ?> Tiket</span>
        </div>

        <?php if (! empty($complaints)): ?>
            <div style="margin-bottom:0.85rem; padding:0.75rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle);">
                <div style="font-size:0.78rem; font-weight:700; color:var(--text-muted); margin-bottom:0.45rem;">TIKET KOMPLAIN PELANGGAN</div>
                <?php foreach (array_slice($complaints, 0, 5) as $cp): ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; padding:0.25rem 0; font-size:0.82rem;">
                        <div>
                            <strong><?= esc($cp['ticket_code']) ?></strong> [<?= esc(strtoupper($cp['channel'])) ?>] — <?= esc($cp['subject']) ?>
                        </div>
                        <span class="crm-badge secondary"><?= esc(ucfirst($cp['status'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($interactions)): ?>
            <p style="font-size:0.84rem; color:var(--text-muted);">Belum ada riwayat interaksi tercatat untuk pelanggan ini.</p>
        <?php else: ?>
            <div style="display:grid; gap:0.6rem; max-height:320px; overflow-y:auto;">
                <?php foreach ($interactions as $it):
                    $stMeta = \App\Models\InteractionModel::STATUS_META[$it['status']] ?? ['label' => $it['status'], 'badge' => 'secondary'];
                ?>
                    <div style="padding:0.7rem 0.85rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle); font-size:0.82rem;">
                        <div style="display:flex; justify-content:space-between; gap:0.5rem; margin-bottom:0.25rem;">
                            <strong><?= esc($it['subject']) ?></strong>
                            <span class="crm-badge <?= esc($stMeta['badge']) ?>"><?= esc($stMeta['label']) ?></span>
                        </div>
                        <div style="color:var(--text-muted); font-size:0.76rem; margin-bottom:0.3rem;">
                            <?= esc(strtoupper($it['channel'])) ?> &bull; <?= esc($intTypes[$it['interaction_type']] ?? $it['interaction_type']) ?> &bull; <?= esc(indo_date($it['created_at'], true)) ?>
                        </div>
                        <?php if (! empty($it['notes'])): ?>
                            <div><?= esc($it['notes']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- Riwayat Pesanan & Bukti Pembayaran -->
<section class="crm-card">
    <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Riwayat Pesanan &amp; Bukti Pembayaran Member</h2>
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
                    <?php if ($baseRoute !== 'cs'): ?>
                        <th>Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="<?= $baseRoute !== 'cs' ? 7 : 6 ?>">Belum ada pesanan tercatat.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord):
                        $st       = order_status_badge($ord['status']);
                        $pst      = order_payment_badge($ord);
                        $tb       = ($ord['payment_method'] ?? '') === 'transfer' ? transfer_bank_info($ord['transfer_bank'] ?? null) : null;
                        $proof    = (string) ($ord['payment_proof'] ?? '');
                        $proofUrl = $proof !== '' ? base_url($proof) : '';
                        $proofExt = $proof !== '' ? strtolower(pathinfo($proof, PATHINFO_EXTENSION)) : '';
                        $isImg    = in_array($proofExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                    ?>
                        <tr>
                            <td>
                                <?php if ($baseRoute !== 'cs'): ?>
                                    <a href="<?= site_url($baseRoute . '/transaksi/' . $ord['id']) ?>"><strong><?= esc($ord['invoice_code']) ?></strong></a>
                                <?php else: ?>
                                    <strong><?= esc($ord['invoice_code']) ?></strong>
                                <?php endif; ?>
                            </td>
                            <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
                            <td><?= count($ord['items']) ?> item</td>
                            <td>
                                <?= esc(payment_method_label($ord['payment_method'])) ?>
                                <span class="crm-badge <?= esc($pst['badge']) ?>" style="margin-left:0.25rem;"><?= esc($pst['label']) ?></span>
                                <?php if ($tb !== null): ?>
                                    <small style="display:block; color:var(--text-muted); margin-top:0.15rem;">
                                        <?= esc($tb['name']) ?> (<?= esc($tb['account']) ?>)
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
                            <?php if ($baseRoute !== 'cs'): ?>
                                <td><a href="<?= site_url($baseRoute . '/transaksi/' . $ord['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Kelola</a></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
