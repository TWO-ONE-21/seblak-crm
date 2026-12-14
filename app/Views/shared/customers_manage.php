<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.2rem;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1rem;">
        <div>
            <h2 class="crm-card-title">Database Pelanggan &amp; Segmentasi Kategori</h2>
            <p style="margin:0.2rem 0 0; font-size:0.84rem; color:var(--text-muted);">
                Kelola profil member, tanggal lahir, kategori pelanggan (Baru / Loyal / VIP), riwayat belanja, serta tahap sales pipeline.
            </p>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
            <a href="<?= site_url($baseRoute . '/pipeline') ?>" class="btn-crm btn-crm-outline btn-crm-sm">
                <i class="mdi mdi-view-column-outline"></i> Lihat Sales Pipeline
            </a>
            <button type="button" onclick="openCrmDialog('addCustomerDialog')" class="btn-crm btn-crm-primary btn-crm-sm">
                <i class="mdi mdi-account-plus-outline"></i> Tambah Pelanggan
            </button>
        </div>
    </div>

    <!-- Filter Chips & Pencarian -->
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.85rem;">
        <div class="chip-row">
            <?php
            $catTabs = [
                ''      => 'Semua (' . (int) ($counts['all'] ?? 0) . ')',
                'Baru'  => 'Baru (' . (int) ($counts['Baru'] ?? 0) . ')',
                'Loyal' => 'Loyal (' . (int) ($counts['Loyal'] ?? 0) . ')',
                'VIP'   => 'VIP (' . (int) ($counts['VIP'] ?? 0) . ')',
            ];
            foreach ($catTabs as $cKey => $cLabel):
                $isAct = ($filters['category'] ?? '') === $cKey;
                $url   = site_url($baseRoute . '/pelanggan') . '?' . http_build_query(array_filter([
                    'category' => $cKey,
                    'stage'    => $filters['stage'] ?? '',
                    'q'        => $filters['q'] ?? '',
                ]));
            ?>
                <a href="<?= esc($url) ?>" class="chip <?= $isAct ? 'active' : '' ?>"><?= esc($cLabel) ?></a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= site_url($baseRoute . '/pelanggan') ?>" style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center;">
            <?php if (! empty($filters['category'])): ?>
                <input type="hidden" name="category" value="<?= esc($filters['category']) ?>">
            <?php endif; ?>
            <select name="stage" class="crm-select" style="width:auto; min-width:155px; padding:0.45rem 0.7rem;">
                <option value="">Semua Tahap Pipeline</option>
                <?php foreach (['prospek' => 'Prospek', 'negosiasi' => 'Negosiasi', 'deal' => 'Deal', 'loyal' => 'Loyal'] as $sk => $sl): ?>
                    <option value="<?= esc($sk) ?>" <?= ($filters['stage'] ?? '') === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Cari nama, email, HP, alamat..." class="crm-input" style="width:220px; padding:0.45rem 0.75rem;">
            <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-magnify"></i> Cari</button>
            <?php if (! empty($filters['q']) || ! empty($filters['category']) || ! empty($filters['stage'])): ?>
                <a href="<?= site_url($baseRoute . '/pelanggan') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tabel Pelanggan -->
