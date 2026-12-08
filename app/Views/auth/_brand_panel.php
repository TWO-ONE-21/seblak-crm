<?php
$panelIcon     = $panelIcon ?? 'mdi-fire';
$panelBadge    = $panelBadge ?? 'Seblak Prasmanan & Mercon';
$panelTitle    = $panelTitle ?? 'Seblak Nyemil Nyempil';
$panelSubtitle = $panelSubtitle ?? 'Pesan seblak prasmanan favoritmu secara online atau kelola pesanan, stok, dan analitik pelanggan CRM.';
$panelFeatures = $panelFeatures ?? [
    ['icon' => 'mdi-fire', 'text' => 'Racik level pedas 1–5 & pilihan Berkuah / Nyemek'],
    ['icon' => 'mdi-silverware-fork-knife', 'text' => 'Topping prasmanan lengkap, ceker & bakso mercon'],
    ['icon' => 'mdi-ticket-percent-outline', 'text' => 'Promo member & lacak pesanan secara langsung'],
];
$foodThumbs = [
    ['src' => 'assets/images/products/ceker-mercon.jpg', 'alt' => 'Ceker Mercon Seblak Nyemil Nyempil'],
    ['src' => 'assets/images/products/bakso-mix-mercon.jpg', 'alt' => 'Bakso Mix Mercon'],
    ['src' => 'assets/images/products/mie-hot.jpg', 'alt' => 'Mie Hot Seblak Nyemil Nyempil'],
];
?>
<section class="login-left" aria-label="Tentang Seblak Nyemil Nyempil">
    <div class="login-brand-pill">
        <span class="login-shield-box" aria-hidden="true">
            <i class="mdi <?= esc($panelIcon) ?>"></i>
        </span>
        <span class="login-brand-tag"><?= esc($panelBadge) ?></span>
    </div>

    <h1><?= esc($panelTitle) ?></h1>
    <p><?= esc($panelSubtitle) ?></p>

    <div class="login-food-strip" aria-label="Contoh Menu Seblak Nyemil Nyempil">
        <?php foreach ($foodThumbs as $thumb): ?>
            <img src="<?= base_url($thumb['src']) ?>" alt="<?= esc($thumb['alt']) ?>" class="login-food-thumb" loading="lazy">
        <?php endforeach; ?>
        <span class="login-food-caption">
            <strong>Hessa Air Genting</strong>
            <small>Buka 11.00 – 21.00 WIB</small>
        </span>
    </div>

    <ul class="login-features">
        <?php foreach ($panelFeatures as $feat): ?>
            <li><i class="mdi <?= esc($feat['icon']) ?>" aria-hidden="true"></i> <?= esc($feat['text']) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
