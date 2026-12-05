<?php
$role = (string) (session('user_role') ?? 'customer');
$roleLabel = match ($role) {
    'owner' => 'Owner',
    'admin' => 'Admin',
    default => 'Member',
};
?>
<header class="crm-navbar">
    <div class="crm-nav-left">
        <button type="button" class="crm-menu-btn" id="mobile-menu-btn" aria-label="Buka menu navigasi">
            <i class="mdi mdi-menu" aria-hidden="true"></i>
        </button>
        <h1 class="crm-page-title"><?= esc($pageTitle ?? 'Seblak Nyemil Nyempil CRM') ?></h1>
    </div>

    <div class="crm-nav-right">
        <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" id="theme-toggle-btn" aria-label="Switch color theme">
            <i class="mdi mdi-weather-night" aria-hidden="true"></i>
            <span class="theme-label">Dark</span>
        </button>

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
    </div>
</header>