<div class="crm-card">
    <div tabindex="0" role="region" aria-label="Tabel Database Pelanggan" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kontak &amp; Alamat</th>
                    <th>Kategori</th>
                    <th>Sales Pipeline</th>
                    <th>Transaksi &amp; Belanja</th>
                    <th>Segmen RFM</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; padding:2rem; color:var(--text-muted);">Tidak ada data pelanggan yang sesuai filter pencarian.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $c):
                        $catBadge  = customer_category_badge($c['customer_category'] ?? 'Baru');
                        $pipeMeta  = pipeline_stage_meta($c['pipeline_stage'] ?? 'prospek');
                        $lastAgo   = $c['recency_days'] !== null ? ((int) $c['recency_days'] . ' hari lalu') : 'Belum belanja';
                    ?>
                        <tr>
                            <td>
                                <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $c['id']) ?>"><strong><?= esc($c['name']) ?></strong></a>
                                <div style="font-size:0.78rem; color:var(--text-muted);">@<?= esc($c['username']) ?> &bull; <?= esc($c['email']) ?></div>
                                <?php if (! empty($c['birth_date'])): ?>
                                    <div style="font-size:0.74rem; color:var(--text-muted); margin-top:2px;">
                                        <i class="mdi mdi-cake-variant-outline"></i> <?= esc(indo_date($c['birth_date'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:0.82rem;">
                                <div><?= esc($c['phone'] ?: '-') ?></div>
                                <div style="color:var(--text-muted); max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= esc($c['address'] ?: '-') ?></div>
                            </td>
                            <td>
                                <span class="crm-badge <?= esc($catBadge['badge']) ?>"><?= esc($catBadge['label']) ?></span>
                            </td>
                            <td>
                                <span class="crm-badge <?= esc($pipeMeta['badge']) ?>"><?= esc($pipeMeta['label']) ?></span>
                                <?php if (! empty($c['pipeline_notes'])): ?>
                                    <div style="font-size:0.74rem; color:var(--text-muted); margin-top:2px; max-width:160px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= esc($c['pipeline_notes']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= (int) $c['frequency'] ?>x</strong> &bull; <?= rupiah($c['monetary']) ?>
                                <div style="font-size:0.75rem; color:var(--text-muted);">Terakhir: <?= esc($lastAgo) ?></div>
                            </td>
                            <td>
                                <span class="crm-badge <?= esc($c['segment_badge']) ?>"><?= esc($c['segment_label']) ?></span>
                                <div style="font-size:0.74rem; color:var(--text-muted); margin-top:2px;">Skor RFM: <?= (int) $c['total_score'] ?>/15</div>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; gap:0.35rem;">
                                    <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $c['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm" title="Profil 360° & Riwayat">
                                        Detail
                                    </a>
                                    <button type="button"
                                            class="btn-crm btn-crm-primary btn-crm-sm"
                                            data-cust='<?= esc(json_encode([
                                                'id'                => (int) $c['id'],
                                                'name'              => $c['name'],
                                                'username'          => $c['username'],
                                                'email'             => $c['email'],
                                                'phone'             => $c['phone'] ?? '',
                                                'address'           => $c['address'] ?? '',
                                                'birth_date'        => $c['birth_date'] ?? '',
                                                'customer_category' => $c['customer_category'] ?? 'Baru',
                                                'pipeline_stage'    => $c['pipeline_stage'] ?? 'prospek',
                                                'pipeline_notes'    => $c['pipeline_notes'] ?? '',
                                            ], JSON_UNESCAPED_UNICODE)) ?>'
                                            onclick="openEditCustomerDialog(this)">
                                        Edit
                                    </button>
                                    <form action="<?= site_url($baseRoute . '/pelanggan/hapus/' . (int) $c['id']) ?>" method="post" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="btn-crm btn-crm-danger btn-crm-sm"
                                                onclick="return confirm('Hapus akun pelanggan <?= esc($c['name'], 'js') ?>? Faktur lama tetap diarsipkan demi audit transaksi.');">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Dialog Tambah Pelanggan -->
<dialog id="addCustomerDialog" class="crm-dialog" closedby="any">
    <form action="<?= site_url($baseRoute . '/pelanggan/tambah') ?>" method="post">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2>Tambah Pelanggan Baru</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('addCustomerDialog')">&times;</button>
        </div>
        <div class="dialog-body form-grid">
            <div>
                <label class="crm-label">Nama Lengkap</label>
                <input type="text" name="name" required class="crm-input" placeholder="Nama lengkap pelanggan">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Username</label>
                    <input type="text" name="username" required class="crm-input" placeholder="tanpa spasi">
                </div>
                <div>
                    <label class="crm-label">Email</label>
                    <input type="email" name="email" required class="crm-input" placeholder="email@contoh.com">
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">No. HP / WhatsApp</label>
                    <input type="text" name="phone" required class="crm-input" placeholder="08xxxxxxxxxx">
                </div>
                <div>
                    <label class="crm-label">Tanggal Lahir</label>
                    <input type="date" name="birth_date" class="crm-input">
                </div>
            </div>
            <div>
                <label class="crm-label">Alamat Lengkap</label>
                <input type="text" name="address" required class="crm-input" placeholder="Dusun / Jalan / Kecamatan">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Kategori Pelanggan</label>
                    <select name="customer_category" class="crm-select">
                        <option value="Baru">Baru</option>
                        <option value="Loyal">Loyal</option>
                        <option value="VIP">VIP</option>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Tahap Pipeline</label>
                    <select name="pipeline_stage" class="crm-select">
                        <option value="prospek">Prospek</option>
                        <option value="negosiasi">Negosiasi</option>
                        <option value="deal">Deal</option>
                        <option value="loyal">Loyal</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="crm-label">Kata Sandi Awal (Opsional)</label>
                <input type="password" name="password" placeholder="Kosongkan untuk bawaan: user123" class="crm-input">
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('addCustomerDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Pelanggan</button>
        </div>
    </form>
</dialog>

<!-- Dialog Edit Pelanggan -->
<dialog id="editCustomerDialog" class="crm-dialog" closedby="any">
    <form id="editCustomerForm" method="post">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2>Edit Profil &amp; Status Pelanggan</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('editCustomerDialog')">&times;</button>
        </div>
        <div class="dialog-body form-grid">
            <div>
                <label class="crm-label">Nama Lengkap</label>
                <input type="text" name="name" id="ec_name" required class="crm-input">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Username</label>
                    <input type="text" name="username" id="ec_username" required class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Email</label>
                    <input type="email" name="email" id="ec_email" required class="crm-input">
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">No. HP / WhatsApp</label>
                    <input type="text" name="phone" id="ec_phone" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Tanggal Lahir</label>
                    <input type="date" name="birth_date" id="ec_birth" class="crm-input">
                </div>
            </div>
            <div>
                <label class="crm-label">Alamat Lengkap</label>
                <input type="text" name="address" id="ec_address" class="crm-input">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Kategori Pelanggan</label>
                    <select name="customer_category" id="ec_cat" class="crm-select">
                        <option value="Baru">Baru</option>
                        <option value="Loyal">Loyal</option>
                        <option value="VIP">VIP</option>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Tahap Pipeline</label>
                    <select name="pipeline_stage" id="ec_stage" class="crm-select">
                        <option value="prospek">Prospek</option>
                        <option value="negosiasi">Negosiasi</option>
                        <option value="deal">Deal</option>
                        <option value="loyal">Loyal</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="crm-label">Catatan Pipeline</label>
                <input type="text" name="pipeline_notes" id="ec_pnotes" placeholder="Catatan prospek / janji follow-up..." class="crm-input">
            </div>
            <div>
                <label class="crm-label">Reset Kata Sandi (Opsional)</label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak mengubah kata sandi" class="crm-input">
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('editCustomerDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<script>
function openEditCustomerDialog(btn) {
    var d = JSON.parse(btn.getAttribute('data-cust') || '{}');
    document.getElementById('editCustomerForm').action = '<?= site_url($baseRoute . '/pelanggan/update/') ?>' + d.id;
    document.getElementById('ec_name').value = d.name || '';
    document.getElementById('ec_username').value = d.username || '';
    document.getElementById('ec_email').value = d.email || '';
    document.getElementById('ec_phone').value = d.phone || '';
    document.getElementById('ec_birth').value = d.birth_date || '';
    document.getElementById('ec_address').value = d.address || '';
    document.getElementById('ec_cat').value = d.customer_category || 'Baru';
    document.getElementById('ec_stage').value = d.pipeline_stage || 'prospek';
    document.getElementById('ec_pnotes').value = d.pipeline_notes || '';
    openCrmDialog('editCustomerDialog');
}
</script>
<?= $this->endSection() ?>
