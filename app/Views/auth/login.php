<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Login Sistem') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/mdi/css/materialdesignicons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/login.css') ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <section class="login-left" aria-label="Informasi Sistem">
            <div class="login-shield-box" aria-hidden="true">
                <i class="mdi mdi-shield-check-outline"></i>
            </div>
            <h1>Welcome Back!</h1>
            <p>
                Selamat datang di sistem informasi kami. Silakan login menggunakan akun Anda untuk mengakses
                seluruh fitur dan layanan aplikasi UMKM Seblak Nyemil Nyempil.
            </p>
            <ul class="login-features">
                <li><i class="mdi mdi-check-circle-outline" aria-hidden="true"></i> Akses sistem dengan mudah</li>
                <li><i class="mdi mdi-lock-outline" aria-hidden="true"></i> Keamanan data terjamin</li>
                <li><i class="mdi mdi-monitor" aria-hidden="true"></i> Tampilan responsif dan modern</li>
            </ul>
        </section>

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
