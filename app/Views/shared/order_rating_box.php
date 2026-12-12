<?php
if (empty($rating) || empty($order) || ($order['status'] ?? '') !== 'completed') {
    return;
}
?>
<section class="crm-card" style="margin-top:1.25rem;" id="order-rating-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title"><i class="mdi mdi-star-circle-outline" style="color:var(--warning);"></i> Rating &amp; Ulasan Pelanggan</h2>
        <span class="crm-badge warning"><?= (int) $rating['rating'] ?> / 5 Bintang</span>
    </div>

    <div style="font-size:1.15rem; color:#f59e0b; margin-bottom:0.3rem;">
        <?php for ($s = 1; $s <= 5; $s++): ?>
            <i class="mdi <?= $s <= (int) $rating['rating'] ? 'mdi-star' : 'mdi-star-outline' ?>" aria-hidden="true"></i>
        <?php endfor; ?>
        <small style="color:var(--text-muted); font-size:0.8rem; margin-left:0.4rem;">
            <?= ! empty($rating['created_at']) ? esc(indo_date($rating['created_at'], true)) : '' ?>
        </small>
    </div>

    <p style="margin:0 0 0.75rem; font-size:0.92rem;"><?= esc($rating['review_text'] ?: 'Pelanggan tidak menulis komentar tambahan.') ?></p>

    <?php if (! empty($rating['admin_reply'])): ?>
        <div style="padding:0.75rem 0.9rem; border-radius:10px; background:var(--bg-subtle); border-left:3px solid var(--brand); margin-bottom:0.85rem;">
            <strong style="font-size:0.83rem; color:var(--brand); display:block; margin-bottom:0.2rem;">
                <i class="mdi mdi-reply"></i> Balasan <?= esc(ucfirst((string) ($rating['replied_role'] ?? 'Admin'))) ?>
                <?= ! empty($rating['replier_name']) ? '(' . esc($rating['replier_name']) . ')' : '' ?>
            </strong>
            <p style="margin:0; font-size:0.88rem;"><?= esc($rating['admin_reply']) ?></p>
        </div>
    <?php endif; ?>

    <form action="<?= site_url($baseRoute . '/ulasan/balas/' . $rating['id']) ?>" method="post" style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
        <?= csrf_field() ?>
        <input type="text"
               name="admin_reply"
               class="crm-input"
               style="flex:1; min-width:240px;"
               value="<?= esc($rating['admin_reply'] ?? '') ?>"
               placeholder="Tulis atau perbarui balasan toko untuk pelanggan ini..."
               required>
        <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">
            <i class="mdi mdi-send-outline"></i> <?= ! empty($rating['admin_reply']) ? 'Update Balasan' : 'Balas Ulasan' ?>
        </button>
    </form>
</section>
