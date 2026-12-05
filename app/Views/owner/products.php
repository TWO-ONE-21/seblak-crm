<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Katalog Menu &amp; Topping Seblak Nyemil Nyempil</h2>
            <small style="color:var(--text-muted);">Total <?= count($products) ?> item katalog</small>
        </div>
        <button type="button" class="btn-crm btn-crm-primary" onclick="openProductModal(null)">
            <i class="mdi mdi-plus"></i> Tambah Produk
        </button>
    </div>

    <form method="get" action="<?= site_url($actionBase) ?>" style="display:flex; gap:0.5rem; margin-bottom:1rem; flex-wrap:wrap;">
        <input type="search" name="q" value="<?= esc($keyword) ?>" class="crm-input" style="width:240px;" placeholder="Cari nama menu atau topping...">
        <select name="kategori" class="crm-select" style="width:auto;">
            <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>Semua Kategori</option>
            <?php foreach ($categories as $k => $lbl): ?>
                <option value="<?= esc($k) ?>" <?= $category === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-crm btn-crm-outline btn-crm-sm">Cari</button>
    </form>

    <div tabindex="0" role="region" aria-label="Tabel Katalog Produk" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Opsi Level</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <img src="<?= base_url($p['image_path'] ?: 'assets/images/docs/outlet-spanduk.jpg') ?>" alt="<?= esc($p['name']) ?>" style="width:54px; height:42px; object-fit:cover; border-radius:8px;">
                        </td>
                        <td>
                            <strong><?= esc($p['name']) ?></strong>
                            <small style="display:block; color:var(--text-muted); max-width:260px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= esc($p['description']) ?></small>
                        </td>
                        <td><span class="crm-badge secondary"><?= esc($categories[$p['category']] ?? $p['category']) ?></span></td>
                        <td><strong><?= rupiah($p['price']) ?></strong></td>
                        <td>
                            <span class="crm-badge <?= (int) $p['stock'] <= 15 ? 'warning' : 'success' ?>"><?= (int) $p['stock'] ?></span>
                        </td>
                        <td><?= (int) $p['allow_custom_seblak'] === 1 ? 'Ya (Lv 1-5)' : 'Standar' ?></td>
                        <td>
                            <span class="crm-badge <?= (int) $p['is_available'] === 1 ? 'success' : 'danger' ?>">
                                <?= (int) $p['is_available'] === 1 ? 'Tersedia' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick='openProductModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                            <form action="<?= site_url($actionBase . '/hapus/' . $p['id']) ?>" method="post" style="display:inline;" onsubmit="return confirm('Hapus / nonaktifkan produk ini?')">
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

<dialog id="productDialog" class="crm-dialog" closedby="any" aria-labelledby="productDialogTitle">
    <form id="productForm" action="<?= site_url($actionBase . '/simpan') ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2 id="productDialogTitle">Tambah Produk</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('productDialog')" aria-label="Tutup">Tutup</button>
        </div>
        <div class="dialog-body">
            <div class="form-grid">
                <div>
                    <label class="crm-label" for="prod-name">Nama Produk</label>
                    <input type="text" id="prod-name" name="name" class="crm-input" required>
                </div>
                <div>
                    <label class="crm-label" for="prod-cat">Kategori</label>
                    <select id="prod-cat" name="category" class="crm-select" required>
                        <?php foreach ($categories as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="crm-label" for="prod-price">Harga (Rp)</label>
                    <input type="number" id="prod-price" name="price" class="crm-input" min="500" step="500" required>
                </div>
                <div>
                    <label class="crm-label" for="prod-stock">Stok</label>
                    <input type="number" id="prod-stock" name="stock" class="crm-input" min="0" required>
                </div>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="prod-desc">Deskripsi Singkat</label>
                <textarea id="prod-desc" name="description" class="crm-textarea" rows="2"></textarea>
            </div>
            <div style="margin-top:0.85rem;">
                <label class="crm-label" for="prod-img">Foto Produk (Opsional saat edit)</label>
                <input type="file" id="prod-img" name="image" class="crm-input" accept="image/*">
            </div>
            <div style="display:flex; gap:1.25rem; margin-top:0.9rem; flex-wrap:wrap;">
                <label style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.86rem;">
                    <input type="checkbox" id="prod-custom" name="allow_custom_seblak" value="1"> Aktifkan Opsi Level 1-5 &amp; Kuah/Nyemek
                </label>
                <label style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.86rem;">
                    <input type="checkbox" id="prod-avail" name="is_available" value="1" checked> Tersedia di Katalog
                </label>
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('productDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan Produk</button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openProductModal(data) {
    var form = document.getElementById('productForm');
    var title = document.getElementById('productDialogTitle');
    var base = '<?= site_url($actionBase) ?>';

    if (data) {
        title.textContent = 'Edit Produk: ' + data.name;
        form.action = base + '/update/' + data.id;
        document.getElementById('prod-name').value = data.name || '';
        document.getElementById('prod-cat').value = data.category || 'topping';
        document.getElementById('prod-price').value = data.price || 1000;
        document.getElementById('prod-stock').value = data.stock || 0;
        document.getElementById('prod-desc').value = data.description || '';
        document.getElementById('prod-custom').checked = Number(data.allow_custom_seblak) === 1;
        document.getElementById('prod-avail').checked = Number(data.is_available) === 1;
    } else {
        title.textContent = 'Tambah Produk Baru';
        form.action = base + '/simpan';
        form.reset();
        document.getElementById('prod-avail').checked = true;
    }
    openCrmDialog('productDialog');
}
</script>
<?= $this->endSection() ?>
