<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="split-2">
    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Pengaturan Profil Member</h2>
        <form action="<?= site_url('user/profil/simpan') ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-grid" style="margin-bottom:0.8rem;">
                <div>
                    <label class="crm-label" for="prof-username">Username</label>
                    <input type="text" id="prof-username" name="username" class="crm-input" value="<?= esc(old('username', $user['username'])) ?>" autocomplete="username" spellcheck="false" required>
                </div>
                <div>
                    <label class="crm-label" for="prof-email">Email</label>
                    <input type="email" id="prof-email" name="email" class="crm-input" value="<?= esc(old('email', $user['email'])) ?>" autocomplete="email" required>
                </div>
            </div>
            <div style="margin-bottom:0.8rem;">
                <label class="crm-label" for="prof-name">Nama Lengkap</label>
                <input type="text" id="prof-name" name="name" class="crm-input" value="<?= esc(old('name', $user['name'])) ?>" required>
            </div>
            <div class="form-grid" style="margin-bottom:0.8rem;">
                <div>
                    <label class="crm-label" for="prof-phone">No. WhatsApp</label>
                    <input type="tel" id="prof-phone" name="phone" class="crm-input" value="<?= esc(old('phone', $user['phone'])) ?>" required>
                </div>
                <div>
                    <label class="crm-label" for="prof-bdate">Tanggal Lahir (Promo Ulang Tahun)</label>
                    <input type="date" id="prof-bdate" name="birth_date" class="crm-input" value="<?= esc(old('birth_date', $user['birth_date'] ?? '')) ?>">
                </div>
            </div>
            <div style="margin-bottom:0.8rem;">
                <label class="crm-label" for="prof-addr">Alamat Pengiriman Utama</label>
                <textarea id="prof-addr" name="address" class="crm-textarea" rows="2" required><?= esc(old('address', $user['address'])) ?></textarea>
            </div>
            <div style="margin-bottom:0.95rem;">
                <label class="crm-label" for="prof-pwd">Kata Sandi Baru (Kosongkan jika tidak diganti)</label>
                <input type="password" id="prof-pwd" name="password" class="crm-input" placeholder="Minimal 6 karakter" autocomplete="new-password">
            </div>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Profil</button>
        </form>
    </section>

    <section class="crm-card">
        <?php
        $custCat  = $user['customer_category'] ?? ($rfm['customer_category'] ?? 'Baru');
        $catBadge = customer_category_badge($custCat);
        ?>
        <div class="crm-card-header">
            <h2 class="crm-card-title">Ringkasan Loyalitas &amp; Transaksi</h2>
            <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                <span class="crm-badge <?= esc($catBadge['badge']) ?>">Kategori: <?= esc($catBadge['label']) ?></span>
                <span class="crm-badge <?= esc($rfm['segment_badge']) ?>"><?= esc($rfm['segment_label']) ?></span>
            </div>
        </div>
        <p style="margin:0.25rem 0;"><strong>Skor RFM:</strong> <?= (int) $rfm['total_score'] ?> / 15</p>
        <p style="margin:0.25rem 0;"><strong>Total Pesanan Selesai:</strong> <?= (int) $rfm['frequency'] ?>x</p>
        <p style="margin:0.25rem 0 0.85rem;"><strong>Akumulasi Belanja:</strong> <?= rupiah($rfm['monetary']) ?></p>

        <div style="padding:0.65rem 0.8rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle); font-size:0.82rem; margin-bottom:0.9rem; display:flex; justify-content:space-between; align-items:center; gap:0.5rem; flex-wrap:wrap;">
            <span>Ada kendala pesanan atau keluhan layanan?</span>
            <a href="<?= site_url('user/komplain') ?>" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-lifebuoy"></i> Buat / Cek Tiket Komplain</a>
        </div>

        <h3 style="font-size:0.92rem; margin:0 0 0.55rem;">Transaksi Terakhir</h3>
        <div tabindex="0" role="region" aria-label="Riwayat Singkat" class="table-wrapper" style="max-block-size:260px;">
            <table class="crm-table">
                <thead><tr><th>Faktur</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($orders, 0, 6) as $ord): $st = order_status_badge($ord['status']); ?>
                        <tr>
                            <td><a href="<?= site_url('user/pesanan/' . $ord['id']) ?>"><?= esc($ord['invoice_code']) ?></a></td>
                            <td><?= rupiah($ord['total_amount']) ?></td>
                            <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
