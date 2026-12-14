<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="split-2" style="margin-bottom:1.25rem; align-items:start;">
    <!-- Form Catat Interaksi -->
    <section class="crm-card">
        <div class="crm-card-header">
            <div>
                <h2 class="crm-card-title">Catat Interaksi &amp; Komunikasi Baru</h2>
                <p style="margin:0.2rem 0 0; font-size:0.82rem; color:var(--text-muted);">Simpan jejak obrolan, keluhan, janji pesan antar, atau penawaran promo.</p>
            </div>
        </div>
        <form action="<?= site_url($baseRoute . '/interaksi/simpan') ?>" method="post" class="form-grid">
            <?= csrf_field() ?>
            <div>
                <label class="crm-label">Pilih Pelanggan</label>
                <select name="user_id" required class="crm-select">
                    <option value="">-- Pilih Member Pelanggan --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (@<?= esc($c['username']) ?>) - <?= esc($c['phone'] ?: $c['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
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
                        <?php foreach ($types as $tk => $tl): ?>
                            <option value="<?= esc($tk) ?>"><?= esc($tl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="crm-label">Topik / Judul Komunikasi</label>
                <input type="text" name="subject" required placeholder="Misal: Follow-up promo paket bundling / konfirmasi level pedas" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Catatan Detail &amp; Kesepakatan</label>
                <textarea name="notes" rows="2" placeholder="Isi ringkasan percakapan atau janji tindak lanjut..." class="crm-textarea"></textarea>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; align-items:end;">
                <div>
                    <label class="crm-label">Jadwal Follow-Up (Opsional)</label>
                    <input type="datetime-local" name="follow_up_date" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Status</label>
                    <select name="status" class="crm-select">
                        <?php foreach ($statuses as $sk => $sm): ?>
                            <option value="<?= esc($sk) ?>"><?= esc($sm['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-plus-circle-outline"></i> Simpan Log Interaksi</button>
            </div>
        </form>
    </section>

    <!-- Filter Interaksi -->
    <section class="crm-card">
        <div class="crm-card-header">
            <div>
                <h2 class="crm-card-title">Filter Riwayat Komunikasi</h2>
                <p style="margin:0.2rem 0 0; font-size:0.82rem; color:var(--text-muted);">Pantau seluruh komunikasi pelanggan lintas WhatsApp, Instagram, Email, dan Outlet.</p>
            </div>
            <span class="crm-badge info"><?= count($interactions) ?> Catatan</span>
        </div>
        <form method="get" action="<?= site_url($baseRoute . '/interaksi') ?>" class="form-grid">
            <div>
                <label class="crm-label">Cari Pelanggan / Topik</label>
                <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Cari nama member, topik, atau catatan..." class="crm-input">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.65rem;">
                <div>
                    <label class="crm-label">Saluran</label>
                    <select name="channel" class="crm-select">
                        <option value="">Semua</option>
                        <?php foreach ($channels as $ck => $cl): ?>
                            <option value="<?= esc($ck) ?>" <?= ($filters['channel'] ?? '') === $ck ? 'selected' : '' ?>><?= esc($cl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Jenis</label>
                    <select name="type" class="crm-select">
                        <option value="">Semua</option>
                        <?php foreach ($types as $tk => $tl): ?>
                            <option value="<?= esc($tk) ?>" <?= ($filters['type'] ?? '') === $tk ? 'selected' : '' ?>><?= esc($tl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Status</label>
                    <select name="status" class="crm-select">
                        <option value="">Semua</option>
                        <?php foreach ($statuses as $sk => $sm): ?>
                            <option value="<?= esc($sk) ?>" <?= ($filters['status'] ?? '') === $sk ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn-crm btn-crm-primary">Terapkan Filter</button>
                <a href="<?= site_url($baseRoute . '/interaksi') ?>" class="btn-crm btn-crm-outline">Reset</a>
            </div>
        </form>
    </section>
</div>

<!-- Daftar Riwayat Interaksi -->
<section class="crm-card">
    <div class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pelanggan</th>
                    <th>Saluran &amp; Jenis</th>
                    <th>Ringkasan &amp; Catatan</th>
                    <th>Petugas</th>
                    <th>Status Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($interactions)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:2rem; color:var(--text-muted);">Belum ada riwayat interaksi yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($interactions as $it):
                        $stMeta = $statuses[$it['status']] ?? ['label' => $it['status'], 'badge' => 'secondary'];
                    ?>
                        <tr>
                            <td style="white-space:nowrap; font-size:0.8rem; color:var(--text-muted);">
                                <?= esc(indo_date($it['created_at'] ?? null, true)) ?>
                                <?php if (! empty($it['follow_up_date'])): ?>
                                    <div style="color:var(--warning); margin-top:2px;"><i class="mdi mdi-calendar-clock"></i> <?= esc(indo_date($it['follow_up_date'], true)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $it['user_id']) ?>"><strong><?= esc($it['customer_name'] ?? 'Pelanggan') ?></strong></a>
                                <div style="font-size:0.76rem; color:var(--text-muted);"><?= esc($it['customer_phone'] ?? '-') ?></div>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="crm-badge info"><?= esc($channels[$it['channel']] ?? $it['channel']) ?></span>
                                <div style="font-size:0.76rem; color:var(--text-muted); margin-top:2px;"><?= esc($types[$it['interaction_type']] ?? $it['interaction_type']) ?></div>
                            </td>
                            <td style="font-size:0.84rem;">
                                <strong><?= esc($it['subject']) ?></strong>
                                <?php if (! empty($it['notes'])): ?>
                                    <div style="color:var(--text-muted); margin-top:2px;"><?= esc($it['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:0.82rem; color:var(--text-muted);">
                                <?= esc($it['staff_name'] ?? 'Sistem') ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <form action="<?= site_url($baseRoute . '/interaksi/status/' . (int) $it['id']) ?>" method="post" style="display:flex; gap:0.35rem; align-items:center; margin:0;">
                                    <?= csrf_field() ?>
                                    <select name="status" onchange="this.form.submit()" class="crm-select" style="width:auto; padding:0.3rem 0.5rem; font-size:0.78rem;">
                                        <?php foreach ($statuses as $sk => $sm): ?>
                                            <option value="<?= esc($sk) ?>" <?= ($it['status'] ?? '') === $sk ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
