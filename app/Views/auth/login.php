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
    <title><?= esc($title ?? 'Login Sistem') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/mdi/css/materialdesignicons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/login.css') ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <?= view('auth/_brand_panel', [
            'panelIcon'     => 'mdi-fire',
            'panelBadge'    => 'Seblak Prasmanan & Mercon',
            'panelTitle'    => 'Seblak Nyemil Nyempil',
            'panelSubtitle' => 'Pesan seblak prasmanan, ceker mercon, dan topping favoritmu secara online atau kelola pesanan serta loyalitas pelanggan.',
            'panelFeatures' => [
                ['icon' => 'mdi-fire', 'text' => 'Racik level pedas 1–5 & kuah / nyemek'],
                ['icon' => 'mdi-silverware-fork-knife', 'text' => 'Topping prasmanan, ceker & bakso mercon'],
                ['icon' => 'mdi-truck-delivery-outline', 'text' => 'Lacak pesanan & nikmati promo member'],
            ],
        ]) ?>

        <section class="login-right">
            <h2>Login Account</h2>
            <p class="login-subtitle">Masukkan username dan password Anda.</p>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="login-alert success" role="status">
                    <?= esc(session()->getFlashdata('success')) ?>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="login-alert error" role="alert">
                    <?= esc(session()->getFlashdata('error')) ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('login') ?>" method="post">
                <?= csrf_field() ?>

                <div class="login-field">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="login-input"
                        value="<?= esc(old('username')) ?>"
                        placeholder="Masukkan username"
                        autocomplete="username"
                        spellcheck="false"
                        autocapitalize="off"
                        required
                    >
                </div>

                <div class="login-field">
                    <label for="password">Password</label>
                    <div class="login-input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="login-input has-toggle"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="login-eye-btn"
                            id="toggle-password"
                            aria-label="Tampilkan atau sembunyikan password"
                        >
                            <i class="mdi mdi-eye-outline" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    <i class="mdi mdi-login" aria-hidden="true"></i> LOGIN
                </button>
            </form>

            <div class="login-links">
                Belum punya akun pelanggan? <a href="<?= site_url('register') ?>">Daftar Member</a>
                <span style="margin:0 0.4rem;">&bull;</span>
                <a href="<?= site_url('user/katalog') ?>">Lihat Menu</a>
            </div>

            <div class="login-footer">
                &copy; <?= date('Y') ?> Seblak Nyemil Nyempil CRM. All Rights Reserved.
            </div>
        </section>
    </main>

    <script>
        (function () {
            var btn = document.getElementById('toggle-password');
            var input = document.getElementById('password');
            if (btn && input) {
                btn.addEventListener('click', function () {
                    var isPwd = input.type === 'password';
                    input.type = isPwd ? 'text' : 'password';
                    var icon = btn.querySelector('i');
                    if (icon) {
                        icon.className = isPwd ? 'mdi mdi-eye-off-outline' : 'mdi mdi-eye-outline';
                    }
                });
            }
        })();
    </script>
</body>
</html>
