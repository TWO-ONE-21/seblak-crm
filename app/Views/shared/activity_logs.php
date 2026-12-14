<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.2rem;">
    <div class="crm-card-header" style="margin-bottom:0.85rem;">
        <div>
            <h2 class="crm-card-title">Jejak Audit &amp; Log Aktivitas Sistem</h2>
            <p style="margin:0.2rem 0 0; font-size:0.82rem; color:var(--text-muted);">
                Merekam seluruh aktivitas masuk, pengelolaan akun petugas, serta perubahan data penting beserta alamat IP pengguna.
            </p>
        </div>
        <span class="crm-badge info">Menampilkan <?= count($logs) ?> aktivitas terbaru</span>
    </div>

    <form method="get" action="<?= site_url($roleBase . '/log-aktivitas') ?>" class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); align-items:end;">
        <div>
            <label class="crm-label">Kata Kunci</label>
            <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Cari nama, aksi, keterangan, IP..." class="crm-input">
        </div>
        <div>
            <label class="crm-label">Modul</label>
            <select name="module" class="crm-select">
                <option value="">Semua Modul</option>
                <?php foreach ($modules as $mod): ?>
                    <option value="<?= esc($mod) ?>" <?= ($filters['module'] ?? '') === $mod ? 'selected' : '' ?>><?= esc(strtoupper($mod)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="crm-label">Peran Pelaku</label>
            <select name="actor_role" class="crm-select">
                <option value="">Semua Role</option>
                <?php foreach (['owner' => 'Owner', 'admin' => 'Admin', 'cs' => 'CS / Sales', 'customer' => 'Member', 'guest' => 'Tamu'] as $rk => $rl): ?>
                    <option value="<?= esc($rk) ?>" <?= ($filters['actor_role'] ?? '') === $rk ? 'selected' : '' ?>><?= esc($rl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:0.5rem;">
            <button type="submit" class="btn-crm btn-crm-primary" style="flex:1;">Terapkan</button>
            <a href="<?= site_url($roleBase . '/log-aktivitas') ?>" class="btn-crm btn-crm-outline">Reset</a>
        </div>
    </form>
</div>

<div class="crm-card">
    <div class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pelaku</th>
                    <th>Modul &amp; Aksi</th>
                    <th>Deskripsi Perubahan</th>
                    <th>Alamat IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:2rem; color:var(--text-muted);">Belum ada catatan aktivitas yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log):
                        $tone = match ($log['action']) {
                            'deactivate', 'force_logout', 'login_blocked', 'login_failed', 'delete' => 'danger',
                            'create', 'register', 'activate', 'login' => 'success',
                            default => 'info',
                        };
                    ?>
                        <tr>
                            <td style="white-space:nowrap; font-size:0.8rem; color:var(--text-muted);">
                                <?= esc(indo_date($log['created_at'] ?? null, true)) ?>
                            </td>
                            <td>
                                <strong><?= esc($log['actor_name']) ?></strong>
                                <div><span class="crm-badge secondary" style="font-size:0.68rem; margin-top:2px;"><?= esc(strtoupper($log['actor_role'])) ?></span></div>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="crm-badge <?= esc($tone) ?>"><?= esc(strtoupper($log['module']) . ' • ' . $log['action']) ?></span>
                            </td>
                            <td style="font-size:0.84rem;">
                                <div><?= esc($log['description']) ?></div>
                                <?php if (! empty($log['changes_json'])): ?>
                                    <code style="display:block; margin-top:4px; padding:4px 8px; border-radius:6px; background:var(--bg-subtle); font-size:0.74rem; color:var(--text-muted); word-break:break-all;">
                                        <?= esc($log['changes_json']) ?>
                                    </code>
                                <?php endif; ?>
                            </td>
                            <td style="font-family:monospace; font-size:0.8rem; color:var(--text-muted); white-space:nowrap;">
                                <?= esc($log['ip_address']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
