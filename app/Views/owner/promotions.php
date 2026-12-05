<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Kampanye Promo Tersegmentasi RFM</h2>
            <small style="color:var(--text-muted);">Evaluasi penggunaan promo dan terbitkan voucher per segmen loyalitas</small>
        </div>
        <button type="button" class="btn-crm btn-crm-primary" onclick="openPromoModal(null)">
            <i class="mdi mdi-plus"></i> Buat Kampanye Promo
        </button>
    </div>

    <div tabindex="0" role="region" aria-label="Daftar Kampanye Promo" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Judul Kampanye</th>
                    <th>Segmen Target</th>
                    <th>Diskon</th>
                    <th>Min. Belanja</th>
                    <th>Periode</th>
                    <th>Pemakaian</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($promotions as $pr): ?>
                    <tr>
                        <td><span class="crm-badge primary"><?= esc($pr['code']) ?></span></td>
                        <td>
                            <strong><?= esc($pr['title']) ?></strong>
                            <small style="display:block; color:var(--text-muted);"><?= esc($pr['description']) ?></small>
                        </td>
                        <td><span class="crm-badge info"><?= esc($segmentLabels[$pr['target_segment']] ?? $pr['target_segment']) ?></span></td>
                        <td>
                            <?= $pr['discount_type'] === 'percent' ? (int) $pr['discount_value'] . '%' : rupiah($pr['discount_value']) ?>
                        </td>
                        <td><?= rupiah($pr['min_purchase']) ?></td>
                        <td><small><?= esc(indo_date($pr['start_date'])) ?> – <?= esc(indo_date($pr['end_date'])) ?></small></td>
                        <td>
                            <strong><?= (int) $pr['usage_count'] ?>x</strong>
                            <small style="display:block; color:var(--text-muted);">Omzet: <?= rupiah($pr['total_revenue_generated']) ?></small>
                        </td>
                        <td>
                            <span class="crm-badge <?= (int) $pr['is_active'] === 1 ? 'success' : 'secondary' ?>">
                                <?= (int) $pr['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick='openPromoModal(<?= json_encode($pr, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                            <form action="<?= site_url('owner/promo/toggle/' . $pr['id']) ?>" method="post" style="display:inline;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-crm btn-crm-outline btn-crm-sm"><?= (int) $pr['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>
                            <form action="<?= site_url('owner/promo/hapus/' . $pr['id']) ?>" method="post" style="display:inline;" onsubmit="return confirm('Hapus promo ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-crm btn-crm-danger btn-crm-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<dialog id="promoDialog" class="crm-dialog" closedby="any" aria-labelledby="promoDialogTitle">
    <form id="promoForm" action="<?= site_url('owner/promo/simpan') ?>" method="post">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2 id="promoDialogTitle">Buat Kampanye Promo</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('promoDialog')">Tutup</button>
        </div>
        <div class="dialog-body">
            <div class="form-grid">
                <div>
                    <label class="crm-label" for="pm-code">Kode Voucher</label>
                    <input type="text" id="pm-code" name="code" class="crm-input" style="text-transform:uppercase;" required>
                </div>
                <div>
                    <label class="crm-label" for="pm-seg">Target Segmen RFM</label>
                    <select id="pm-seg" name="target_segment" class="crm-select" required>
                        <?php foreach ($segmentLabels as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="pm-title">Judul Kampanye</label>
                <input type="text" id="pm-title" name="title" class="crm-input" required>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="pm-desc">Deskripsi</label>
                <textarea id="pm-desc" name="description" class="crm-textarea" rows="2"></textarea>
            </div>
            <div class="form-grid" style="margin-top:0.85rem;">
                <div>
                    <label class="crm-label" for="pm-type">Tipe Diskon</label>
                    <select id="pm-type" name="discount_type" class="crm-select">
                        <option value="percent">Persentase (%)</option>
                        <option value="fixed">Nominal Tetap (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="crm-label" for="pm-val">Nilai Diskon</label>
                    <input type="number" id="pm-val" name="discount_value" class="crm-input" min="1" required>
                </div>
                <div>
                    <label class="crm-label" for="pm-min">Minimal Belanja (Rp)</label>
                    <input type="number" id="pm-min" name="min_purchase" class="crm-input" min="0" value="15000" required>
                </div>
            </div>
            <div class="form-grid" style="margin-top:0.85rem;">
                <div>
                    <label class="crm-label" for="pm-start">Tanggal Mulai</label>
                    <input type="date" id="pm-start" name="start_date" class="crm-input" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div>
                    <label class="crm-label" for="pm-end">Tanggal Berakhir</label>
                    <input type="date" id="pm-end" name="end_date" class="crm-input" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                </div>
            </div>
            <div style="margin-top:0.85rem;">
                <label style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.86rem;">
                    <input type="checkbox" id="pm-active" name="is_active" value="1" checked> Aktifkan kampanye ini
                </label>
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('promoDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Promo</button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openPromoModal(data) {
    var form = document.getElementById('promoForm');
    var title = document.getElementById('promoDialogTitle');
    var base = '<?= site_url('owner/promo') ?>';

    if (data) {
        title.textContent = 'Edit Promo: ' + data.code;
        form.action = base + '/update/' + data.id;
        document.getElementById('pm-code').value = data.code || '';
        document.getElementById('pm-seg').value = data.target_segment || 'all';
        document.getElementById('pm-title').value = data.title || '';
        document.getElementById('pm-desc').value = data.description || '';
        document.getElementById('pm-type').value = data.discount_type || 'percent';
        document.getElementById('pm-val').value = data.discount_value || 10;
        document.getElementById('pm-min').value = data.min_purchase || 0;
        document.getElementById('pm-start').value = data.start_date || '<?= date('Y-m-d') ?>';
        document.getElementById('pm-end').value = data.end_date || '<?= date('Y-m-d', strtotime('+30 days')) ?>';
        document.getElementById('pm-active').checked = Number(data.is_active) === 1;
    } else {
        title.textContent = 'Buat Kampanye Promo Baru';
        form.action = base + '/simpan';
        form.reset();
        document.getElementById('pm-active').checked = true;
    }
    openCrmDialog('promoDialog');
}
</script>
<?= $this->endSection() ?>
