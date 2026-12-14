<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
$kpis      = $dashboard['kpis'];
$lineChart = $dashboard['line_chart'];
$donutChart= $dashboard['donut_chart'];
$recent    = $dashboard['recent_orders'];
$loyaltyLabel = $kpis['retention_rate'] >= 65 ? 'Retensi Tinggi' : ($kpis['retention_rate'] >= 40 ? 'Retensi Sedang' : 'Perlu Retensi');
?>

<div class="crm-card-header" style="margin-bottom: 1rem;">
    <div>
        <span class="crm-badge success"><i class="mdi mdi-store-check-outline"></i> Ringkasan Performa Usaha</span>
    </div>
    <form method="get" action="<?= site_url('owner/dashboard') ?>" style="display:flex; gap:0.5rem; align-items:center;">
        <label for="periode" class="crm-label" style="margin:0;">Filter Periode:</label>
        <select name="periode" id="periode" class="crm-select" style="width:auto;" onchange="this.form.submit()">
            <option value="all" <?= $periode === 'all' ? 'selected' : '' ?>>Semua Periode (6 Bulan)</option>
            <?php foreach ($dashboard['period_options'] as $ym => $lbl): ?>
                <option value="<?= esc($ym) ?>" <?= $periode === $ym ? 'selected' : '' ?>><?= esc($lbl) ?></option>
            <?php endforeach; ?>
        </select>
        <a href="<?= site_url('owner/laporan/cetak') ?>" target="_blank" class="btn-crm btn-crm-primary btn-crm-sm">
            <i class="mdi mdi-printer"></i> Cetak Laporan
        </a>
    </form>
</div>

<section class="kpi-grid" aria-label="8 Indikator Kinerja Utama CRM">
    <article class="kpi-card">
        <div>
            <div class="kpi-label">1. Total Pendapatan</div>
            <div class="kpi-value"><?= rupiah($kpis['total_revenue']) ?></div>
            <div class="kpi-sub">Dari pesanan yang telah selesai</div>
        </div>
        <span class="kpi-icon success" aria-hidden="true"><i class="mdi mdi-cash-multiple"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">2. Member Aktif</div>
            <div class="kpi-value"><?= (int) $kpis['active_members'] ?> Member</div>
            <div class="kpi-sub">Champions: <strong><?= (int) $kpis['champions_count'] ?> orang</strong></div>
        </div>
        <span class="kpi-icon" aria-hidden="true"><i class="mdi mdi-account-group"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">3. Indeks Loyalitas</div>
            <div class="kpi-value"><?= (int) $kpis['retention_rate'] ?>%</div>
            <div class="kpi-sub"><?= esc($loyaltyLabel) ?> (belanja ulang &ge; 2x)</div>
        </div>
        <span class="kpi-icon info" aria-hidden="true"><i class="mdi mdi-shield-star-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">4. Rata-rata CLV &amp; AOV</div>
            <div class="kpi-value"><?= rupiah($kpis['avg_clv']) ?></div>
            <div class="kpi-sub">AOV: <?= rupiah($kpis['aov']) ?> / pesanan</div>
        </div>
        <span class="kpi-icon warning" aria-hidden="true"><i class="mdi mdi-diamond-stone"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">5. Skor Rata-rata RFM</div>
            <div class="kpi-value"><?= number_format((float) $kpis['avg_rfm_score'], 1, ',', '.') ?> / 15,0</div>
            <div class="kpi-sub">Skala gabungan R + F + M</div>
        </div>
        <span class="kpi-icon" aria-hidden="true"><i class="mdi mdi-chart-bell-curve-cumulative"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">6. Total Frekuensi Belanja</div>
            <div class="kpi-value"><?= (int) $kpis['completed_transactions'] ?> Transaksi</div>
            <div class="kpi-sub">Akumulasi selesai diproses</div>
        </div>
        <span class="kpi-icon success" aria-hidden="true"><i class="mdi mdi-shopping-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">7. Total Riwayat Pesanan</div>
            <div class="kpi-value"><?= (int) $kpis['total_invoices'] ?> Pesanan</div>
            <div class="kpi-sub">Seluruh pesanan tercatat</div>
        </div>
        <span class="kpi-icon info" aria-hidden="true"><i class="mdi mdi-receipt-text-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">8. Kampanye CRM Aktif</div>
            <div class="kpi-value"><?= (int) $kpis['active_campaigns'] ?> Program</div>
            <div class="kpi-sub">Promo tersegmentasi berjalan</div>
        </div>
        <span class="kpi-icon warning" aria-hidden="true"><i class="mdi mdi-bullhorn-outline"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">9. Keranjang Belum Checkout</div>
            <div class="kpi-value"><?= (int) ($activeCartCount ?? 0) ?> Pelanggan</div>
            <div class="kpi-sub"><a href="<?= site_url('owner/keranjang') ?>">Pantau Data Keranjang</a></div>
        </div>
        <span class="kpi-icon warning" aria-hidden="true"><i class="mdi mdi-cart-heart"></i></span>
    </article>

    <article class="kpi-card">
        <div>
            <div class="kpi-label">10. Rating Kepuasan CRM</div>
            <div class="kpi-value"><?= number_format((float) ($ratingSummary['avg_rating'] ?? 0), 1, ',', '.') ?> / 5,0</div>
            <div class="kpi-sub"><?= (int) ($ratingSummary['total_reviews'] ?? 0) ?> ulasan pelanggan</div>
        </div>
        <span class="kpi-icon success" aria-hidden="true"><i class="mdi mdi-star-circle-outline"></i></span>
    </article>
