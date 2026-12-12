<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php if (empty($cart)): ?>
    <section class="crm-card">
        <h2 class="crm-card-title">Keranjang Belanja Kosong</h2>
        <p style="color:var(--text-muted);">Silakan pilih menu seblak, menu mercon, atau topping prasmanan terlebih dahulu.</p>
        <a href="<?= site_url('user/katalog') ?>" class="btn-crm btn-crm-primary"><i class="mdi mdi-silverware-fork-knife"></i> Jelajah Katalog Menu</a>
    </section>
<?php else: ?>
<div class="catalog-layout">
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Checkout Pesanan</h2>
            <span class="crm-badge <?= esc($rfm['segment_badge']) ?>">Segmen: <?= esc($rfm['segment_label']) ?></span>
        </div>

        <form action="<?= site_url('user/checkout/proses') ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div style="margin-bottom:1.1rem; padding:0.9rem; border-radius:10px; background:var(--bg-subtle); border:1px solid var(--border-color);">
                <label class="crm-label" for="promo_code">Kode Promo Sesuai Segmen RFM (Opsional)</label>
                <div style="display:flex; gap:0.5rem;">
                    <input type="text" id="promo_code" name="promo_code" class="crm-input" style="text-transform:uppercase;" placeholder="Contoh: <?= esc($promos[0]['code'] ?? 'HEMATUMUM') ?>">
                    <button type="button" id="btn-cek-promo" class="btn-crm btn-crm-outline">Pakai</button>
                </div>
                <div id="promo-feedback" style="font-size:0.82rem; margin-top:0.45rem;"></div>
                <?php if (! empty($promos)): ?>
                    <div class="chip-row" style="margin-top:0.6rem;">
                        <?php foreach ($promos as $pr): ?>
                            <button type="button" class="chip" onclick="selectPromoCode('<?= esc($pr['code']) ?>')">
                                <?= esc($pr['code']) ?> (<?= $pr['discount_type'] === 'percent' ? (int) $pr['discount_value'] . '%' : rupiah($pr['discount_value']) ?>)
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="margin-bottom:1.1rem;">
                <label class="crm-label">Metode Pemenuhan &amp; Jasa Kirim</label>
                <div style="display:flex; gap:1.25rem; flex-wrap:wrap; margin-bottom:0.75rem;">
                    <label style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <input type="radio" name="fulfillment_type" value="delivery" checked onchange="toggleFulfillment()"> Antar Lokal (Jasa Kirim)
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <input type="radio" name="fulfillment_type" value="pickup" onchange="toggleFulfillment()"> Ambil Sendiri di Outlet (Rp 0)
                    </label>
                </div>

                <div id="delivery-fields">
                    <div style="margin-bottom:0.8rem;">
                        <label class="crm-label" for="courier_key">Pilih Layanan Kurir Lokal</label>
                        <select id="courier_key" name="courier_key" class="crm-select" onchange="updateTotals()">
                            <?php foreach ($courierOptions as $ck => $co): ?>
                                <option value="<?= esc($ck) ?>" data-cost="<?= (int) $co['cost'] ?>">
                                    <?= esc($co['label']) ?> — <?= rupiah($co['cost']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="crm-label" for="shipping_address">Alamat Pengiriman Lengkap</label>
                        <textarea id="shipping_address" name="shipping_address" class="crm-textarea" rows="2" placeholder="Masukkan alamat lengkap di sekitar Hessa Air Genting / Asahan"><?= esc(old('shipping_address', $user['address'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <div style="margin-bottom:1.1rem;">
                <label class="crm-label">Metode Pembayaran</label>
                <div style="display:flex; gap:1.25rem; flex-wrap:wrap; margin-bottom:0.65rem;">
                    <label style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <input type="radio" name="payment_method" value="cod" checked onchange="togglePayment()"> Bayar di Tempat (COD)
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <input type="radio" name="payment_method" value="qris" onchange="togglePayment()"> QRIS (Scan QR)
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <input type="radio" name="payment_method" value="transfer" onchange="togglePayment()"> Transfer Bank
                    </label>
                </div>

                <div id="qris-info" style="display:none; padding:0.85rem; border-radius:10px; background:var(--bg-subtle); border:1px solid var(--border-color); margin-bottom:0.65rem; font-size:0.84rem;">
                    <i class="mdi mdi-qrcode-scan"></i> Kode QRIS akan muncul otomatis setelah Anda menekan <strong>Buat Pesanan Sekarang</strong>.
                </div>

                <div id="transfer-fields" style="display:none; padding:0.9rem; border-radius:10px; background:var(--bg-subtle); border:1px solid var(--border-color);">
                    <div style="margin-bottom:0.75rem;">
                        <label class="crm-label" for="transfer_bank">Pilih Bank Tujuan Transfer</label>
                        <select id="transfer_bank" name="transfer_bank" class="crm-select" onchange="updateTransferBankPreview()">
                            <?php foreach ($bankOptions as $bk => $bo): ?>
                                <option value="<?= esc($bk) ?>"
                                        data-name="<?= esc($bo['name']) ?>"
                                        data-account="<?= esc($bo['account']) ?>"
                                        data-holder="<?= esc($bo['holder']) ?>"
                                        data-va="<?= esc($bo['va_code']) ?>">
                                    <?= esc($bo['name']) ?> — <?= esc($bo['account']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="transfer-bank-preview" style="padding:0.75rem; border-radius:8px; background:var(--bg-surface); border:1px dashed var(--border-color); margin-bottom:0.75rem; font-size:0.84rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                            <div>
                                <strong id="tb-name">Bank Mandiri</strong> &bull; No. Rek: <strong id="tb-account">107-00-1892-4510</strong>
                                <div style="color:var(--text-muted); margin-top:0.15rem;">a.n. <span id="tb-holder">Novia Ariyandini (Seblak Nyemil Nyempil)</span></div>
                            </div>
                            <button type="button" id="tb-copy-btn" class="btn-crm btn-crm-outline btn-crm-sm" data-copy-code="107-00-1892-4510">
                                <i class="mdi mdi-content-copy"></i> Salin Rekening
                            </button>
                        </div>
                        <div style="color:var(--text-muted); font-size:0.78rem; margin-top:0.35rem;">
                            <i class="mdi mdi-information-outline"></i> Salin rekening di atas untuk transfer sekarang, atau buat pesanan dulu lalu unggah bukti di detail pesanan.
                        </div>
                    </div>
                    <label class="crm-label" for="payment_proof">Unggah Bukti Transfer (Opsional &mdash; bisa menyusul di detail pesanan)</label>
                    <input type="file" id="payment_proof" name="payment_proof" class="crm-input" accept="image/*,.pdf">
                </div>
            </div>

            <button type="submit" class="btn-crm btn-crm-primary" style="width:100%; padding:0.75rem;">
                <i class="mdi mdi-check-circle-outline"></i> Buat Pesanan Sekarang
            </button>
        </form>
    </section>

    <aside class="crm-card" id="checkout-summary-card">
        <div class="crm-card-header" style="margin-bottom:0.85rem;">
            <h2 class="crm-card-title">Ringkasan Pesanan</h2>
            <a href="<?= site_url('user/katalog') ?>" class="btn-crm btn-crm-outline btn-crm-sm"><i class="mdi mdi-plus"></i> Tambah Menu</a>
        </div>
        <div id="checkout-summary-items" class="checkout-summary-list">
            <?php foreach ($cart as $item): $imgUrl = base_url(($item['image_path'] ?? '') ?: 'assets/images/docs/outlet-spanduk.jpg'); ?>
                <div class="checkout-summary-item" data-cart-key="<?= esc($item['key']) ?>">
                    <img src="<?= esc($imgUrl) ?>" alt="<?= esc($item['name']) ?>" class="nav-cart-thumb">
                    <div class="nav-cart-item-info">
                        <div class="nav-cart-item-name"><?= esc($item['name']) ?></div>
                        <?php if (! empty($item['notes'])): ?>
                            <div class="nav-cart-item-notes"><?= esc($item['notes']) ?></div>
                        <?php endif; ?>
                        <div class="nav-cart-item-meta">
                            <span class="nav-cart-item-price"><?= rupiah($item['price'] * $item['qty']) ?></span>
                            <div class="nav-cart-stepper">
                                <button type="button" class="nav-cart-step-btn" data-cart-action="dec" data-key="<?= esc($item['key']) ?>" data-qty="<?= (int) $item['qty'] ?>" aria-label="Kurangi jumlah <?= esc($item['name']) ?>">&minus;</button>
                                <span class="nav-cart-step-qty"><?= (int) $item['qty'] ?></span>
                                <button type="button" class="nav-cart-step-btn" data-cart-action="inc" data-key="<?= esc($item['key']) ?>" data-qty="<?= (int) $item['qty'] ?>" aria-label="Tambah jumlah <?= esc($item['name']) ?>">+</button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="nav-cart-remove-btn" data-cart-action="remove" data-key="<?= esc($item['key']) ?>" aria-label="Hapus <?= esc($item['name']) ?>" title="Hapus item">
                        <i class="mdi mdi-trash-can-outline" aria-hidden="true"></i>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>

        <hr style="border:none; border-top:1px solid var(--border-color); margin:0.9rem 0;">

        <div style="display:flex; justify-content:space-between; margin-bottom:0.4rem;">
            <span>Subtotal Menu</span>
            <strong id="checkout-subtotal-text"><?= rupiah($subtotal) ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom:0.4rem;">
            <span>Diskon Promo</span>
            <strong id="sum-discount" style="color:var(--success);">-Rp 0</strong>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom:0.65rem;">
            <span>Ongkos Kirim</span>
            <strong id="sum-shipping">Rp 5.000</strong>
        </div>
        <div style="display:flex; justify-content:space-between; font-size:1.12rem; padding-top:0.6rem; border-top:1px solid var(--border-color);">
            <strong>Total Bayar</strong>
            <strong id="sum-total" style="color:var(--brand);"><?= rupiah($subtotal + 5000) ?></strong>
        </div>
    </aside>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
var subtotalVal = <?= (int) $subtotal ?>;
var discountVal = 0;

function selectPromoCode(code) {
    document.getElementById('promo_code').value = code;
    checkPromo();
}

function toggleFulfillment() {
    var val = document.querySelector('input[name="fulfillment_type"]:checked').value;
    document.getElementById('delivery-fields').style.display = val === 'delivery' ? 'block' : 'none';
    updateTotals();
}

function togglePayment() {
    var val = document.querySelector('input[name="payment_method"]:checked').value;
    document.getElementById('transfer-fields').style.display = val === 'transfer' ? 'block' : 'none';
    document.getElementById('qris-info').style.display = val === 'qris' ? 'block' : 'none';
    if (val === 'transfer') {
        updateTransferBankPreview();
    }
}

function updateTransferBankPreview() {
    var sel = document.getElementById('transfer_bank');
    if (!sel) return;
    var opt = sel.options[sel.selectedIndex];
    if (!opt) return;
    var account = opt.getAttribute('data-account') || '';
    document.getElementById('tb-name').textContent = opt.getAttribute('data-name') || '';
    document.getElementById('tb-account').textContent = account;
    document.getElementById('tb-holder').textContent = opt.getAttribute('data-holder') || '';
    var copyBtn = document.getElementById('tb-copy-btn');
    if (copyBtn) copyBtn.setAttribute('data-copy-code', account);
}

function updateTotals() {
    var fulfill = document.querySelector('input[name="fulfillment_type"]:checked').value;
    var ship = 0;
    if (fulfill === 'delivery') {
        var sel = document.getElementById('courier_key');
        var opt = sel.options[sel.selectedIndex];
        ship = parseInt(opt.getAttribute('data-cost') || '0', 10);
    }
    var grand = Math.max(0, subtotalVal - discountVal) + ship;
    document.getElementById('sum-discount').textContent = '-Rp ' + discountVal.toLocaleString('id-ID');
    document.getElementById('sum-shipping').textContent = 'Rp ' + ship.toLocaleString('id-ID');
    document.getElementById('sum-total').textContent = 'Rp ' + grand.toLocaleString('id-ID');
}

function checkPromo() {
    var code = document.getElementById('promo_code').value.trim();
    var fb = document.getElementById('promo-feedback');
    if (!code) {
        discountVal = 0;
        fb.textContent = '';
        updateTotals();
        return;
    }

    var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var csrfHeader = document.querySelector('meta[name="csrf-header"]').getAttribute('content');
    var body = new URLSearchParams({ promo_code: code, subtotal: String(subtotalVal) });

    var headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
    headers[csrfHeader] = csrfToken;

    fetch('<?= site_url('user/checkout/cek-promo') ?>', {
        method: 'POST',
        headers: headers,
        body: body
    })
    .then(function (r) { return r.json(); })
    .then(function (res) {
        if (res.valid) {
            discountVal = parseInt(res.discount || '0', 10);
            fb.style.color = 'var(--success)';
        } else {
            discountVal = 0;
            fb.style.color = 'var(--danger)';
        }
        fb.textContent = res.message;
        updateTotals();
    })
    .catch(function () {
        fb.style.color = 'var(--danger)';
        fb.textContent = 'Gagal memeriksa kode promo.';
    });
}

var btnCek = document.getElementById('btn-cek-promo');
if (btnCek) btnCek.addEventListener('click', checkPromo);
updateTotals();

window.addEventListener('cart:updated', function (e) {
    var detail = e.detail || {};
    if (!detail.count || detail.count <= 0) {
        window.location.reload();
        return;
    }
    var listEl = document.getElementById('checkout-summary-items');
    if (listEl && typeof window.crmBuildCartListHtml === 'function') {
        listEl.innerHTML = window.crmBuildCartListHtml(detail.cart || [], 'checkout-summary-item');
    }
    var subEl = document.getElementById('checkout-subtotal-text');
    if (subEl && typeof window.crmFormatRupiah === 'function') {
        subEl.textContent = window.crmFormatRupiah(detail.subtotal || 0);
    }
    subtotalVal = parseInt(detail.subtotal || '0', 10);
    var promoInput = document.getElementById('promo_code');
    if (promoInput && promoInput.value.trim() !== '') {
        checkPromo();
    } else {
        updateTotals();
    }
});
</script>
<?= $this->endSection() ?>
