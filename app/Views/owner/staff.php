<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.2rem; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
    <div>
        <div class="crm-badge primary" style="margin-bottom:0.4rem;">
            <i class="mdi mdi-shield-lock-outline"></i> Manajemen Multi-User &amp; Kontrol Akses Staff
        </div>
        <h2 style="margin:0 0 0.25rem; font-size:1.2rem;">Kelola Akun Admin &amp; CS / Sales</h2>
        <p style="margin:0; font-size:0.85rem; color:var(--text-muted);">
            Tambah petugas CS / Sales atau Admin, atur peran, reset kata sandi, dan nonaktifkan akun petugas yang sudah berhenti bekerja agar sesi serta akses datanya langsung terputus.
        </p>
    </div>
    <a href="<?= site_url('owner/log-aktivitas') ?>" class="btn-crm btn-crm-outline">
        <i class="mdi mdi-history"></i> Lihat Log Aktivitas
    </a>
</div>

<div class="crm-card" style="margin-bottom:1.2rem;">
    <div class="crm-card-header">
        <div>
            <h3 class="crm-card-title">Tambah Petugas Baru (Admin / CS / Sales)</h3>
            <p style="margin:0.2rem 0 0; font-size:0.8rem; color:var(--text-muted);">Akun petugas baru langsung aktif dan kata sandi diamankan dengan enkripsi bcrypt.</p>
        </div>
    </div>
    <form action="<?= site_url('owner/staff/simpan') ?>" method="post" class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(170px, 1fr));">
        <?= csrf_field() ?>
        <div>
            <label class="crm-label">Nama Lengkap</label>
            <input type="text" name="name" required class="crm-input" placeholder="Nama lengkap petugas">
        </div>
        <div>
            <label class="crm-label">Username</label>
            <input type="text" name="username" required class="crm-input" placeholder="contoh: cs_nadia">
        </div>
        <div>
            <label class="crm-label">Email Kerja</label>
            <input type="email" name="email" required class="crm-input" placeholder="email@seblak.id">
        </div>
        <div>
            <label class="crm-label">No. HP / WhatsApp</label>
            <input type="text" name="phone" class="crm-input" placeholder="08xxxxxxxxxx">
        </div>
        <div>
            <label class="crm-label">Peran Akses</label>
            <select name="role" class="crm-select">
                <option value="cs">CS / Sales</option>
                <option value="admin">Admin Operasional</option>
            </select>
        </div>
        <div>
            <label class="crm-label">Kata Sandi</label>
            <div style="display:flex; gap:0.5rem;">
                <input type="password" name="password" required minlength="6" class="crm-input" placeholder="Min. 6 karakter">
                <button type="submit" class="btn-crm btn-crm-primary" style="flex-shrink:0;">Tambah</button>
            </div>
        </div>
    </form>
</div>

