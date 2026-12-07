<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Kasir Penjualan Langsung</h2>
            <small style="color:var(--text-muted);">Transaksi tunai atau transfer langsung tercatat selesai; jika memilih QRIS, pembeli dapat memindai kode QR.</small>
        </div>
    </div>

    <form action="<?= site_url('admin/kasir/proses') ?>" method="post">
        <?= csrf_field() ?>
        <div class="form-grid" style="margin-bottom:1.1rem;">
            <div>
                <label class="crm-label" for="pos-member">Pilih Member Terdaftar (Opsional)</label>
                <select id="pos-member" name="user_id" class="crm-select">
                    <option value="0">-- Pembeli Langsung (Non-Member) --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (@<?= esc($c['username']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="crm-label" for="pos-guest">Nama Pembeli (Jika Non-Member)</label>
                <input type="text" id="pos-guest" name="customer_name" class="crm-input" placeholder="Misal: Pembeli Meja 2">
            </div>
            <div>
                <label class="crm-label" for="pos-promo">Kode Promo Member (Opsional)</label>
                <select id="pos-promo" name="promo_code" class="crm-select">
                    <option value="">-- Tanpa Promo --</option>
                    <?php foreach ($promos as $pr): ?>
                        <option value="<?= esc($pr['code']) ?>"><?= esc($pr['code']) ?> (<?= esc($pr['target_segment']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="crm-label" for="pos-pay">Metode Pembayaran</label>
                <select id="pos-pay" name="payment_method" class="crm-select">
                    <option value="cod">Tunai di Kasir</option>
                    <option value="qris">QRIS (Scan QR Pembeli)</option>
                    <option value="transfer">Transfer / Rekening</option>
                </select>
            </div>
        </div>

        <h3 style="font-size:0.95rem; margin:0 0 0.65rem;">Pilih Menu &amp; Topping</h3>
        <div tabindex="0" role="region" aria-label="Pilih Menu Kasir" class="table-wrapper" style="margin-bottom:1rem;">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Menu / Topping</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th style="width:120px;">Jumlah</th>
                        <th>Catatan / Level Pedas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <strong><?= esc($p['name']) ?></strong>
                                <input type="hidden" name="product_id[]" value="<?= (int) $p['id'] ?>">
                            </td>
                            <td><?= rupiah($p['price']) ?></td>
                            <td><?= (int) $p['stock'] ?></td>
                            <td>
                                <div class="qty-stepper qty-stepper--sm" data-qty-stepper>
                                    <button type="button" class="qty-step-btn" data-step="-1" aria-label="Kurangi jumlah <?= esc($p['name']) ?>"><i class="mdi mdi-minus" aria-hidden="true"></i></button>
                                    <input type="number" name="qty[]" class="qty-step-input pos-qty" min="0" max="<?= (int) $p['stock'] ?>" value="0" data-price="<?= (int) $p['price'] ?>" inputmode="numeric" aria-label="Jumlah <?= esc($p['name']) ?>">
                                    <button type="button" class="qty-step-btn" data-step="1" aria-label="Tambah jumlah <?= esc($p['name']) ?>"><i class="mdi mdi-plus" aria-hidden="true"></i></button>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="item_note[]" class="crm-input" placeholder="<?= (int) $p['allow_custom_seblak'] === 1 ? 'Contoh: Level 3 | Nyemek' : 'Catatan opsional' ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
            <div style="font-size:1.1rem;">
                Estimasi Subtotal: <strong id="pos-subtotal">Rp 0</strong>
            </div>
            <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-check"></i> Proses Transaksi Kasir</button>
        </div>
    </form>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var qtyInputs = document.querySelectorAll('.pos-qty');
    var subEl = document.getElementById('pos-subtotal');
    function recalc() {
        var total = 0;
        qtyInputs.forEach(function (el) {
            var q = Math.max(0, parseInt(el.value || '0', 10));
            var p = parseInt(el.getAttribute('data-price') || '0', 10);
            total += q * p;
        });
        if (subEl) subEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
    qtyInputs.forEach(function (el) { el.addEventListener('input', recalc); });
})();
</script>
<?= $this->endSection() ?>
