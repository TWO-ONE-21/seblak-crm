<?php
$isLoggedIn = (bool) session('is_logged_in');
$role       = $isLoggedIn ? (string) (session('user_role') ?? 'customer') : 'customer';
if (! function_exists('asset_url')) {
    helper('crm');
}
?>
<!DOCTYPE html>
<html lang="id" data-role="<?= esc($role) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script>
        try {
            var s = localStorage.getItem('color-scheme');
            if (s === 'light' || s === 'dark') {
                document.querySelector('meta[name="color-scheme"]').content = s;
                document.documentElement.dataset.theme = s;
            }
        } catch (e) {}
    </script>
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <meta name="csrf-header" content="<?= esc(csrf_header()) ?>">
    <title><?= esc($title ?? 'Seblak Nyemil Nyempil CRM') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/mdi/css/materialdesignicons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/crm-theme.css') ?>">
</head>
<body>
    <div class="crm-shell">
        <?= $this->include('layout/sidebar') ?>
        <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

        <div class="crm-main">
            <?= $this->include('layout/navbar') ?>

            <main class="crm-content">
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="crm-alert success" role="status">
                        <i class="mdi mdi-check-circle-outline" aria-hidden="true"></i>
                        <span><?= esc(session()->getFlashdata('success')) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="crm-alert error" role="alert">
                        <i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i>
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('info')): ?>
                    <div class="crm-alert info" role="status">
                        <i class="mdi mdi-information-outline" aria-hidden="true"></i>
                        <span><?= esc(session()->getFlashdata('info')) ?></span>
                    </div>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>
            </main>

            <?= $this->include('layout/footer') ?>
        </div>
    </div>

    <dialog id="imageLightbox" class="crm-lightbox" closedby="any" aria-labelledby="lightboxCaption">
        <div class="lightbox-head">
            <h2 id="lightboxCaption">Pratinjau Foto</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" style="color:#f8fafc; border-color:rgba(255,255,255,0.25);" onclick="closeCrmDialog('imageLightbox')">Tutup</button>
        </div>
        <div class="lightbox-body">
            <img id="lightboxImg" src="" alt="">
        </div>
    </dialog>

    <script src="<?= base_url('assets/vendor/chart.umd.js') ?>"></script>
    <script src="<?= asset_url('assets/js/crm-theme.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