<div class="crm-card">
    <div class="crm-card-header">
        <div>
            <h3 class="crm-card-title">Daftar Akun Staff (<?= count($staffList) ?>)</h3>
            <p style="margin:0.2rem 0 0; font-size:0.8rem; color:var(--text-muted);">Menonaktifkan staff langsung memutus sesi login aktif pada permintaan berikutnya.</p>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Petugas</th>
                    <th>Level Akses</th>
                    <th>Kontak</th>
                    <th>Login Terakhir</th>
                    <th>Status Akun</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staffList as $s):
                    $isActive = (int) ($s['is_active'] ?? 1) === 1;
                    $isOwner  = $s['role'] === 'owner';
                    $rBadge   = match ($s['role']) {
                        'owner' => 'primary',
                        'admin' => 'info',
                        default => 'success',
                    };
                ?>
                    <tr style="<?= $isActive ? '' : 'opacity:0.72;' ?>">
                        <td>
                            <strong><?= esc($s['name']) ?></strong>
                            <div style="font-size:0.78rem; color:var(--text-muted);">@<?= esc($s['username']) ?></div>
                        </td>
                        <td>
                            <span class="crm-badge <?= esc($rBadge) ?>"><?= esc(role_label($s['role'])) ?></span>
                        </td>
                        <td style="font-size:0.82rem;">
                            <div><?= esc($s['email']) ?></div>
                            <div style="color:var(--text-muted);"><?= esc($s['phone'] ?: '-') ?></div>
                        </td>
                        <td style="font-size:0.82rem; color:var(--text-muted); white-space:nowrap;">
                            <?= ! empty($s['last_login_at']) ? esc(indo_date($s['last_login_at'], true)) : 'Belum pernah login' ?>
                        </td>
                        <td>
                            <span class="crm-badge <?= $isActive ? 'success' : 'danger' ?>">
                                <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <?php if ($isOwner): ?>
                                <span style="font-size:0.78rem; color:var(--text-muted);">Pemilik Utama</span>
                            <?php else: ?>
                                <div style="display:inline-flex; gap:0.4rem;">
                                    <button type="button"
                                            class="btn-crm btn-crm-outline btn-crm-sm"
                                            data-edit-staff='<?= esc(json_encode([
                                                'id'       => (int) $s['id'],
                                                'name'     => $s['name'],
                                                'username' => $s['username'],
                                                'email'    => $s['email'],
                                                'phone'    => $s['phone'] ?? '',
                                                'role'     => $s['role'],
                                            ], JSON_UNESCAPED_UNICODE)) ?>'
                                            onclick="openStaffEditDialog(this)">
                                        <i class="mdi mdi-pencil-outline"></i> Edit
                                    </button>
                                    <form action="<?= site_url('owner/staff/toggle/' . (int) $s['id']) ?>" method="post" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="btn-crm btn-crm-sm <?= $isActive ? 'btn-crm-danger' : 'btn-crm-success' ?>"
                                                onclick="return confirm('<?= $isActive ? 'Nonaktifkan akun petugas ini dan putus sesi loginnya segera?' : 'Aktifkan kembali akses akun petugas ini?' ?>');">
                                            <i class="mdi <?= $isActive ? 'mdi-account-off-outline' : 'mdi-account-check-outline' ?>"></i>
                                            <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<dialog id="staffEditDialog" class="crm-dialog" closedby="any">
    <form id="staffEditForm" method="post">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2>Edit Data Staff</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('staffEditDialog')">&times;</button>
        </div>
        <div class="dialog-body form-grid">
            <div>
                <label class="crm-label">Nama Lengkap</label>
                <input type="text" name="name" id="stf_name" required class="crm-input">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Username</label>
                    <input type="text" name="username" id="stf_username" required class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Role Akses</label>
                    <select name="role" id="stf_role" class="crm-select">
                        <option value="cs">CS / Sales</option>
                        <option value="admin">Admin Operasional</option>
                    </select>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Email Kerja</label>
                    <input type="email" name="email" id="stf_email" required class="crm-input">
                </div>
                <div>
                    <label class="crm-label">No. HP / WhatsApp</label>
                    <input type="text" name="phone" id="stf_phone" class="crm-input">
                </div>
            </div>
            <div>
                <label class="crm-label">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak mengubah kata sandi" class="crm-input">
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('staffEditDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<script>
function openStaffEditDialog(btn) {
    var data = JSON.parse(btn.getAttribute('data-edit-staff') || '{}');
    document.getElementById('staffEditForm').action = '<?= site_url('owner/staff/update/') ?>' + data.id;
    document.getElementById('stf_name').value = data.name || '';
    document.getElementById('stf_username').value = data.username || '';
    document.getElementById('stf_email').value = data.email || '';
    document.getElementById('stf_phone').value = data.phone || '';
    document.getElementById('stf_role').value = data.role || 'cs';
    openCrmDialog('staffEditDialog');
}
</script>
<?= $this->endSection() ?>
