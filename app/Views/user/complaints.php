<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="kpi-grid" style="margin-bottom:1.2rem;">
    <div class="kpi-card">
        <div class="kpi-icon info"><i class="mdi mdi-ticket-outline"></i></div>
        <div>
            <div class="kpi-label">Total Tiket Saya</div>
            <div class="kpi-value"><?= (int) ($counts['all'] ?? 0) ?> Tiket</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon warning"><i class="mdi mdi-alert-circle-outline"></i></div>
        <div>
            <div class="kpi-label">Terbuka</div>
            <div class="kpi-value"><?= (int) ($counts['terbuka'] ?? 0) ?> Tiket</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon info"><i class="mdi mdi-progress-clock"></i></div>
        <div>
            <div class="kpi-label">Sedang Diproses</div>
            <div class="kpi-value"><?= (int) ($counts['diproses'] ?? 0) ?> Tiket</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon success"><i class="mdi mdi-check-circle-outline"></i></div>
        <div>
            <div class="kpi-label">Selesai</div>
            <div class="kpi-value"><?= (int) ($counts['selesai'] ?? 0) ?> Tiket</div>
        </div>
    </div>
</div>

<div class="split-2" style="align-items:start;">
    <!-- Form Buat Tiket Komplain Mandiri -->
    <section class="crm-card">
        <div class="crm-card-header">
            <div>
                <h2 class="crm-card-title">Ajukan Komplain / Bantuan Pesanan</h2>
                <p style="margin:0.2rem 0 0; font-size:0.82rem; color:var(--text-muted);">
                    Laporkan kendala pesanan langsung dari portal tanpa harus menghubungi admin secara manual.
                </p>
            </div>
        </div>
        <form action="<?= site_url('user/komplain/kirim') ?>" method="post" enctype="multipart/form-data" class="form-grid">
            <?= csrf_field() ?>
            <div>
                <label class="crm-label">Terkait Pesanan / Faktur (Opsional)</label>
                <select name="order_id" class="crm-select">
                    <option value="">-- Umum / Tidak Terkait Faktur Tertentu --</option>
                    <?php foreach ($orders as $ord): ?>
                        <option value="<?= (int) $ord['id'] ?>"><?= esc($ord['invoice_code']) ?> (<?= rupiah($ord['total_amount']) ?> - <?= esc(indo_date($ord['created_at'])) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Kategori Kendala</label>
                    <select name="category" class="crm-select">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat) ?>"><?= esc($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Prioritas</label>
                    <select name="priority" class="crm-select">
                        <?php foreach ($priorities as $pk => $pm): ?>
                            <option value="<?= esc($pk) ?>" <?= $pk === 'normal' ? 'selected' : '' ?>><?= esc($pm['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="crm-label">Judul Masalah</label>
                <input type="text" name="subject" required placeholder="Misal: Level pedas terlalu tinggi / topping ceker kurang" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Deskripsi Keluhan Detail</label>
                <textarea name="description" rows="4" required placeholder="Jelaskan kendala yang Anda alami agar tim CS kami cepat menanganinya..." class="crm-textarea"></textarea>
            </div>
            <div>
                <label class="crm-label">Foto Bukti (Opsional: JPG/PNG/WEBP)</label>
                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp" class="crm-input">
            </div>
            <div>
                <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-send-outline"></i> Kirim Tiket Komplain</button>
            </div>
        </form>
    </section>

    <!-- Daftar Tiket Komplain Saya -->
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Riwayat Tiket Komplain Anda</h2>
            <span class="crm-badge info"><?= count($complaints) ?> Tiket</span>
        </div>
        <?php if (empty($complaints)): ?>
            <div style="padding:2rem 1rem; text-align:center; color:var(--text-muted); font-size:0.86rem;">
                Anda belum pernah membuat tiket komplain. Gunakan formulir di samping bila membutuhkan bantuan pesanan.
            </div>
        <?php else: ?>
            <div style="display:grid; gap:0.75rem;">
                <?php foreach ($complaints as $cp):
                    $stMeta = $statusMeta[$cp['status']] ?? ['label' => $cp['status'], 'badge' => 'secondary'];
                ?>
                    <a href="<?= site_url('user/komplain/' . (int) $cp['id']) ?>"
                       style="display:block; padding:0.85rem 1rem; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-subtle); text-decoration:none; color:var(--text-main);">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.3rem;">
                            <strong><?= esc($cp['ticket_code']) ?> &bull; <?= esc($cp['category']) ?></strong>
                            <span class="crm-badge <?= esc($stMeta['badge']) ?>"><?= esc($stMeta['label']) ?></span>
                        </div>
                        <div style="font-weight:700; font-size:0.92rem; margin-bottom:0.2rem;"><?= esc($cp['subject']) ?></div>
                        <div style="font-size:0.78rem; color:var(--text-muted);">
                            <?php if (! empty($cp['invoice_code'])): ?>
                                Faktur <?= esc($cp['invoice_code']) ?> &bull;
                            <?php endif; ?>
                            Dibuat <?= esc(indo_date($cp['created_at'], true)) ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
