<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card" style="max-width:720px;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Pengaturan Akun Login</h2>
            <small style="color:var(--text-muted);">Perbarui username, email, identitas, atau kata sandi akun Anda.</small>
        </div>
        <span class="crm-badge primary"><?= strtoupper(esc($user['role'])) ?></span>
    </div>

    <form action="<?= site_url('akun/simpan') ?>" method="post">
        <?= csrf_field() ?>
        <div class="form-grid" style="margin-bottom:0.85rem;">
            <div>
                <label class="crm-label" for="acc-username">Username Login</label>
                <input type="text" id="acc-username" name="username" class="crm-input" value="<?= esc(old('username', $user['username'])) ?>" autocomplete="username" spellcheck="false" required>
            </div>
            <div>
                <label class="crm-label" for="acc-email">Email</label>
                <input type="email" id="acc-email" name="email" class="crm-input" value="<?= esc(old('email', $user['email'])) ?>" autocomplete="email" required>
            </div>
            <div>
                <label class="crm-label" for="acc-name">Nama Lengkap</label>
                <input type="text" id="acc-name" name="name" class="crm-input" value="<?= esc(old('name', $user['name'])) ?>" required>
            </div>
            <div>
                <label class="crm-label" for="acc-phone">No. WhatsApp</label>
                <input type="tel" id="acc-phone" name="phone" class="crm-input" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>">
            </div>
        </div>

        <div style="margin-bottom:0.85rem;">
            <label class="crm-label" for="acc-addr">Alamat</label>
            <textarea id="acc-addr" name="address" class="crm-textarea" rows="2"><?= esc(old('address', $user['address'] ?? '')) ?></textarea>
        </div>

        <div style="margin-bottom:1rem;">
            <label class="crm-label" for="acc-pwd">Kata Sandi Baru (Kosongkan jika tidak diganti)</label>
            <input type="password" id="acc-pwd" name="password" class="crm-input" placeholder="Minimal 6 karakter" autocomplete="new-password">
        </div>

        <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Perubahan Akun</button>
            <a href="<?= role_home_url($user['role']) ?>" class="btn-crm btn-crm-outline">Kembali ke Dashboard</a>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
