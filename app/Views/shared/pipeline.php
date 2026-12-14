<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.2rem; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
    <div>
        <h2 class="crm-card-title">Sales Pipeline Pelanggan (Prospek &rarr; Negosiasi &rarr; Deal &rarr; Loyal)</h2>
        <p style="margin:0.2rem 0 0; font-size:0.84rem; color:var(--text-muted);">
            Pantau posisi setiap pelanggan di alur penjualan dan pindahkan tahap secara langsung atau otomatis saat pesanan masuk &amp; selesai.
        </p>
    </div>
    <form method="get" action="<?= site_url($baseRoute . '/pipeline') ?>" style="display:flex; gap:0.5rem; align-items:center;">
        <input type="text" name="q" value="<?= esc($q ?? '') ?>" placeholder="Cari nama atau nomor HP..." class="crm-input" style="width:220px; padding:0.45rem 0.75rem;">
        <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-magnify"></i> Filter</button>
        <?php if (! empty($q)): ?>
            <a href="<?= site_url($baseRoute . '/pipeline') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:1rem; align-items:start;">
    <?php foreach ($columns as $stageKey => $col):
        $meta = $col['meta'];
    ?>
        <div class="crm-card" style="padding:1rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; padding-bottom:0.65rem; border-bottom:1px solid var(--border-color); margin-bottom:0.85rem;">
                <div>
                    <span class="crm-badge <?= esc($meta['badge']) ?>"><?= esc($meta['label']) ?></span>
                    <div style="font-size:0.74rem; color:var(--text-muted); margin-top:4px;"><?= esc($meta['desc']) ?></div>
                </div>
                <div style="text-align:right;">
                    <strong style="font-size:1.05rem;"><?= count($col['items']) ?></strong>
                    <div style="font-size:0.72rem; color:var(--text-muted);"><?= rupiah($col['total_monetary']) ?></div>
                </div>
            </div>

            <?php if (empty($col['items'])): ?>
                <div style="padding:1.25rem 0.5rem; text-align:center; font-size:0.8rem; color:var(--text-muted); border:1px dashed var(--border-color); border-radius:10px;">
                    Belum ada pelanggan di tahap ini.
                </div>
            <?php else: ?>
                <div style="display:grid; gap:0.65rem; max-height:540px; overflow-y:auto;">
                    <?php foreach ($col['items'] as $item):
                        $catBadge = customer_category_badge($item['customer_category'] ?? 'Baru');
                    ?>
                        <div style="padding:0.75rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle); font-size:0.82rem;">
                            <div style="display:flex; justify-content:space-between; align-items:start; gap:0.5rem;">
                                <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $item['id']) ?>"><strong><?= esc($item['name']) ?></strong></a>
                                <span class="crm-badge <?= esc($catBadge['badge']) ?>" style="font-size:0.68rem;"><?= esc($catBadge['label']) ?></span>
                            </div>
                            <div style="font-size:0.75rem; color:var(--text-muted); margin:0.2rem 0 0.4rem;">
                                <?= (int) $item['frequency'] ?>x pesan &bull; <?= rupiah($item['monetary']) ?>
                            </div>
                            <?php if (! empty($item['pipeline_notes'])): ?>
                                <div style="font-size:0.74rem; color:var(--text-main); padding:0.35rem 0.5rem; border-radius:6px; background:var(--bg-surface); margin-bottom:0.45rem;">
                                    <?= esc($item['pipeline_notes']) ?>
                                </div>
                            <?php endif; ?>
                            <form action="<?= site_url($baseRoute . '/pipeline/pindah/' . (int) $item['id']) ?>" method="post" style="display:flex; gap:0.35rem; margin:0;">
                                <?= csrf_field() ?>
                                <select name="pipeline_stage" class="crm-select" style="padding:0.28rem 0.45rem; font-size:0.75rem; flex:1;">
                                    <?php foreach (['prospek' => 'Prospek', 'negosiasi' => 'Negosiasi', 'deal' => 'Deal', 'loyal' => 'Loyal'] as $sk => $sl): ?>
                                        <option value="<?= esc($sk) ?>" <?= $stageKey === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm" style="padding:0.28rem 0.55rem; font-size:0.74rem;">Pindah</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
