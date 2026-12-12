<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Daftar Pelanggan Member &amp; Status Loyalitas</h2>
        <span class="crm-badge primary"><?= count($customers) ?> Member Terdaftar</span>
    </div>
    <div tabindex="0" role="region" aria-label="Daftar Pelanggan" class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Kontak &amp; Alamat</th>
                    <th>Transaksi Selesai</th>
                    <th>Akumulasi Belanja</th>
                    <th>Skor RFM</th>
                    <th>Segmen</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('owner/pelanggan/' . $c['id']) ?>"><strong><?= esc($c['name']) ?></strong></a><br>
                            <small style="color:var(--text-muted);">@<?= esc($c['username']) ?> &bull; <?= esc($c['email']) ?></small>
                        </td>
                        <td>
                            <?= esc($c['phone'] ?: '-') ?><br>
                            <small style="color:var(--text-muted);"><?= esc($c['address'] ?: '-') ?></small>
                        </td>
                        <td><?= (int) $c['frequency'] ?> transaksi</td>
                        <td><strong><?= rupiah($c['monetary']) ?></strong></td>
                        <td><?= (int) $c['total_score'] ?> / 15</td>
                        <td><span class="crm-badge <?= esc($c['segment_badge']) ?>"><?= esc($c['segment_label']) ?></span></td>
                        <td><a href="<?= site_url('owner/pelanggan/' . $c['id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
