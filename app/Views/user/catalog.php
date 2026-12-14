<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; margin-bottom:1rem; flex-wrap:wrap;">
    <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
        <?php if ($rfm !== null):
            $catKey   = $rfm['customer_category'] ?? 'Baru';
            $catBadge = customer_category_badge($catKey);
        ?>
            <span class="crm-badge <?= esc($catBadge['badge']) ?>">
                <i class="mdi mdi-star-circle-outline"></i> Member <?= esc($catBadge['label']) ?>
            </span>
            <span class="crm-badge <?= esc($rfm['segment_badge']) ?>">
                <i class="mdi mdi-crown-outline"></i> Segmen: <?= esc($rfm['segment_label']) ?>
            </span>
        <?php else: ?>
            <a href="<?= site_url('login') ?>" class="crm-badge primary" style="text-decoration:none;" title="Login untuk melihat poin loyalitas dan promo khusus member">
                <i class="mdi mdi-account-outline"></i> Mode Tamu &bull; Login untuk Voucher Member
            </a>
        <?php endif; ?>
        <a href="<?= site_url('user/ulasan') ?>" class="crm-badge warning" style="text-decoration:none;" title="Lihat semua rating dan ulasan pelanggan">
            <i class="mdi mdi-star"></i>
            <?php if (! empty($ratingSummary['total_reviews'])): ?>
                <?= number_format((float) $ratingSummary['avg_rating'], 1, ',', '.') ?> (<?= (int) $ratingSummary['total_reviews'] ?> ulasan)
            <?php else: ?>
                Ulasan Pelanggan
            <?php endif; ?>
        </a>
        <?php foreach (array_slice($promos, 0, 2) as $pr): ?>
            <button type="button" class="crm-badge info" style="border:none; cursor:pointer;" data-copy-code="<?= esc($pr['code']) ?>" title="Klik untuk salin kode voucher <?= esc($pr['code']) ?>">
                <i class="mdi mdi-ticket-percent-outline"></i>
                Voucher: <strong><?= esc($pr['code']) ?></strong>
                <i class="mdi mdi-content-copy" style="font-size:0.75rem;"></i>
            </button>
        <?php endforeach; ?>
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

<?php if ($rfm !== null):
    $catTier = $rfm['customer_category'] ?? 'Baru';
    $tierBanner = match ($catTier) {
        'VIP'   => [
            'badge' => 'warning',
            'title' => 'Keistimewaan Member VIP — Layanan Prioritas & Voucher Eksklusif',
            'desc'  => 'Sebagai pelanggan VIP Seblak Nyemil Nyempil, pesanan Anda mendapat prioritas antrean dapur serta akses penuh ke voucher diskon terbesar (CHAMP20).',
            'cta'   => 'Lihat Voucher VIP',
            'href'  => site_url('user/promo'),
        ],
        'Loyal' => [
            'badge' => 'primary',
            'title' => 'Terima Kasih Pelanggan Loyal — Teruskan Pesanan Menuju Level VIP',
            'desc'  => 'Nikmati voucher rutin pelanggan setia (LOYAL10) serta potongan bundling menu favorit setiap minggu.',
            'cta'   => 'Cek Promo Loyal',
            'href'  => site_url('user/promo'),
        ],
        default => [
            'badge' => 'info',
            'title' => 'Selamat Datang Member Baru — Nikmati Promo Pesanan Pertama Anda',
            'desc'  => 'Lengkapi tanggal lahir di profil untuk mendapat kejutan ulang tahun dan gunakan voucher hemat member baru.',
            'cta'   => 'Lengkapi Profil & Tanggal Lahir',
            'href'  => site_url('user/profil'),
        ],
    };
?>
<div class="crm-card" style="margin-bottom:1.15rem; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.85rem; padding:0.9rem 1.15rem;">
    <div>
        <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.2rem;">
            <span class="crm-badge <?= esc($tierBanner['badge']) ?>"><?= esc($catTier) ?></span>
            <strong style="font-size:0.94rem;"><?= esc($tierBanner['title']) ?></strong>
        </div>
        <div style="font-size:0.82rem; color:var(--text-muted);"><?= esc($tierBanner['desc']) ?></div>
    </div>
    <a href="<?= esc($tierBanner['href']) ?>" class="btn-crm btn-crm-outline btn-crm-sm"><?= esc($tierBanner['cta']) ?></a>
