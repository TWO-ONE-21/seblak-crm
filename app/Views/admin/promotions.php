<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Daftar Kampanye Promo CRM (Referensi Operasional)</h2>
    </div>
    <div tabindex="0" role="region" aria-label="Promo Admin" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Judul</th>
                    <th>Segmen Target</th>
                    <th>Diskon</th>
                    <th>Min. Belanja</th>
                    <th>Berlaku</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($promotions as $pr): ?>
                    <tr>
                        <td><span class="crm-badge primary"><?= esc($pr['code']) ?></span></td>
                        <td><strong><?= esc($pr['title']) ?></strong></td>
                        <td><span class="crm-badge info"><?= esc($segmentLabels[$pr['target_segment']] ?? $pr['target_segment']) ?></span></td>
                        <td><?= $pr['discount_type'] === 'percent' ? (int) $pr['discount_value'] . '%' : rupiah($pr['discount_value']) ?></td>
                        <td><?= rupiah($pr['min_purchase']) ?></td>
                        <td><?= esc(indo_date($pr['start_date'])) ?> – <?= esc(indo_date($pr['end_date'])) ?></td>
                        <td><span class="crm-badge <?= (int) $pr['is_active'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $pr['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
