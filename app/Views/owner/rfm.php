<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="split-2" style="margin-bottom: 1.25rem;">
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Aturan Penilaian Skor RFM (Skala 1–5)</h2>
            <a href="<?= site_url('owner/profil') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Ubah Batas</a>
        </div>
        <div tabindex="0" role="region" aria-label="Matriks Skoring RFM" class="table-wrapper">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Skor</th>
                        <th>Recency (Jeda)</th>
                        <th>Frequency (Transaksi)</th>
                        <th>Monetary (Akumulasi)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td><strong>5</strong></td><td>&le; <?= (int) $rfmConfig['recency']['s5'] ?> hari</td><td>&ge; <?= (int) $rfmConfig['frequency']['s5'] ?>x</td><td>&ge; <?= rupiah($rfmConfig['monetary']['s5']) ?></td></tr>
                    <tr><td><strong>4</strong></td><td><?= (int) $rfmConfig['recency']['s5'] + 1 ?>–<?= (int) $rfmConfig['recency']['s4'] ?> hari</td><td><?= (int) $rfmConfig['frequency']['s4'] ?>–<?= (int) $rfmConfig['frequency']['s5'] - 1 ?>x</td><td><?= rupiah($rfmConfig['monetary']['s4']) ?>+</td></tr>
                    <tr><td><strong>3</strong></td><td><?= (int) $rfmConfig['recency']['s4'] + 1 ?>–<?= (int) $rfmConfig['recency']['s3'] ?> hari</td><td><?= (int) $rfmConfig['frequency']['s3'] ?>–<?= (int) $rfmConfig['frequency']['s4'] - 1 ?>x</td><td><?= rupiah($rfmConfig['monetary']['s3']) ?>+</td></tr>
                    <tr><td><strong>2</strong></td><td><?= (int) $rfmConfig['recency']['s3'] + 1 ?>–<?= (int) $rfmConfig['recency']['s2'] ?> hari</td><td><?= (int) $rfmConfig['frequency']['s2'] ?>x</td><td><?= rupiah($rfmConfig['monetary']['s2']) ?>+</td></tr>
                    <tr><td><strong>1</strong></td><td>&gt; <?= (int) $rfmConfig['recency']['s2'] ?> hari</td><td>1x</td><td>&lt; <?= rupiah($rfmConfig['monetary']['s2']) ?></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Klasifikasi 5 Segmen &amp; Aksi Kampanye</h2>
        </div>
        <div tabindex="0" role="region" aria-label="Klasifikasi Segmen RFM" class="table-wrapper">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Segmen</th>
                        <th>Skor</th>
                        <th>Rekomendasi Aksi CRM</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($segments as $seg): ?>
                        <tr>
                            <td><span class="crm-badge <?= esc($seg['badge']) ?>"><?= esc($seg['label']) ?></span></td>
                            <td><strong><?= esc($seg['range']) ?></strong></td>
                            <td><?= esc($seg['action']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Rincian Skor RFM Pelanggan</h2>
        <div class="chip-row">
            <a href="<?= site_url('owner/rfm?segmen=all') ?>" class="chip <?= $segmen === 'all' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($segments as $key => $seg): ?>
                <a href="<?= site_url('owner/rfm?segmen=' . $key) ?>" class="chip <?= $segmen === $key ? 'active' : '' ?>"><?= esc($seg['label']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div tabindex="0" role="region" aria-label="Tabel Skor RFM Pelanggan" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Nama Member</th>
                    <th>Terakhir Belanja</th>
                    <th>Recency (R)</th>
                    <th>Frequency (F)</th>
                    <th>Monetary (M)</th>
                    <th>Skor R-F-M</th>
                    <th>Total Skor</th>
                    <th>Segmen Loyalitas</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="9">Belum ada pelanggan pada segmen ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <strong><?= esc($c['name']) ?></strong><br>
                                <small style="color:var(--text-muted);">@<?= esc($c['username']) ?></small>
                            </td>
                            <td><?= $c['recency_days'] !== null ? $c['recency_days'] . ' hari lalu' : 'Belum ada' ?></td>
                            <td><span class="crm-badge secondary">R = <?= (int) $c['r_score'] ?></span></td>
                            <td><?= (int) $c['frequency'] ?>x <span class="crm-badge secondary">F = <?= (int) $c['f_score'] ?></span></td>
                            <td><?= rupiah($c['monetary']) ?> <span class="crm-badge secondary">M = <?= (int) $c['m_score'] ?></span></td>
                            <td><strong><?= (int) $c['r_score'] ?>-<?= (int) $c['f_score'] ?>-<?= (int) $c['m_score'] ?></strong></td>
                            <td><strong><?= (int) $c['total_score'] ?> / 15</strong></td>
                            <td><span class="crm-badge <?= esc($c['segment_badge']) ?>"><?= esc($c['segment_label']) ?></span></td>
                            <td><a href="<?= site_url('owner/pelanggan/' . $c['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Riwayat</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
