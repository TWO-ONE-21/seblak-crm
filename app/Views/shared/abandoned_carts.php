<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title"><i class="mdi mdi-cart-heart"></i> Data Keranjang Belum Checkout</h2>
            <small style="color:var(--text-muted);">Pantau pelanggan yang sudah memasukkan menu ke keranjang namun belum menyelesaikan pesanan (auto-update).</small>
        </div>
        <span class="crm-badge warning" id="active-cart-badge"><?= count($carts) ?> Keranjang Aktif</span>
    </div>

    <div id="abandoned-carts-container">
        <?php if (empty($carts)): ?>
            <div class="crm-alert info" style="margin-bottom:0;">
                <i class="mdi mdi-information-outline"></i>
                <span>Saat ini belum ada pelanggan member yang memiliki item keranjang tertunda.</span>
            </div>
        <?php else: ?>
            <div tabindex="0" role="region" aria-label="Tabel Data Keranjang" class="table-wrapper">
                <table class="crm-table">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Kontak WhatsApp</th>
                            <th>Isi Keranjang</th>
                            <th>Total Estimasi</th>
                            <th>Terakhir Diubah</th>
                            <th>Aksi Follow-up</th>
                        </tr>
                    </thead>
                    <tbody id="abandoned-carts-tbody">
                        <?php foreach ($carts as $c):
                            $rawPhone = preg_replace('/\D+/', '', (string) ($c['phone'] ?? ''));
                            if (str_starts_with($rawPhone, '0')) {
                                $rawPhone = '62' . substr($rawPhone, 1);
                            }
                            $waText = rawurlencode('Halo ' . ($c['customer_name'] ?? 'Kak') . ', keranjang Seblak Nyemil Nyempil Anda senilai ' . rupiah((int) $c['subtotal']) . ' masih menunggu checkout. Yuk lanjutkan pesanan sebelum stok habis!');
                        ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url($baseRoute . '/pelanggan/' . $c['user_id']) ?>">
                                        <strong><?= esc($c['customer_name'] ?? 'Member #' . $c['user_id']) ?></strong>
                                    </a>
                                    <small style="display:block; color:var(--text-muted);">@<?= esc($c['username'] ?? '-') ?></small>
                                </td>
                                <td><?= esc($c['phone'] ?: '-') ?></td>
                                <td>
                                    <ul style="margin:0; padding-left:1rem; font-size:0.83rem;">
                                        <?php foreach ($c['items'] as $it): ?>
                                            <li>
                                                <strong><?= (int) ($it['qty'] ?? 1) ?>x <?= esc($it['name'] ?? '-') ?></strong>
                                                <?php if (! empty($it['notes'])): ?>
                                                    <small style="color:var(--text-muted);">(<?= esc($it['notes']) ?>)</small>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td>
                                    <strong><?= rupiah((int) $c['subtotal']) ?></strong>
                                    <small style="display:block; color:var(--text-muted);"><?= (int) $c['item_count'] ?> item</small>
                                </td>
                                <td><?= ! empty($c['updated_at']) ? esc(indo_date($c['updated_at'], true)) : '-' ?></td>
                                <td style="white-space:nowrap;">
                                    <?php if ($rawPhone !== ''): ?>
                                        <a href="https://wa.me/<?= esc($rawPhone) ?>?text=<?= esc($waText) ?>" target="_blank" class="btn-crm btn-crm-success btn-crm-sm">
                                            <i class="mdi mdi-whatsapp"></i> Follow Up WA
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= site_url($baseRoute . '/pelanggan/' . $c['user_id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var dataUrl = <?= json_encode(site_url($baseRoute . '/keranjang/data')) ?>;
    var customerBaseUrl = <?= json_encode(site_url($baseRoute . '/pelanggan')) ?>;
    var container = document.getElementById('abandoned-carts-container');
    var countBadge = document.getElementById('active-cart-badge');
    var lastSignature = null;

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function rp(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    function renderCarts(carts) {
        if (countBadge) {
            countBadge.textContent = carts.length + ' Keranjang Aktif';
        }
        if (!container) return;
        if (!carts || carts.length === 0) {
            container.innerHTML =
                '<div class="crm-alert info" style="margin-bottom:0;">' +
                    '<i class="mdi mdi-information-outline"></i>' +
                    '<span>Saat ini belum ada pelanggan member yang memiliki item keranjang tertunda.</span>' +
                '</div>';
            return;
        }

        var rows = carts.map(function (c) {
            var rawPhone = String(c.phone || '').replace(/\D+/g, '');
            if (rawPhone.indexOf('0') === 0) rawPhone = '62' + rawPhone.slice(1);
            var waText = encodeURIComponent('Halo ' + (c.customer_name || 'Kak') + ', keranjang Seblak Nyemil Nyempil Anda senilai ' + rp(c.subtotal) + ' masih menunggu checkout. Yuk lanjutkan pesanan sebelum stok habis!');
            var itemsHtml = (Array.isArray(c.items) ? c.items : []).map(function (it) {
                return '<li><strong>' + Number(it.qty || 1) + 'x ' + esc(it.name || '-') + '</strong>' +
                    (it.notes ? ' <small style="color:var(--text-muted);">(' + esc(it.notes) + ')</small>' : '') +
                    '</li>';
            }).join('');
            var waBtn = rawPhone
                ? '<a href="https://wa.me/' + esc(rawPhone) + '?text=' + waText + '" target="_blank" class="btn-crm btn-crm-success btn-crm-sm"><i class="mdi mdi-whatsapp"></i> Follow Up WA</a> '
                : '';

            return '<tr>' +
                '<td><a href="' + customerBaseUrl + '/' + Number(c.user_id) + '"><strong>' + esc(c.customer_name || ('Member #' + c.user_id)) + '</strong></a>' +
                    '<small style="display:block; color:var(--text-muted);">@' + esc(c.username || '-') + '</small></td>' +
                '<td>' + esc(c.phone || '-') + '</td>' +
                '<td><ul style="margin:0; padding-left:1rem; font-size:0.83rem;">' + itemsHtml + '</ul></td>' +
                '<td><strong>' + rp(c.subtotal) + '</strong><small style="display:block; color:var(--text-muted);">' + Number(c.item_count || 0) + ' item</small></td>' +
                '<td>' + esc(c.updated_at || '-') + '</td>' +
                '<td style="white-space:nowrap;">' + waBtn +
                    '<a href="' + customerBaseUrl + '/' + Number(c.user_id) + '" class="btn-crm btn-crm-outline btn-crm-sm">Detail</a></td>' +
            '</tr>';
        }).join('');

        container.innerHTML =
            '<div tabindex="0" role="region" aria-label="Tabel Data Keranjang" class="table-wrapper">' +
                '<table class="crm-table">' +
                    '<thead><tr><th>Pelanggan</th><th>Kontak WhatsApp</th><th>Isi Keranjang</th><th>Total Estimasi</th><th>Terakhir Diubah</th><th>Aksi Follow-up</th></tr></thead>' +
                    '<tbody>' + rows + '</tbody>' +
                '</table>' +
            '</div>';
    }

    function pollCarts() {
        fetch(dataUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (json) {
                if (!json || !json.ok) return;
                var sig = JSON.stringify(json.carts || []);
                if (sig !== lastSignature) {
                    lastSignature = sig;
                    renderCarts(json.carts || []);
                }
            })
            .catch(function () {});
    }

    setInterval(pollCarts, 4000);
})();
</script>
<?= $this->endSection() ?>
