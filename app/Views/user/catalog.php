<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; margin-bottom:1rem; flex-wrap:wrap;">
    <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
        <span class="crm-badge <?= esc($rfm['segment_badge']) ?>">
            <i class="mdi mdi-crown-outline"></i> Segmen Anda: <?= esc($rfm['segment_label']) ?>
        </span>
        <?php if (! empty($promos)): ?>
            <span class="crm-badge info">Voucher tersedia: <strong><?= esc($promos[0]['code']) ?></strong></span>
        <?php endif; ?>
    </div>
    <form method="get" action="<?= site_url('user/katalog') ?>" style="display:flex; gap:0.5rem;">
        <input type="hidden" name="kategori" value="<?= esc($category) ?>">
        <input type="search" name="q" value="<?= esc($keyword) ?>" class="crm-input" style="width:230px;" placeholder="Cari seblak, ceker, topping...">
        <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-magnify"></i> Cari</button>
    </form>
</div>

<div class="chip-row" style="margin-bottom:1.15rem;">
    <a href="<?= site_url('user/katalog?kategori=all') ?>" class="chip <?= $category === 'all' ? 'active' : '' ?>">Semua Menu</a>
    <?php foreach ($categories as $k => $lbl): ?>
        <a href="<?= site_url('user/katalog?kategori=' . $k) ?>" class="chip <?= $category === $k ? 'active' : '' ?>"><?= esc($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="catalog-layout">
    <section class="product-grid" aria-label="Daftar Menu Seblak Nyemil Nyempil">
        <?php if (empty($products)): ?>
            <div class="crm-card">Tidak ada menu yang cocok dengan pencarian Anda.</div>
        <?php else: ?>
            <?php foreach ($products as $p): $imgUrl = base_url($p['image_path'] ?: 'assets/images/docs/outlet-spanduk.jpg'); ?>
                <article class="product-card">
                    <div
                        class="photo-reveal photo-reveal--card"
                        tabindex="0"
                        role="button"
                        data-full-src="<?= esc($imgUrl) ?>"
                        data-caption="<?= esc($p['name']) ?> — <?= rupiah($p['price']) ?>"
                        aria-label="Lihat foto penuh <?= esc($p['name']) ?>"
                    >
                        <img src="<?= esc($imgUrl) ?>" alt="<?= esc($p['name']) ?>" class="photo-reveal__cover" loading="lazy">
                        <img src="<?= esc($imgUrl) ?>" alt="" aria-hidden="true" class="photo-reveal__full" loading="lazy">
                    </div>
                    <div class="product-body">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.4rem;">
                            <span class="crm-badge secondary" style="font-size:0.68rem;"><?= esc($categories[$p['category']] ?? $p['category']) ?></span>
                            <small style="color:var(--text-muted);">Stok: <?= (int) $p['stock'] ?></small>
                        </div>
                        <h2 class="product-title"><?= esc($p['name']) ?></h2>
                        <p class="product-desc"><?= esc($p['description']) ?></p>

                        <div class="product-foot">
                            <strong style="font-size:1rem; color:var(--brand);"><?= rupiah($p['price']) ?></strong>
                            <?php if ((int) $p['stock'] <= 0): ?>
                                <span class="crm-badge danger">Habis</span>
                            <?php elseif ((int) $p['allow_custom_seblak'] === 1): ?>
                                <button
                                    type="button"
                                    class="btn-crm btn-crm-primary btn-crm-sm"
                                    onclick='openSeblakModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                >
                                    <i class="mdi mdi-fire"></i> Racik &amp; Pesan
                                </button>
                            <?php else: ?>
                                <form action="<?= site_url('user/keranjang/tambah') ?>" method="post" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">
                                        <i class="mdi mdi-plus"></i> Keranjang
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <aside class="crm-card" style="position:sticky; top:76px;">
        <div class="crm-card-header">
            <h2 class="crm-card-title"><i class="mdi mdi-cart-outline"></i> Keranjang Belanja</h2>
            <?php if (! empty($cart)): ?>
                <form action="<?= site_url('user/keranjang/kosongkan') ?>" method="post" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-crm btn-crm-outline btn-crm-sm">Kosongkan</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($cart)): ?>
            <p style="color:var(--text-muted); font-size:0.86rem; margin:0 0 1rem;">
                Keranjang masih kosong. Pilih seblak, menu mercon, lalu tambahkan topping prasmanan favoritmu!
            </p>
        <?php else: ?>
            <?php $subtotal = 0; ?>
            <div style="display:flex; flex-direction:column; gap:0.75rem; margin-bottom:1rem;">
                <?php foreach ($cart as $item): $lineSub = $item['price'] * $item['qty']; $subtotal += $lineSub; ?>
                    <div style="border-bottom:1px solid var(--border-color); padding-bottom:0.65rem;">
                        <div style="display:flex; justify-content:space-between; gap:0.5rem;">
                            <strong style="font-size:0.88rem;"><?= (int) $item['qty'] ?>x <?= esc($item['name']) ?></strong>
                            <strong style="font-size:0.88rem;"><?= rupiah($lineSub) ?></strong>
                        </div>
                        <?php if (! empty($item['notes'])): ?>
                            <small style="display:block; color:var(--text-muted); font-style:italic;"><?= esc($item['notes']) ?></small>
                        <?php endif; ?>
                        <div style="display:flex; gap:0.4rem; align-items:center; margin-top:0.35rem;">
                            <form action="<?= site_url('user/keranjang/update') ?>" method="post" style="display:inline-flex; gap:0.25rem; align-items:center;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="key" value="<?= esc($item['key']) ?>">
                                <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="0" class="crm-input" style="width:62px; padding:0.2rem 0.4rem; font-size:0.8rem;">
                                <button type="submit" class="btn-crm btn-crm-outline btn-crm-sm" style="padding:0.2rem 0.45rem;">Ubah</button>
                            </form>
                            <form action="<?= site_url('user/keranjang/hapus') ?>" method="post" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="key" value="<?= esc($item['key']) ?>">
                                <button type="submit" class="btn-crm btn-crm-danger btn-crm-sm" style="padding:0.2rem 0.45rem;" aria-label="Hapus">&times;</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="display:flex; justify-content:space-between; font-size:0.95rem; margin-bottom:0.9rem;">
                <span>Subtotal</span>
                <strong><?= rupiah($subtotal) ?></strong>
            </div>

            <a href="<?= site_url('user/checkout') ?>" class="btn-crm btn-crm-primary" style="width:100%;">
                <i class="mdi mdi-arrow-right-circle-outline"></i> Lanjut ke Checkout
            </a>
        <?php endif; ?>

        <?php if (! empty($promos)): ?>
            <div style="margin-top:1.1rem; padding-top:0.9rem; border-top:1px dashed var(--border-color);">
                <div style="font-size:0.78rem; font-weight:700; color:var(--text-muted); margin-bottom:0.45rem;">PROMO TERSEDIA UNTUK ANDA</div>
                <?php foreach (array_slice($promos, 0, 2) as $pr): ?>
                    <div style="font-size:0.8rem; margin-bottom:0.35rem;">
                        <span class="crm-badge primary"><?= esc($pr['code']) ?></span>
                        <span><?= esc($pr['title']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </aside>
</div>

<dialog id="seblakDialog" class="crm-dialog" closedby="any" aria-labelledby="seblakDialogTitle">
    <form action="<?= site_url('user/keranjang/tambah') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" id="sb-product-id" name="product_id" value="">
        <div class="dialog-head">
            <h2 id="seblakDialogTitle">Racik Pesanan Seblak</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('seblakDialog')">Tutup</button>
        </div>
        <div class="dialog-body">
            <p id="sb-product-price" style="margin:0 0 1rem; font-weight:700; color:var(--brand);"></p>

            <div style="margin-bottom:0.9rem;">
                <label class="crm-label" for="sb-level">Pilih Level Kepedasan (1–5)</label>
                <select id="sb-level" name="level_pedas" class="crm-select" required>
                    <option value="1">Level 1 — Tidak Pedas / Gurih Ringan</option>
                    <option value="2">Level 2 — Pedas Sedang</option>
                    <option value="3" selected>Level 3 — Pedas Nikmat (Favorit)</option>
                    <option value="4">Level 4 — Pedas Nampol</option>
                    <option value="5">Level 5 — Ekstra Pedas Mercon</option>
                </select>
            </div>

            <div id="sb-kuah-group" style="margin-bottom:0.9rem;">
                <label class="crm-label">Tipe Penyajian Seblak</label>
                <div style="display:flex; gap:1rem;">
                    <label style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <input type="radio" name="kuah_type" value="Berkuah" checked> Berkuah
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <input type="radio" name="kuah_type" value="Nyemek"> Nyemek (Kuah Sedikit)
                    </label>
                </div>
            </div>

            <div class="form-grid">
                <div>
                    <label class="crm-label" for="sb-qty">Jumlah Porsi</label>
                    <input type="number" id="sb-qty" name="qty" class="crm-input" min="1" value="1" required>
                </div>
                <div>
                    <label class="crm-label" for="sb-notes">Catatan Tambahan</label>
                    <input type="text" id="sb-notes" name="notes" class="crm-input" placeholder="Misal: Kencur kerasa, tanpa sayur">
                </div>
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('seblakDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-cart-plus"></i> Tambah ke Keranjang</button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openSeblakModal(product) {
    var isSeblak = product.category === 'seblak' || product.category === 'paket';
    document.getElementById('sb-product-id').value = product.id;
    document.getElementById('seblakDialogTitle').textContent = 'Racik ' + product.name;
    document.getElementById('sb-product-price').textContent = 'Harga satuan: Rp ' + Number(product.price).toLocaleString('id-ID');
    document.getElementById('sb-kuah-group').style.display = isSeblak ? 'block' : 'none';
    document.querySelectorAll('#sb-kuah-group input[name="kuah_type"]').forEach(function (r) {
        r.disabled = !isSeblak;
    });
    document.getElementById('sb-qty').value = 1;
    document.getElementById('sb-notes').value = '';
    openCrmDialog('seblakDialog');
}
</script>
<?= $this->endSection() ?>
