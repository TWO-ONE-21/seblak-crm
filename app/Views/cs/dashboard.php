<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.2rem; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
    <div>
        <div class="crm-badge primary" style="margin-bottom:0.4rem;">
            <i class="mdi mdi-headset"></i> Panel Kerja CS &amp; Penjualan
        </div>
        <h2 style="margin:0 0 0.25rem; font-size:1.25rem;">Halo, <?= esc(session('user_name') ?? 'CS / Sales') ?>!</h2>
        <p style="margin:0; font-size:0.86rem; color:var(--text-muted);">
            Kelola komunikasi pelanggan, tindak lanjuti prospek penjualan, tangani tiket komplain, dan pantau pesan masuk dari berbagai saluran.
        </p>
    </div>
    <a href="<?= site_url('cs/log-aktivitas') ?>" class="btn-crm btn-crm-primary">
        <i class="mdi mdi-history"></i> Log Aktivitas
    </a>
</div>

<div class="kpi-grid" style="margin-bottom:1.2rem;">
    <div class="kpi-card">
        <div class="kpi-icon info"><i class="mdi mdi-account-group"></i></div>
        <div>
            <div class="kpi-label">Member Aktif</div>
            <div class="kpi-value"><?= (int) $totalCustomers ?> Orang</div>
            <div class="kpi-sub">Database pelanggan terdaftar</div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon warning"><i class="mdi mdi-silverware-fork-knife"></i></div>
        <div>
            <div class="kpi-label">Pesanan Berjalan</div>
            <div class="kpi-value"><?= (int) $pendingOrders ?> Nota</div>
            <div class="kpi-sub">Sedang diproses di dapur / kurir</div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon success"><i class="mdi mdi-lifebuoy"></i></div>
        <div>
            <div class="kpi-label">Komplain Aktif</div>
            <div class="kpi-value"><?= (int) $openComplaints ?> Tiket</div>
            <div class="kpi-sub">Terbuka &amp; dalam penanganan</div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon info"><i class="mdi mdi-forum-outline"></i></div>
        <div>
            <div class="kpi-label">Pesan Masuk</div>
            <div class="kpi-value"><?= (int) $unreadInbox ?> Pesan</div>
            <div class="kpi-sub">Menunggu balasan tim CS</div>
        </div>
    </div>
</div>

<div class="crm-card">
    <div class="crm-card-header">
        <div>
            <h3 class="crm-card-title">Aktivitas CS / Sales Terakhir</h3>
            <p style="margin:0.2rem 0 0; font-size:0.82rem; color:var(--text-muted);">Jejak sesi dan tindak lanjut yang dilakukan tim CS.</p>
        </div>
        <a href="<?= site_url('cs/log-aktivitas') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Lihat Semua</a>
    </div>

    <?php if (empty($recentLogs)): ?>
        <div style="padding:1.5rem; text-align:center; color:var(--text-muted); font-size:0.86rem;">
            Belum ada riwayat aktivitas tim CS yang tercatat.
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLogs as $l): ?>
                        <tr>
                            <td style="white-space:nowrap; font-size:0.82rem; color:var(--text-muted);"><?= esc(indo_date($l['created_at'] ?? null, true)) ?></td>
                            <td><strong><?= esc($l['actor_name']) ?></strong></td>
                            <td style="font-size:0.85rem;"><?= esc($l['description']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