</div>
<?php endif; ?>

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
                        <div style="display:flex; align-items:center; gap:0.45rem;">
                            <?php $pRate = $productRatings[(int) $p['id']] ?? null; if ($pRate): ?>
                                <small style="color:#d97706; font-weight:700;"><i class="mdi mdi-star"></i> <?= number_format((float) $pRate['avg_rating'], 1, '.', '') ?> (<?= (int) $pRate['review_count'] ?>)</small>
                            <?php endif; ?>
                            <small style="color:var(--text-muted);">Stok: <?= (int) $p['stock'] ?></small>
                        </div>
                    </div>
                    <h2 class="product-title"><?= esc($p['name']) ?></h2>
                    <p class="product-desc"><?= esc($p['description']) ?></p>

                    <?php if ((int) $p['stock'] <= 0 || (int) $p['allow_custom_seblak'] === 1): ?>
                        <div class="product-foot">
                            <strong style="font-size:1rem; color:var(--brand);"><?= rupiah($p['price']) ?></strong>
                            <?php if ((int) $p['stock'] <= 0): ?>
                                <span class="crm-badge danger">Habis</span>
                            <?php else: ?>
                                <button
                                    type="button"
                                    class="btn-crm btn-crm-primary btn-crm-sm"
                                    onclick='openSeblakModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>, this)'
                                >
                                    <i class="mdi mdi-fire"></i> Racik &amp; Pesan
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form action="<?= site_url('user/keranjang/tambah') ?>" method="post" class="js-cart-add-form product-add-form" data-product-name="<?= esc($p['name']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                            <div class="product-foot-top">
                                <strong style="font-size:1rem; color:var(--brand);"><?= rupiah($p['price']) ?></strong>
                                <div class="qty-stepper qty-stepper--sm" data-qty-stepper>
                                    <button type="button" class="qty-step-btn" data-step="-1" aria-label="Kurangi jumlah <?= esc($p['name']) ?>"><i class="mdi mdi-minus" aria-hidden="true"></i></button>
                                    <input type="number" name="qty" class="qty-step-input" value="1" min="1" max="<?= (int) $p['stock'] ?>" inputmode="numeric" aria-label="Jumlah <?= esc($p['name']) ?>">
                                    <button type="button" class="qty-step-btn" data-step="1" aria-label="Tambah jumlah <?= esc($p['name']) ?>"><i class="mdi mdi-plus" aria-hidden="true"></i></button>
                                </div>
                            </div>
                            <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm product-add-btn">
                                <i class="mdi mdi-cart-plus"></i> Tambah ke Keranjang
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<dialog id="seblakDialog" class="crm-dialog" closedby="any" aria-labelledby="seblakDialogTitle">
    <form action="<?= site_url('user/keranjang/tambah') ?>" method="post" class="js-cart-add-form" data-close-dialog="seblakDialog">
        <?= csrf_field() ?>
        <input type="hidden" id="sb-product-id" name="product_id" value="">
        <div class="dialog-head">
            <h2 id="seblakDialogTitle">Racik Pesanan Seblak</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('seblakDialog')">Tutup</button>
        </div>
        <div class="dialog-body">
            <p id="sb-product-price" style="margin:0 0 1rem; font-weight:700; color:var(--brand);"></p>
            <div id="sb-error-box" class="crm-alert error" style="display:none; margin-bottom:0.9rem;" role="alert"></div>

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
                    <div class="qty-stepper" id="sb-qty-stepper" data-qty-stepper>
                        <button type="button" class="qty-step-btn" data-step="-1" aria-label="Kurangi jumlah porsi"><i class="mdi mdi-minus" aria-hidden="true"></i></button>
                        <input type="number" id="sb-qty" name="qty" class="qty-step-input" min="1" value="1" inputmode="numeric" required>
                        <button type="button" class="qty-step-btn" data-step="1" aria-label="Tambah jumlah porsi"><i class="mdi mdi-plus" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div>
                    <label class="crm-label" for="sb-notes">Catatan Tambahan</label>
                    <input type="text" id="sb-notes" name="notes" class="crm-input" placeholder="Misal: Kencur kerasa, tanpa sayur">
                </div>
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('seblakDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-cart-plus"></i> <span id="sb-submit-text">Tambah ke Keranjang</span></button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window._lastRacikTriggerBtn = null;
window._activeSeblakPrice = 0;

function updateSeblakModalTotal() {
    var qtyEl = document.getElementById('sb-qty');
    var submitTextEl = document.getElementById('sb-submit-text');
    if (!qtyEl || !submitTextEl) return;
    var qty = Math.max(1, parseInt(qtyEl.value || '1', 10));
    var total = window._activeSeblakPrice * qty;
    submitTextEl.textContent = total > 0
        ? 'Tambah ke Keranjang - Rp ' + total.toLocaleString('id-ID')
        : 'Tambah ke Keranjang';
}

var sbQtyInput = document.getElementById('sb-qty');
if (sbQtyInput) {
    sbQtyInput.addEventListener('input', updateSeblakModalTotal);
    sbQtyInput.addEventListener('change', updateSeblakModalTotal);
}

function openSeblakModal(product, triggerBtn) {
    window._lastRacikTriggerBtn = triggerBtn || null;
    window._activeSeblakPrice = Number(product.price || 0);
    var isSeblak = product.category === 'seblak' || product.category === 'paket';
    var errBox = document.getElementById('sb-error-box');
    if (errBox) {
        errBox.style.display = 'none';
        errBox.textContent = '';
    }
    document.getElementById('sb-product-id').value = product.id;
    document.getElementById('seblakDialogTitle').textContent = 'Racik ' + product.name;
    document.getElementById('sb-product-price').textContent = 'Harga satuan: Rp ' + window._activeSeblakPrice.toLocaleString('id-ID');
    document.getElementById('sb-level').value = '3';
    document.getElementById('sb-kuah-group').style.display = isSeblak ? 'block' : 'none';
    document.querySelectorAll('#sb-kuah-group input[name="kuah_type"]').forEach(function (r, idx) {
        r.disabled = !isSeblak;
        r.checked = idx === 0;
    });
    var qtyInput = document.getElementById('sb-qty');
    qtyInput.value = 1;
    qtyInput.max = Math.max(1, Number(product.stock || 1));
    if (typeof window.syncCrmQtyStepper === 'function') {
        window.syncCrmQtyStepper(document.getElementById('sb-qty-stepper'));
    }
    updateSeblakModalTotal();
    document.getElementById('sb-notes').value = '';
    openCrmDialog('seblakDialog');
}
</script>
<?= $this->endSection() ?>
