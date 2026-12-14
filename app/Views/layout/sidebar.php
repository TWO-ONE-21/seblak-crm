<?php
$isLoggedIn = (bool) session('is_logged_in');
$role       = $isLoggedIn ? (string) (session('user_role') ?? 'customer') : 'guest';
$uri        = trim(uri_string(), '/');
if (! function_exists('cart_summary')) {
    helper('crm');
}
$cartCount = in_array($role, ['customer', 'guest'], true) ? cart_summary()['count'] : 0;

$isActive = static function (string $prefix) use ($uri): string {
    return str_starts_with($uri, $prefix) ? 'active' : '';
};
?>
<aside class="crm-sidebar" aria-label="Navigasi Utama">
    <div class="crm-brand">
        <span class="crm-brand-icon" aria-hidden="true">
            <i class="mdi mdi-fire"></i>
        </span>
        <div class="crm-brand-text">
            <strong>Seblak Nyemil Nyempil</strong>
            <small>Sistem CRM Penjualan</small>
        </div>
    </div>

    <ul class="crm-nav">
        <?php if ($role === 'owner'): ?>
            <li class="crm-nav-section">Analitik &amp; Manajemen CRM</li>
            <li><a class="crm-nav-link <?= $isActive('owner/dashboard') ?>" href="<?= site_url('owner/dashboard') ?>"><i class="mdi mdi-view-dashboard-outline"></i> <span>Dashboard Analitik</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/rfm') ?>" href="<?= site_url('owner/rfm') ?>"><i class="mdi mdi-chart-donut"></i> <span>Metode CRM &amp; RFM</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/pelanggan') ?>" href="<?= site_url('owner/pelanggan') ?>"><i class="mdi mdi-account-group-outline"></i> <span>Data Pelanggan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/interaksi') ?>" href="<?= site_url('owner/interaksi') ?>"><i class="mdi mdi-message-text-clock-outline"></i> <span>Interaksi Pelanggan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/pipeline') ?>" href="<?= site_url('owner/pipeline') ?>"><i class="mdi mdi-view-column-outline"></i> <span>Sales Pipeline</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/komplain') ?>" href="<?= site_url('owner/komplain') ?>"><i class="mdi mdi-lifebuoy"></i> <span>Tiket Komplain</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/inbox') ?>" href="<?= site_url('owner/inbox') ?>"><i class="mdi mdi-forum-outline"></i> <span>Inbox Omnichannel</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/otomatisasi') ?>" href="<?= site_url('owner/otomatisasi') ?>"><i class="mdi mdi-email-fast-outline"></i> <span>Otomatisasi Email</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/keranjang') ?>" href="<?= site_url('owner/keranjang') ?>"><i class="mdi mdi-cart-heart"></i> <span>Data Keranjang</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/transaksi') ?>" href="<?= site_url('owner/transaksi') ?>"><i class="mdi mdi-truck-delivery-outline"></i> <span>Transaksi &amp; Pengiriman</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/produk') ?>" href="<?= site_url('owner/produk') ?>"><i class="mdi mdi-food-outline"></i> <span>Katalog Produk</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/promo') ?>" href="<?= site_url('owner/promo') ?>"><i class="mdi mdi-ticket-percent-outline"></i> <span>Kampanye &amp; Promo</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/ulasan') ?>" href="<?= site_url('owner/ulasan') ?>"><i class="mdi mdi-star-outline"></i> <span>Rating &amp; Ulasan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/profil') ?>" href="<?= site_url('owner/profil') ?>"><i class="mdi mdi-store-cog-outline"></i> <span>Profil &amp; Target Toko</span></a></li>
            <li class="crm-nav-section">Keamanan &amp; Laporan</li>
            <li><a class="crm-nav-link <?= $isActive('owner/staff') ?>" href="<?= site_url('owner/staff') ?>"><i class="mdi mdi-shield-account-outline"></i> <span>Kelola Staff &amp; CS</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/log-aktivitas') ?>" href="<?= site_url('owner/log-aktivitas') ?>"><i class="mdi mdi-history"></i> <span>Log Aktivitas</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('owner/laporan') ?>" href="<?= site_url('owner/laporan') ?>"><i class="mdi mdi-printer-outline"></i> <span>Laporan Penjualan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('dokumentasi') ?>" href="<?= site_url('dokumentasi') ?>"><i class="mdi mdi-image-multiple-outline"></i> <span>Dokumentasi UMKM</span></a></li>

        <?php elseif ($role === 'admin'): ?>
            <li class="crm-nav-section">Operasional Harian</li>
            <li><a class="crm-nav-link <?= $isActive('admin/dashboard') ?>" href="<?= site_url('admin/dashboard') ?>"><i class="mdi mdi-view-dashboard-outline"></i> <span>Dashboard Operasional</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/kasir') ?>" href="<?= site_url('admin/kasir') ?>"><i class="mdi mdi-point-of-sale"></i> <span>Kasir Langsung</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/transaksi') ?>" href="<?= site_url('admin/transaksi') ?>"><i class="mdi mdi-clipboard-list-outline"></i> <span>Transaksi &amp; Pengiriman</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/produk') ?>" href="<?= site_url('admin/produk') ?>"><i class="mdi mdi-food-outline"></i> <span>Katalog Produk</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/pelanggan') ?>" href="<?= site_url('admin/pelanggan') ?>"><i class="mdi mdi-account-group-outline"></i> <span>Data Pelanggan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/interaksi') ?>" href="<?= site_url('admin/interaksi') ?>"><i class="mdi mdi-message-text-clock-outline"></i> <span>Interaksi Pelanggan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/pipeline') ?>" href="<?= site_url('admin/pipeline') ?>"><i class="mdi mdi-view-column-outline"></i> <span>Sales Pipeline</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/komplain') ?>" href="<?= site_url('admin/komplain') ?>"><i class="mdi mdi-lifebuoy"></i> <span>Tiket Komplain</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/inbox') ?>" href="<?= site_url('admin/inbox') ?>"><i class="mdi mdi-forum-outline"></i> <span>Inbox Omnichannel</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/keranjang') ?>" href="<?= site_url('admin/keranjang') ?>"><i class="mdi mdi-cart-heart"></i> <span>Data Keranjang</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/promo') ?>" href="<?= site_url('admin/promo') ?>"><i class="mdi mdi-ticket-percent-outline"></i> <span>Kampanye &amp; Promo</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/ulasan') ?>" href="<?= site_url('admin/ulasan') ?>"><i class="mdi mdi-star-outline"></i> <span>Rating &amp; Ulasan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('admin/log-aktivitas') ?>" href="<?= site_url('admin/log-aktivitas') ?>"><i class="mdi mdi-history"></i> <span>Log Aktivitas</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('dokumentasi') ?>" href="<?= site_url('dokumentasi') ?>"><i class="mdi mdi-image-multiple-outline"></i> <span>Dokumentasi UMKM</span></a></li>

        <?php elseif ($role === 'cs'): ?>
            <li class="crm-nav-section">CS &amp; Penjualan</li>
            <li><a class="crm-nav-link <?= $isActive('cs/dashboard') ?>" href="<?= site_url('cs/dashboard') ?>"><i class="mdi mdi-headset"></i> <span>Dashboard CS / Sales</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('cs/pelanggan') ?>" href="<?= site_url('cs/pelanggan') ?>"><i class="mdi mdi-account-group-outline"></i> <span>Data Pelanggan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('cs/interaksi') ?>" href="<?= site_url('cs/interaksi') ?>"><i class="mdi mdi-message-text-clock-outline"></i> <span>Interaksi Pelanggan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('cs/pipeline') ?>" href="<?= site_url('cs/pipeline') ?>"><i class="mdi mdi-view-column-outline"></i> <span>Sales Pipeline</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('cs/komplain') ?>" href="<?= site_url('cs/komplain') ?>"><i class="mdi mdi-lifebuoy"></i> <span>Tiket Komplain</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('cs/inbox') ?>" href="<?= site_url('cs/inbox') ?>"><i class="mdi mdi-forum-outline"></i> <span>Inbox Omnichannel</span></a></li>
            <li class="crm-nav-section">Keamanan &amp; UMKM</li>
            <li><a class="crm-nav-link <?= $isActive('cs/log-aktivitas') ?>" href="<?= site_url('cs/log-aktivitas') ?>"><i class="mdi mdi-history"></i> <span>Log Aktivitas</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('dokumentasi') ?>" href="<?= site_url('dokumentasi') ?>"><i class="mdi mdi-image-multiple-outline"></i> <span>Dokumentasi UMKM</span></a></li>

        <?php else: ?>
            <li class="crm-nav-section"><?= $role === 'customer' ? 'Portal Pelanggan' : 'Belanja Online' ?></li>
            <li><a class="crm-nav-link <?= $isActive('user/katalog') ?>" href="<?= site_url('user/katalog') ?>"><i class="mdi mdi-silverware-fork-knife"></i> <span>Katalog Menu</span></a></li>
            <li>
                <a class="crm-nav-link <?= $isActive('user/checkout') ?>" href="<?= site_url('user/checkout') ?>">
                    <i class="mdi mdi-cart-outline"></i>
                    <span>Keranjang &amp; Checkout</span>
                    <span class="crm-badge warning<?= $cartCount > 0 ? '' : ' is-hidden' ?>" id="sidebar-cart-badge" style="margin-left:auto;"><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
                </a>
            </li>
            <?php if ($role === 'customer'): ?>
                <li><a class="crm-nav-link <?= $isActive('user/pesanan') ?>" href="<?= site_url('user/pesanan') ?>"><i class="mdi mdi-package-variant-closed"></i> <span>Pesanan Saya</span></a></li>
                <li><a class="crm-nav-link <?= $isActive('user/promo') ?>" href="<?= site_url('user/promo') ?>"><i class="mdi mdi-ticket-percent-outline"></i> <span>Promo Tersedia</span></a></li>
                <li><a class="crm-nav-link <?= $isActive('user/komplain') ?>" href="<?= site_url('user/komplain') ?>"><i class="mdi mdi-lifebuoy"></i> <span>Pusat Bantuan / Komplain</span></a></li>
                <li><a class="crm-nav-link <?= $isActive('user/profil') ?>" href="<?= site_url('user/profil') ?>"><i class="mdi mdi-account-outline"></i> <span>Profil &amp; Riwayat</span></a></li>
            <?php endif; ?>
            <li><a class="crm-nav-link <?= $isActive('user/ulasan') ?>" href="<?= site_url('user/ulasan') ?>"><i class="mdi mdi-star-outline"></i> <span>Ulasan Pelanggan</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('kontak') ?>" href="<?= site_url('kontak') ?>"><i class="mdi mdi-headset"></i> <span>Hubungi Kami</span></a></li>
            <li><a class="crm-nav-link <?= $isActive('user/dokumentasi') ?>" href="<?= site_url('user/dokumentasi') ?>"><i class="mdi mdi-image-multiple-outline"></i> <span>Dokumentasi UMKM</span></a></li>
            <?php if ($role === 'guest'): ?>
                <li class="crm-nav-section">Akun Member</li>
                <li><a class="crm-nav-link <?= $isActive('login') ?>" href="<?= site_url('login') ?>"><i class="mdi mdi-login"></i> <span>Masuk / Login</span></a></li>
                <li><a class="crm-nav-link <?= $isActive('register') ?>" href="<?= site_url('register') ?>"><i class="mdi mdi-account-plus-outline"></i> <span>Daftar Member</span></a></li>
            <?php endif; ?>
        <?php endif; ?>
    </ul>

    <div class="crm-sidebar-footer">
        <div>Hessa Air Genting, Asahan</div>
        <div><i class="mdi mdi-clock-outline"></i> Buka 11.00 – 21.00 WIB</div>
    </div>
</aside>
