<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Data Pelanggan Member</h2>
        <button type="button" class="btn-crm btn-crm-primary" onclick="openMemberModal(null)">
            <i class="mdi mdi-account-plus"></i> Daftarkan Member
        </button>
    </div>

    <div tabindex="0" role="region" aria-label="Data Pelanggan Admin" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>WhatsApp &amp; Alamat</th>
                    <th>Transaksi</th>
                    <th>Total Belanja</th>
                    <th>Segmen RFM</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('admin/pelanggan/' . $c['id']) ?>"><strong><?= esc($c['name']) ?></strong></a><br>
                            <small style="color:var(--text-muted);">@<?= esc($c['username']) ?> &bull; <?= esc($c['email']) ?></small>
                        </td>
                        <td><?= esc($c['phone'] ?: '-') ?><br><small style="color:var(--text-muted);"><?= esc($c['address'] ?: '-') ?></small></td>
                        <td><?= (int) $c['frequency'] ?>x</td>
                        <td><strong><?= rupiah($c['monetary']) ?></strong></td>
                        <td><span class="crm-badge <?= esc($c['segment_badge']) ?>"><?= esc($c['segment_label']) ?></span></td>
                        <td style="white-space:nowrap;">
                            <a href="<?= site_url('admin/pelanggan/' . $c['id']) ?>" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-receipt-text-outline"></i> Detail &amp; Bukti</a>
                            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick='openMemberModal(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<dialog id="memberDialog" class="crm-dialog" closedby="any" aria-labelledby="memberDialogTitle">
    <form id="memberForm" action="<?= site_url('admin/pelanggan/tambah') ?>" method="post">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2 id="memberDialogTitle">Daftarkan Member Baru</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('memberDialog')">Tutup</button>
        </div>
        <div class="dialog-body">
            <div class="form-grid">
                <div>
                    <label class="crm-label" for="mem-username">Username</label>
                    <input type="text" id="mem-username" name="username" class="crm-input" required>
                </div>
                <div>
                    <label class="crm-label" for="mem-name">Nama Lengkap</label>
                    <input type="text" id="mem-name" name="name" class="crm-input" required>
                </div>
                <div>
                    <label class="crm-label" for="mem-email">Email</label>
                    <input type="email" id="mem-email" name="email" class="crm-input" required>
                </div>
                <div>
                    <label class="crm-label" for="mem-phone">No. WhatsApp</label>
                    <input type="tel" id="mem-phone" name="phone" class="crm-input" required>
                </div>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="mem-address">Alamat</label>
                <textarea id="mem-address" name="address" class="crm-textarea" rows="2"></textarea>
            </div>
            <div id="mem-pwd-wrap" style="margin-top:0.85rem; display:none;">
                <label class="crm-label" for="mem-pwd">Kata Sandi Baru (Kosongkan jika tidak diganti)</label>
                <input type="password" id="mem-pwd" name="password" class="crm-input" placeholder="Minimal 6 karakter">
            </div>
            <small id="mem-pwd-hint" style="display:block; margin-top:0.6rem; color:var(--text-muted);">Kata sandi awal akun member baru: <code>user123</code></small>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('memberDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Member</button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openMemberModal(data) {
    var form = document.getElementById('memberForm');
    var title = document.getElementById('memberDialogTitle');
    var pwdWrap = document.getElementById('mem-pwd-wrap');
    var pwdHint = document.getElementById('mem-pwd-hint');
    var base = '<?= site_url('admin/pelanggan') ?>';

    if (data) {
        title.textContent = 'Edit Member: ' + data.name;
        form.action = base + '/update/' + data.id;
        document.getElementById('mem-username').value = data.username || '';
        document.getElementById('mem-name').value = data.name || '';
        document.getElementById('mem-email').value = data.email || '';
        document.getElementById('mem-phone').value = data.phone || '';
        document.getElementById('mem-address').value = data.address || '';
        document.getElementById('mem-pwd').value = '';
        pwdWrap.style.display = 'block';
        pwdHint.style.display = 'none';
    } else {
        title.textContent = 'Daftarkan Member Baru';
        form.action = base + '/tambah';
        form.reset();
        pwdWrap.style.display = 'none';
        pwdHint.style.display = 'block';
    }
    openCrmDialog('memberDialog');
}
</script>
<?= $this->endSection() ?>
