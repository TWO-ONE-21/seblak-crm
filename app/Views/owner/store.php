<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="split-2" style="margin-bottom:1.25rem;">
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Identitas UMKM Seblak Nyemil Nyempil</h2>
            <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                <a href="<?= site_url('akun') ?>" class="btn-crm btn-crm-outline btn-crm-sm">
                    <i class="mdi mdi-account-cog-outline"></i> Akun Saya
                </a>
                <a href="<?= site_url('owner/backup-db') ?>" class="btn-crm btn-crm-outline btn-crm-sm">
                    <i class="mdi mdi-download-outline"></i> Unduh Cadangan Data
                </a>
            </div>
        </div>
        <form action="<?= site_url('owner/profil/simpan') ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div>
                    <label class="crm-label" for="store_name">Nama Usaha</label>
                    <input type="text" id="store_name" name="store_name" class="crm-input" value="<?= esc($store['store_name']) ?>" required>
                </div>
                <div>
                    <label class="crm-label" for="owner_name">Nama Pemilik</label>
                    <input type="text" id="owner_name" name="owner_name" class="crm-input" value="<?= esc($store['owner_name']) ?>" required>
                </div>
                <div>
                    <label class="crm-label" for="contact_whatsapp">WhatsApp Utama</label>
                    <input type="text" id="contact_whatsapp" name="contact_whatsapp" class="crm-input" value="<?= esc($store['contact_whatsapp']) ?>" required>
                </div>
                <div>
                    <label class="crm-label" for="contact_whatsapp_2">WhatsApp Cadangan</label>
                    <input type="text" id="contact_whatsapp_2" name="contact_whatsapp_2" class="crm-input" value="<?= esc($store['contact_whatsapp_2']) ?>">
                </div>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="operating_hours">Jam Operasional</label>
                <input type="text" id="operating_hours" name="operating_hours" class="crm-input" value="<?= esc($store['operating_hours']) ?>" required>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="address">Alamat Lengkap</label>
                <textarea id="address" name="address" class="crm-textarea" rows="2" required><?= esc($store['address']) ?></textarea>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="maps_url">Tautan Google Maps</label>
                <input type="url" id="maps_url" name="maps_url" class="crm-input" value="<?= esc($store['maps_url']) ?>">
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="bank_account_info">Rekening Transfer Manual</label>
                <input type="text" id="bank_account_info" name="bank_account_info" class="crm-input" value="<?= esc($store['bank_account_info']) ?>">
            </div>
            <button type="submit" class="btn-crm btn-crm-primary" style="margin-top:1rem;">Simpan Profil UMKM</button>
        </form>
    </section>

    <div style="display:flex; flex-direction:column; gap:1.25rem;">
        <section class="crm-card">
            <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Atur Target Pendapatan Bulanan</h2>
            <form action="<?= site_url('owner/target/simpan') ?>" method="post" class="form-grid" style="align-items:end;">
                <?= csrf_field() ?>
                <div>
                    <label class="crm-label" for="period_month">Bulan</label>
                    <select id="period_month" name="period_month" class="crm-select">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m === (int) date('n') ? 'selected' : '' ?>>Bulan <?= $m ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="crm-label" for="period_year">Tahun</label>
                    <input type="number" id="period_year" name="period_year" class="crm-input" value="<?= date('Y') ?>" required>
                </div>
                <div>
                    <label class="crm-label" for="target_amount">Target (Rp)</label>
                    <input type="number" id="target_amount" name="target_amount" class="crm-input" value="500000" step="10000" required>
                </div>
                <div>
                    <button type="submit" class="btn-crm btn-crm-primary" style="width:100%;">Simpan Target</button>
                </div>
            </form>

            <div tabindex="0" role="region" aria-label="Daftar Target Bulanan" class="table-wrapper" style="margin-top:1rem; max-block-size:210px;">
                <table class="crm-table">
                    <thead><tr><th>Periode</th><th>Target Pendapatan</th><th>Diperbarui</th></tr></thead>
                    <tbody>
                        <?php foreach ($targets as $t): ?>
                            <tr>
                                <td><strong><?= sprintf('%02d/%04d', $t['period_month'], $t['period_year']) ?></strong></td>
                                <td><?= rupiah($t['target_amount']) ?></td>
                                <td><?= esc(indo_date($t['updated_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="crm-card">
            <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Pengaturan Batas Skor RFM</h2>
            <form action="<?= site_url('owner/rfm-config/simpan') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div>
                        <label class="crm-label">Recency Skor 5 (&le; hari)</label>
                        <input type="number" name="r_s5" class="crm-input" value="<?= (int) $rfmConfig['recency']['s5'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Recency Skor 4 (&le; hari)</label>
                        <input type="number" name="r_s4" class="crm-input" value="<?= (int) $rfmConfig['recency']['s4'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Recency Skor 3 (&le; hari)</label>
                        <input type="number" name="r_s3" class="crm-input" value="<?= (int) $rfmConfig['recency']['s3'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Recency Skor 2 (&le; hari)</label>
                        <input type="number" name="r_s2" class="crm-input" value="<?= (int) $rfmConfig['recency']['s2'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Frekuensi Skor 5 (&ge; pesanan)</label>
                        <input type="number" name="f_s5" class="crm-input" value="<?= (int) $rfmConfig['frequency']['s5'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Frekuensi Skor 4 (&ge; pesanan)</label>
                        <input type="number" name="f_s4" class="crm-input" value="<?= (int) $rfmConfig['frequency']['s4'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Frekuensi Skor 3 (&ge; pesanan)</label>
                        <input type="number" name="f_s3" class="crm-input" value="<?= (int) $rfmConfig['frequency']['s3'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Frekuensi Skor 2 (&ge; pesanan)</label>
                        <input type="number" name="f_s2" class="crm-input" value="<?= (int) $rfmConfig['frequency']['s2'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Monetary Skor 5 (&ge; Rp)</label>
                        <input type="number" name="m_s5" class="crm-input" value="<?= (int) $rfmConfig['monetary']['s5'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Monetary Skor 4 (&ge; Rp)</label>
                        <input type="number" name="m_s4" class="crm-input" value="<?= (int) $rfmConfig['monetary']['s4'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Monetary Skor 3 (&ge; Rp)</label>
                        <input type="number" name="m_s3" class="crm-input" value="<?= (int) $rfmConfig['monetary']['s3'] ?>">
                    </div>
                    <div>
                        <label class="crm-label">Monetary Skor 2 (&ge; Rp)</label>
                        <input type="number" name="m_s2" class="crm-input" value="<?= (int) $rfmConfig['monetary']['s2'] ?>">
                    </div>
                </div>
                <button type="submit" class="btn-crm btn-crm-outline" style="margin-top:0.9rem;">Perbarui Aturan RFM</button>
            </form>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