</section>

<section class="charts-grid" aria-label="Visualisasi Tren dan Segmen RFM">
    <div class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Grafik Tren Pendapatan &amp; Target Bulanan</h2>
            <a href="<?= site_url('owner/profil') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Atur Target</a>
        </div>
        <div class="chart-box">
            <canvas id="revenueTrendChart"></canvas>
        </div>
    </div>

    <div class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Distribusi Segmen Pelanggan (RFM)</h2>
            <a href="<?= site_url('owner/rfm') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Detail RFM</a>
        </div>
        <div class="chart-box">
            <canvas id="rfmDonutChart"></canvas>
        </div>
    </div>
</section>

<section class="crm-card">
    <div class="crm-card-header">
        <h2 class="crm-card-title">Aktivitas Transaksi Terbaru</h2>
        <a href="<?= site_url('owner/transaksi') ?>" class="btn-crm btn-crm-outline btn-crm-sm">Lihat Semua</a>
    </div>
    <div tabindex="0" role="region" aria-labelledby="recent-orders-caption" class="table-wrapper">
        <table class="crm-table">
            <caption id="recent-orders-caption" style="text-align:left; padding:0.5rem 0.85rem; font-weight:600;">6 Pesanan Terakhir</caption>
            <thead>
                <tr>
                    <th>Faktur</th>
                    <th>Pelanggan</th>
                    <th>Kanal</th>
                    <th>Pemenuhan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $ord): $st = order_status_badge($ord['status']); ?>
                    <tr>
                        <td><a href="<?= site_url('owner/transaksi/' . $ord['id']) ?>"><strong><?= esc($ord['invoice_code']) ?></strong></a></td>
                        <td><?= esc($ord['customer_name'] ?? '-') ?></td>
                        <td><span class="crm-badge secondary"><?= $ord['order_channel'] === 'online' ? 'Online' : 'Kasir' ?></span></td>
                        <td><?= $ord['fulfillment_type'] === 'delivery' ? 'Antar Lokal' : 'Ambil Sendiri' ?></td>
                        <td><strong><?= rupiah($ord['total_amount']) ?></strong></td>
                        <td><span class="crm-badge <?= esc($st['badge']) ?>"><?= esc($st['label']) ?></span></td>
                        <td><?= esc(indo_date($ord['created_at'], true)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?= view('shared/executive_indicators_card', [
    'baseRoute'  => 'owner',
    'indicators' => $indicators ?? [],
]) ?>

<?= view('shared/recent_reviews_card', [
    'baseRoute'     => 'owner',
    'ratingSummary' => $ratingSummary ?? ['avg_rating' => 0, 'total_reviews' => 0],
    'recentReviews' => $recentReviews ?? [],
]) ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var linePayload  = <?= json_encode($lineChart) ?>;
    var donutPayload = <?= json_encode($donutChart) ?>;

    var trendChart = null;
    var rfmChart   = null;

    function getThemeColors() {
        var style = getComputedStyle(document.documentElement);
        return {
            text: style.getPropertyValue('--text-main').trim() || '#0f172a',
            muted: style.getPropertyValue('--text-muted').trim() || '#64748b',
            border: style.getPropertyValue('--border-color').trim() || '#e2e8f0',
            brand: style.getPropertyValue('--brand').trim() || '#5865b5',
        };
    }

    function renderCharts() {
        if (typeof Chart === 'undefined') return;
        var c = getThemeColors();

        var trendCtx = document.getElementById('revenueTrendChart');
        if (trendCtx) {
            if (trendChart) trendChart.destroy();
            trendChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: linePayload.labels,
                    datasets: [
                        {
                            label: 'Pendapatan Aktual (Rp)',
                            data: linePayload.actual,
                            borderColor: c.brand,
                            backgroundColor: 'rgba(88, 101, 181, 0.14)',
                            borderWidth: 3,
                            tension: 0.3,
                            fill: true,
                            pointRadius: 4
                        },
                        {
                            label: 'Target Bulanan (Rp)',
                            data: linePayload.target,
                            borderColor: '#f59e0b',
                            borderDash: [6, 5],
                            borderWidth: 2,
                            tension: 0.2,
                            fill: false,
                            pointRadius: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 400 },
                    plugins: {
                        legend: { labels: { color: c.text } }
                    },
                    scales: {
                        x: { ticks: { color: c.muted }, grid: { color: c.border } },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: c.muted,
                                callback: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); }
                            },
                            grid: { color: c.border }
                        }
                    }
                }
            });
        }

        var donutCtx = document.getElementById('rfmDonutChart');
        if (donutCtx) {
            if (rfmChart) rfmChart.destroy();
            rfmChart = new Chart(donutCtx, {
                type: 'doughnut',
                data: {
                    labels: donutPayload.labels,
                    datasets: [{
                        data: donutPayload.values,
                        backgroundColor: donutPayload.colors,
                        borderWidth: 2,
                        borderColor: getComputedStyle(document.documentElement).getPropertyValue('--bg-surface').trim() || '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 400 },
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: c.text, boxWidth: 12, padding: 12 }
                        }
                    }
                }
            });
        }
    }

    renderCharts();
    window.addEventListener('themechange', renderCharts);
})();
</script>
<?= $this->endSection() ?>
