<?php
$isLoggedIn = (bool) session('is_logged_in');
$role       = $isLoggedIn ? (string) (session('user_role') ?? 'customer') : 'guest';
$roleLabel  = match ($role) {
    'owner' => 'Owner',
    'admin' => 'Admin',
    'cs'    => 'CS / Sales',
    default => 'Member',
};

$showCart    = in_array($role, ['customer', 'guest'], true);
$cartSummary = ['items' => [], 'count' => 0, 'subtotal' => 0];
if ($showCart) {
    if (! function_exists('cart_summary')) {
        helper('crm');
    }
    $cartSummary = cart_summary();
}
$cartCountText = $cartSummary['count'] > 99 ? '99+' : (string) $cartSummary['count'];
?>
<header class="crm-navbar">
    <div class="crm-nav-left">
        <button type="button" class="crm-menu-btn" id="mobile-menu-btn" aria-label="Buka menu navigasi">
            <i class="mdi mdi-menu" aria-hidden="true"></i>
        </button>
        <h1 class="crm-page-title"><?= esc($pageTitle ?? 'Seblak Nyemil Nyempil CRM') ?></h1>
    </div>

    <div class="crm-nav-right">
        <?php if ($showCart): ?>
            <div class="nav-cart-wrap"
                 id="nav-cart-wrap"
                 data-cart-add-url="<?= site_url('user/keranjang/tambah') ?>"
                 data-cart-update-url="<?= site_url('user/keranjang/update') ?>"
                 data-cart-remove-url="<?= site_url('user/keranjang/hapus') ?>"
                 data-cart-clear-url="<?= site_url('user/keranjang/kosongkan') ?>"
                 data-checkout-url="<?= site_url('user/checkout') ?>"
                 data-catalog-url="<?= site_url('user/katalog') ?>">
                <button type="button"
                        class="nav-cart-btn"
                        id="nav-cart-btn"
                        aria-expanded="false"
                        aria-controls="nav-cart-popover"
                        aria-label="Buka keranjang belanja"
                        title="Keranjang Belanja">
                    <span class="nav-cart-icon-box">
                        <i class="mdi mdi-cart-outline" aria-hidden="true"></i>
                        <span class="nav-cart-badge<?= $cartSummary['count'] > 0 ? '' : ' is-hidden' ?>" id="nav-cart-badge"><?= esc($cartCountText) ?></span>
                    </span>
                    <span class="nav-cart-label">Keranjang</span>
                </button>

                <div class="nav-cart-popover" id="nav-cart-popover" role="region" aria-label="Keranjang Belanja" hidden>
                    <div class="nav-cart-head">
                        <div class="nav-cart-head-title">
                            <i class="mdi mdi-cart-outline" aria-hidden="true"></i>
                            <span>Keranjang Saya</span>
                            <span class="nav-cart-head-count">(<span id="nav-cart-head-count"><?= (int) $cartSummary['count'] ?></span>)</span>
                        </div>
                        <button type="button"
                                class="nav-cart-clear-btn<?= empty($cartSummary['items']) ? ' is-hidden' : '' ?>"
                                id="nav-cart-clear-btn">
                            Kosongkan
                        </button>
                    </div>

                    <div class="nav-cart-body" id="nav-cart-body">
                        <?php if (empty($cartSummary['items'])): ?>
                            <div class="nav-cart-empty">
                                <i class="mdi mdi-cart-off" aria-hidden="true"></i>
                                <p>Keranjang belanjamu masih kosong.</p>
                                <a href="<?= site_url('user/katalog') ?>" class="btn-crm btn-crm-primary btn-crm-sm">Belanja Sekarang</a>
                            </div>
                        <?php else: ?>
                            <div class="nav-cart-list">
                                <?php foreach ($cartSummary['items'] as $cItem): ?>
                                    <div class="nav-cart-item" data-cart-key="<?= esc($cItem['key']) ?>">
                                        <img src="<?= esc($cItem['image_url']) ?>" alt="<?= esc($cItem['name']) ?>" class="nav-cart-thumb">
                                        <div class="nav-cart-item-info">
                                            <div class="nav-cart-item-name"><?= esc($cItem['name']) ?></div>
                                            <?php if ($cItem['notes'] !== ''): ?>
                                                <div class="nav-cart-item-notes"><?= esc($cItem['notes']) ?></div>
                                            <?php endif; ?>
                                            <div class="nav-cart-item-meta">
                                                <span class="nav-cart-item-price"><?= rupiah($cItem['line_subtotal']) ?></span>
                                                <div class="nav-cart-stepper">
                                                    <button type="button" class="nav-cart-step-btn" data-cart-action="dec" data-key="<?= esc($cItem['key']) ?>" data-qty="<?= (int) $cItem['qty'] ?>" aria-label="Kurangi jumlah <?= esc($cItem['name']) ?>">&minus;</button>
                                                    <span class="nav-cart-step-qty"><?= (int) $cItem['qty'] ?></span>
                                                    <button type="button" class="nav-cart-step-btn" data-cart-action="inc" data-key="<?= esc($cItem['key']) ?>" data-qty="<?= (int) $cItem['qty'] ?>" aria-label="Tambah jumlah <?= esc($cItem['name']) ?>">+</button>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="nav-cart-remove-btn" data-cart-action="remove" data-key="<?= esc($cItem['key']) ?>" aria-label="Hapus <?= esc($cItem['name']) ?>" title="Hapus item">
                                            <i class="mdi mdi-trash-can-outline" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="nav-cart-foot<?= empty($cartSummary['items']) ? ' is-hidden' : '' ?>" id="nav-cart-foot">
                        <div class="nav-cart-subtotal-row">
                            <span>Subtotal</span>
                            <strong id="nav-cart-subtotal"><?= rupiah($cartSummary['subtotal']) ?></strong>
                        </div>
                        <a href="<?= site_url('user/checkout') ?>" class="btn-crm btn-crm-primary nav-cart-checkout-btn">
                            <span><?= $isLoggedIn ? 'Checkout Sekarang' : 'Login &amp; Checkout' ?></span>
                            <span>(<span id="nav-cart-cta-count"><?= (int) $cartSummary['count'] ?></span>)</span>
                        </a>
                    </div>
                </div>
            </div>
            <div class="cart-toast" id="crm-cart-toast" role="status" aria-live="polite" hidden></div>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
            <div class="nav-notif-wrap"
                 id="nav-notif-wrap"
                 data-user-key="<?= esc($role . '_' . (int) session('user_id')) ?>"
                 data-poll-url="<?= site_url('notif/poll') ?>"
                 data-read-base="<?= site_url('notif/baca') ?>"
                 data-read-all-url="<?= site_url('notif/baca-semua') ?>">
                <button type="button"
                        class="nav-notif-btn"
                        id="nav-notif-btn"
                        aria-expanded="false"
                        aria-controls="nav-notif-popover"
                        aria-label="Buka notifikasi"
                        title="Notifikasi">
                    <span class="nav-cart-icon-box">
                        <i class="mdi mdi-bell-outline" aria-hidden="true"></i>
                        <span class="nav-cart-badge is-hidden" id="nav-notif-badge">0</span>
                    </span>
                </button>
                <div class="nav-notif-popover" id="nav-notif-popover" role="region" aria-label="Daftar Notifikasi" hidden>
                    <div class="nav-cart-head">
                        <div class="nav-cart-head-title">
                            <i class="mdi mdi-bell-ring-outline" aria-hidden="true"></i>
                            <span>Notifikasi</span>
                        </div>
                        <button type="button" class="nav-cart-clear-btn is-hidden" id="nav-notif-read-all">
                            Tandai Dibaca
                        </button>
                    </div>
                    <div class="nav-notif-body" id="nav-notif-body">
                        <div class="nav-notif-empty">Belum ada notifikasi baru.</div>
                    </div>
                </div>
            </div>
            <div class="crm-notif-toast" id="crm-notif-toast" role="status" aria-live="polite" hidden></div>
        <?php endif; ?>

        <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" id="theme-toggle-btn" aria-label="Switch color theme">
            <i class="mdi mdi-weather-night" aria-hidden="true"></i>
            <span class="theme-label">Dark</span>
        </button>

        <?php if ($isLoggedIn): ?>
            <a href="<?= site_url($role === 'customer' ? 'user/profil' : 'akun') ?>" class="crm-user-pill" title="Pengaturan akun dan profil">
                <i class="mdi mdi-account-circle-outline" aria-hidden="true"></i>
                <span class="user-name-text"><?= esc(session('user_name') ?? 'Pengguna') ?></span>
                <span class="crm-role-tag"><?= esc($roleLabel) ?></span>
                <i class="mdi mdi-pencil-outline" aria-hidden="true" style="font-size:0.85rem; opacity:0.75;"></i>
            </a>

            <a href="<?= site_url('logout') ?>" class="btn-crm btn-crm-outline btn-crm-sm" title="Keluar dari sistem">
                <i class="mdi mdi-logout" aria-hidden="true"></i>
                <span class="user-name-text">Keluar</span>
            </a>
        <?php else: ?>
            <a href="<?= site_url('login') ?>" class="btn-crm btn-crm-primary btn-crm-sm" title="Masuk ke akun">
                <i class="mdi mdi-login" aria-hidden="true"></i>
                <span>Masuk</span>
            </a>

            <a href="<?= site_url('register') ?>" class="btn-crm btn-crm-outline btn-crm-sm" title="Daftar akun member baru">
                <i class="mdi mdi-account-plus-outline" aria-hidden="true"></i>
                <span class="user-name-text">Daftar</span>
            </a>
        <?php endif; ?>
    </div>
</header>
