<?php
if (! function_exists('asset_url')) {
    helper('crm');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Daftar Member') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/mdi/css/materialdesignicons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/login.css') ?>">
</head>
<body class="login-page">
    <main class="login-card register-card">
        <?= view('auth/_brand_panel', [
            'panelIcon'     => 'mdi-account-plus-outline',
            'panelBadge'    => 'Member Seblak Nyemil Nyempil',
            'panelTitle'    => 'Gabung Member!',
            'panelSubtitle' => 'Daftar akun pelanggan Seblak Nyemil Nyempil untuk racik seblak prasmanan secara daring dan kumpulkan poin loyalitas.',
            'panelFeatures' => [
                ['icon' => 'mdi-check-circle-outline', 'text' => 'Racik level pedas 1–5 & kuah / nyemek'],
                ['icon' => 'mdi-ticket-percent-outline', 'text' => 'Voucher diskon segmen loyalitas RFM'],
                ['icon' => 'mdi-truck-delivery-outline', 'text' => 'Lacak status pesanan secara langsung'],
            ],
        ]) ?>

        <section class="login-right">
            <h2>Registrasi Member</h2>
            <p class="login-subtitle">Lengkapi data akun pelanggan baru.</p>

            <?php $errors = session()->getFlashdata('errors'); ?>
            <?php if (! empty($errors) && is_array($errors)): ?>
                <div class="login-alert error" role="alert">
                    <?php foreach ($errors as $err): ?>
                        <div><?= esc($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('register') ?>" method="post">
                <?= csrf_field() ?>

                <div class="grid-2">
                    <div class="login-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="login-input" value="<?= esc(old('username')) ?>" placeholder="Contoh: gitsa24" autocomplete="username" spellcheck="false" required>
                    </div>
                    <div class="login-field">
                        <label for="name">Nama Lengkap</label>
                        <input type="text" id="name" name="name" class="login-input" value="<?= esc(old('name')) ?>" placeholder="Nama lengkap Anda" autocomplete="name" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="login-field">
                        <label for="phone">No. WhatsApp</label>
                        <input type="tel" id="phone" name="phone" class="login-input" value="<?= esc(old('phone')) ?>" placeholder="0812..." autocomplete="tel" required>
                    </div>
                    <div class="login-field">
                        <label for="birth_date">Tanggal Lahir (Opsional — Bonus Ultah)</label>
                        <input type="date" id="birth_date" name="birth_date" class="login-input" value="<?= esc(old('birth_date')) ?>">
                    </div>
                </div>

                <div class="login-field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="login-input" value="<?= esc(old('email')) ?>" placeholder="email@contoh.com" autocomplete="email" required>
                </div>

                <div class="login-field">
                    <label for="address">Alamat Pengiriman (Hessa / Asahan)</label>
                    <input type="text" id="address" name="address" class="login-input" value="<?= esc(old('address')) ?>" placeholder="Alamat lengkap untuk antar lokal" autocomplete="street-address" required>
                </div>

                <div class="login-field">
                    <label for="password">Password (min. 6 karakter)</label>
                    <input type="password" id="password" name="password" class="login-input" placeholder="Buat password" autocomplete="new-password" required>
                </div>

                <button type="submit" class="login-btn">
                    <i class="mdi mdi-account-check-outline" aria-hidden="true"></i> DAFTAR SEKARANG
                </button>
            </form>

            <div class="login-links">
                Sudah punya akun? <a href="<?= site_url('login') ?>">Login di sini</a>
                <span style="margin:0 0.4rem;">&bull;</span>
                <a href="<?= site_url('user/katalog') ?>">Lihat Menu</a>
            </div>
        </section>
    </main>
</body>
</html>
