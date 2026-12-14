<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.2rem;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1rem;">
        <div>
            <h2 class="crm-card-title">Manajemen Layanan &amp; Tiket Komplain</h2>
            <p style="margin:0.2rem 0 0; font-size:0.84rem; color:var(--text-muted);">
                Kelola keluhan pelanggan dari Portal Member, WhatsApp, Instagram, maupun Email dalam satu daftar terpadu.
            </p>
        </div>
        <button type="button" onclick="openCrmDialog('addCrossComplaintDialog')" class="btn-crm btn-crm-primary btn-crm-sm">
            <i class="mdi mdi-plus-circle-outline"></i> Catat Komplain Lintas Saluran
        </button>
    </div>

    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
        <div class="chip-row">
            <?php
            $tabs = [
                ''         => 'Semua (' . (int) ($counts['all'] ?? 0) . ')',
                'terbuka'  => 'Terbuka (' . (int) ($counts['terbuka'] ?? 0) . ')',
                'diproses' => 'Diproses (' . (int) ($counts['diproses'] ?? 0) . ')',
                'selesai'  => 'Selesai (' . (int) ($counts['selesai'] ?? 0) . ')',
            ];
            foreach ($tabs as $tKey => $tLbl):
                $act = ($filters['status'] ?? '') === $tKey;
                $url = site_url($baseRoute . '/komplain') . '?' . http_build_query(array_filter([
                    'status'  => $tKey,
                    'channel' => $filters['channel'] ?? '',
                    'q'       => $filters['q'] ?? '',
                ]));
            ?>
                <a href="<?= esc($url) ?>" class="chip <?= $act ? 'active' : '' ?>"><?= esc($tLbl) ?></a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= site_url($baseRoute . '/komplain') ?>" style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center;">
            <?php if (! empty($filters['status'])): ?>
                <input type="hidden" name="status" value="<?= esc($filters['status']) ?>">
            <?php endif; ?>
            <select name="channel" class="crm-select" style="width:auto; min-width:140px; padding:0.45rem 0.7rem;">
                <option value="">Semua Saluran</option>
                <?php foreach ($channels as $ck => $cl): ?>
                    <option value="<?= esc($ck) ?>" <?= ($filters['channel'] ?? '') === $ck ? 'selected' : '' ?>><?= esc($cl) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Cari kode tiket, pelanggan, faktur..." class="crm-input" style="width:220px; padding:0.45rem 0.75rem;">
            <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">Filter</button>
            <?php if (! empty($filters['q']) || ! empty($filters['channel']) || ! empty($filters['status'])): ?>
                <a href="<?= site_url($baseRoute . '/komplain') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="crm-card">
    <div class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Tiket &amp; Saluran</th>
                    <th>Pelanggan</th>
                    <th>Keluhan &amp; Faktur</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Penanggung Jawab</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; padding:2rem; color:var(--text-muted);">Belum ada tiket komplain yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($complaints as $cp):
                        $stMeta = $statusMeta[$cp['status']] ?? ['label' => $cp['status'], 'badge' => 'secondary'];
                        $prMeta = $priorities[$cp['priority']] ?? ['label' => $cp['priority'], 'badge' => 'info'];
                    ?>
                        <tr>
                            <td style="white-space:nowrap;">
                                <a href="<?= site_url($baseRoute . '/komplain/' . (int) $cp['id']) ?>"><strong><?= esc($cp['ticket_code']) ?></strong></a>
                                <div style="font-size:0.76rem; color:var(--text-muted); margin-top:2px;">
                                    <?= esc($channels[$cp['channel']] ?? $cp['channel']) ?>
                                </div>
                            </td>
                            <td>
                                <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $cp['user_id']) ?>"><strong><?= esc($cp['customer_name'] ?? 'Pelanggan') ?></strong></a>
                                <div style="font-size:0.75rem; color:var(--text-muted);"><?= esc($cp['customer_phone'] ?? $cp['customer_email'] ?? '-') ?></div>
                            </td>
                            <td style="font-size:0.84rem;">
                                <strong><?= esc($cp['subject']) ?></strong>
                                <div style="font-size:0.76rem; color:var(--text-muted); margin-top:2px;">
                                    <?= esc($cp['category']) ?>
                                    <?php if (! empty($cp['invoice_code'])): ?>
                                        &bull; Faktur <?= esc($cp['invoice_code']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><span class="crm-badge <?= esc($prMeta['badge']) ?>"><?= esc($prMeta['label']) ?></span></td>
                            <td><span class="crm-badge <?= esc($stMeta['badge']) ?>"><?= esc($stMeta['label']) ?></span></td>
                            <td style="font-size:0.82rem; color:var(--text-muted);"><?= esc($cp['assigned_name'] ?? 'Belum ditugaskan') ?></td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a href="<?= site_url($baseRoute . '/komplain/' . (int) $cp['id']) ?>" class="btn-crm btn-crm-primary btn-crm-sm">Tangani</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Dialog Catat Komplain Lintas Saluran (WA / IG / Email / Outlet -> Otomatis Terhubung 1 Pelanggan) -->
<dialog id="addCrossComplaintDialog" class="crm-dialog" closedby="any">
    <form action="<?= site_url($baseRoute . '/komplain/tambah') ?>" method="post">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2>Catat Komplain Lintas Saluran (WA / IG / Email)</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('addCrossComplaintDialog')">&times;</button>
        </div>
        <div class="dialog-body form-grid">
            <div style="font-size:0.8rem; color:var(--text-muted); padding:0.65rem 0.8rem; border-radius:8px; background:var(--bg-subtle);">
                Pilih pelanggan terdaftar atau isi email / nomor WhatsApp agar keluhan dari Instagram, WhatsApp, dan Email langsung terhubung ke 1 profil pelanggan yang sama.
            </div>
            <div>
                <label class="crm-label">Pilih Pelanggan Terdaftar (Opsional jika Email/HP diisi)</label>
                <select name="user_id" class="crm-select">
                    <option value="0">-- Cocokkan Otomatis via Email / No. HP --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['phone'] ?: $c['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">No. HP / WhatsApp Pelapor</label>
                    <input type="text" name="contact_phone" placeholder="08xxxxxxxxxx" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Email Pelapor</label>
                    <input type="email" name="contact_email" placeholder="email@contoh.com" class="crm-input">
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.65rem;">
                <div>
                    <label class="crm-label">Saluran</label>
                    <select name="channel" class="crm-select">
                        <?php foreach ($channels as $ck => $cl): ?>
                            <option value="<?= esc($ck) ?>"><?= esc($cl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Kategori</label>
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
                <label class="crm-label">Judul Komplain</label>
                <input type="text" name="subject" required placeholder="Misal: Komplain pesanan via Instagram DM" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Isi Keluhan</label>
                <textarea name="description" rows="3" required placeholder="Salin pesan komplain dari pelanggan..." class="crm-textarea"></textarea>
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('addCrossComplaintDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan &amp; Hubungkan Pelanggan</button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>
