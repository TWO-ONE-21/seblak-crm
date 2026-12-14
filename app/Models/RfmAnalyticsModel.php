<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

class RfmAnalyticsModel
{
    protected BaseConnection $db;

    public const SEGMENTS = [
        'champions' => [
            'key'    => 'champions',
            'label'  => 'Champions',
            'range'  => '13–15',
            'badge'  => 'success',
            'color'  => '#10b981',
            'desc'   => 'Baru berbelanja, sangat sering memesan, dan nilai belanja tinggi.',
            'action' => 'Pemberian promo eksklusif, potongan prioritas, dan akses awal varian menu baru.',
        ],
        'loyal' => [
            'key'    => 'loyal',
            'label'  => 'Loyal Customers',
            'range'  => '10–12',
            'badge'  => 'primary',
            'color'  => '#5865b5',
            'desc'   => 'Rutin melakukan pembelian ulang dengan nilai transaksi stabil.',
            'action' => 'Penawaran paket hemat (bundling) seblak dan chicken roll untuk menjaga AOV.',
        ],
        'potential' => [
            'key'    => 'potential',
            'label'  => 'Potential Loyalist',
            'range'  => '7–9',
            'badge'  => 'info',
            'color'  => '#0ea5e9',
            'desc'   => 'Pelanggan baru atau menengah dengan potensi menjadi pelanggan tetap.',
            'action' => 'Kode voucher diskon transaksi berikutnya guna membangun kebiasaan pesan ulang.',
        ],
        'at_risk' => [
            'key'    => 'at_risk',
            'label'  => 'At Risk',
            'range'  => '5–6',
            'badge'  => 'warning',
            'color'  => '#f59e0b',
            'desc'   => 'Pernah aktif berbelanja tetapi sudah cukup lama tidak memesan kembali.',
            'action' => 'Promo penarikan kembali (win-back discount) berbatas waktu singkat.',
        ],
        'lost' => [
            'key'    => 'lost',
            'label'  => 'Lost / Hibernating',
            'range'  => '3–4',
            'badge'  => 'danger',
            'color'  => '#ef4444',
            'desc'   => 'Jeda transaksi sangat lama dengan frekuensi dan nilai belanja minimal.',
            'action' => 'Kampanye reaktivasi berkala berbiaya rendah pada momen promo umum.',
        ],
    ];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function scoreRecency(?int $days, array $config = []): int
    {
        if ($days === null) {
            return 1;
        }
        $r = $config['recency'] ?? StoreProfileModel::defaultRfmConfig()['recency'];
        if ($days <= (int) ($r['s5'] ?? 7)) {
            return 5;
        }
        if ($days <= (int) ($r['s4'] ?? 14)) {
            return 4;
        }
        if ($days <= (int) ($r['s3'] ?? 30)) {
            return 3;
        }
        if ($days <= (int) ($r['s2'] ?? 60)) {
            return 2;
        }
        return 1;
    }

    public static function scoreFrequency(int $count, array $config = []): int
    {
        $f = $config['frequency'] ?? StoreProfileModel::defaultRfmConfig()['frequency'];
        if ($count >= (int) ($f['s5'] ?? 10)) {
            return 5;
        }
        if ($count >= (int) ($f['s4'] ?? 6)) {
            return 4;
        }
        if ($count >= (int) ($f['s3'] ?? 3)) {
            return 3;
        }
        if ($count >= (int) ($f['s2'] ?? 2)) {
            return 2;
        }
        return 1;
    }

    public static function scoreMonetary(int $total, array $config = []): int
    {
        $m = $config['monetary'] ?? StoreProfileModel::defaultRfmConfig()['monetary'];
        if ($total >= (int) ($m['s5'] ?? 250000)) {
            return 5;
        }
        if ($total >= (int) ($m['s4'] ?? 150000)) {
            return 4;
        }
        if ($total >= (int) ($m['s3'] ?? 75000)) {
            return 3;
        }
        if ($total >= (int) ($m['s2'] ?? 30000)) {
            return 2;
        }
        return 1;
    }

    public static function classifySegment(int $totalScore, int $frequency = 1): array
    {
        if ($frequency <= 0) {
            return [
                'key'    => 'new',
                'label'  => 'Member Baru (Belum Transaksi)',
                'range'  => '0',
                'badge'  => 'secondary',
                'color'  => '#64748b',
                'desc'   => 'Akun member baru yang belum memiliki transaksi selesai.',
                'action' => 'Berikan promo sambutan umum agar segera melakukan transaksi pertama.',
            ];
        }

        if ($totalScore >= 13) {
            return self::SEGMENTS['champions'];
        }
        if ($totalScore >= 10) {
            return self::SEGMENTS['loyal'];
        }
        if ($totalScore >= 7) {
            return self::SEGMENTS['potential'];
        }
        if ($totalScore >= 5) {
            return self::SEGMENTS['at_risk'];
        }
        return self::SEGMENTS['lost'];
    }

    public function getCustomerRfmList(?string $segmentFilter = null): array
    {
        $config = (new StoreProfileModel())->getRfmConfig();
        $today  = date('Y-m-d');

        $rows = $this->db->table('users u')
            ->select("u.id, u.username, u.name, u.email, u.phone, u.address, u.birth_date, u.customer_category, u.pipeline_stage, u.pipeline_notes, u.is_active, u.created_at,
                COUNT(o.id) AS frequency,
                COALESCE(SUM(o.total_amount), 0) AS monetary,
                MAX(o.created_at) AS last_order_at,
                DATEDIFF('{$today}', DATE(MAX(o.created_at))) AS recency_days")
            ->join('orders o', "o.user_id = u.id AND o.status = 'completed'", 'left')
            ->where('u.role', 'customer')
            ->groupBy('u.id')
            ->orderBy('monetary', 'DESC')
            ->get()
            ->getResultArray();

        $result = [];
        foreach ($rows as $row) {
            $freq        = (int) $row['frequency'];
            $monetary    = (int) $row['monetary'];
            $recencyDays = $row['recency_days'] !== null ? max(0, (int) $row['recency_days']) : null;

            if ($freq > 0) {
                $rScore = self::scoreRecency($recencyDays, $config);
                $fScore = self::scoreFrequency($freq, $config);
                $mScore = self::scoreMonetary($monetary, $config);
                $total  = $rScore + $fScore + $mScore;
            } else {
                $rScore = 0;
                $fScore = 0;
                $mScore = 0;
                $total  = 0;
            }

            $segment = self::classifySegment($total, $freq);
            if ($segmentFilter && $segmentFilter !== 'all' && $segment['key'] !== $segmentFilter) {
                continue;
            }

            $result[] = [
                'id'                => (int) $row['id'],
                'username'          => $row['username'],
                'name'              => $row['name'],
                'email'             => $row['email'],
                'phone'             => $row['phone'],
                'address'           => $row['address'],
                'birth_date'        => $row['birth_date'] ?? null,
                'customer_category' => $row['customer_category'] ?: 'Baru',
                'pipeline_stage'    => $row['pipeline_stage'] ?: 'prospek',
                'pipeline_notes'    => $row['pipeline_notes'] ?? '',
                'is_active'         => (int) ($row['is_active'] ?? 1),
                'created_at'        => $row['created_at'],
                'recency_days'      => $recencyDays,
                'frequency'         => $freq,
                'monetary'          => $monetary,
                'last_order_at'     => $row['last_order_at'],
                'r_score'           => $rScore,
                'f_score'           => $fScore,
                'm_score'           => $mScore,
                'total_score'       => $total,
                'segment_key'       => $segment['key'],
                'segment_label'     => $segment['label'],
                'segment_badge'     => $segment['badge'],
                'segment_color'     => $segment['color'],
                'segment_action'    => $segment['action'],
            ];
        }

        usort($result, static fn ($a, $b) => $b['total_score'] <=> $a['total_score'] ?: $b['monetary'] <=> $a['monetary']);
        return $result;
    }

    public function getCustomerRfmByUserId(int $userId): array
    {
        foreach ($this->getCustomerRfmList() as $item) {
            if ($item['id'] === $userId) {
                return $item;
            }
        }

        $fallback = self::classifySegment(0, 0);
        $userRow  = (new UserModel())->find($userId);
        return [
            'id'                => $userId,
            'customer_category' => $userRow['customer_category'] ?? 'Baru',
            'pipeline_stage'    => $userRow['pipeline_stage'] ?? 'prospek',
            'pipeline_notes'    => $userRow['pipeline_notes'] ?? '',
            'birth_date'        => $userRow['birth_date'] ?? null,
            'recency_days'      => null,
            'frequency'         => 0,
            'monetary'          => 0,
            'r_score'           => 0,
            'f_score'           => 0,
            'm_score'           => 0,
            'total_score'       => 0,
            'segment_key'       => $fallback['key'],
            'segment_label'     => $fallback['label'],
            'segment_badge'     => $fallback['badge'],
            'segment_action'    => $fallback['action'],
        ];
    }

    public static function deriveCategoryAndPipeline(int $freq, int $monetary, int $totalScore): array
    {
        if ($totalScore >= 13 || $monetary >= 250000) {
            return ['customer_category' => 'VIP', 'pipeline_stage' => 'loyal'];
        }
        if ($freq >= 3 || $totalScore >= 10) {
            return ['customer_category' => 'Loyal', 'pipeline_stage' => 'loyal'];
        }
        if ($freq >= 1) {
            return [
                'customer_category' => $freq >= 2 ? 'Loyal' : 'Baru',
                'pipeline_stage'    => 'deal',
            ];
        }

        return ['customer_category' => 'Baru', 'pipeline_stage' => 'prospek'];
    }

    public function getOwnerDashboardData(?string $periodYm = null): array
    {
        $customers = $this->getCustomerRfmList();

        $segmentCounts = [
            'champions' => 0,
            'loyal'     => 0,
            'potential' => 0,
            'at_risk'   => 0,
            'lost'      => 0,
        ];

        $transactingCount = 0;
        $repeatCount      = 0;
        $rfmScoreSum      = 0;
        $memberRevenueSum = 0;

        foreach ($customers as $c) {
            if ($c['frequency'] > 0) {
                $transactingCount++;
                $rfmScoreSum      += $c['total_score'];
                $memberRevenueSum += $c['monetary'];
                if ($c['frequency'] >= 2) {
                    $repeatCount++;
                }
                if (isset($segmentCounts[$c['segment_key']])) {
                    $segmentCounts[$c['segment_key']]++;
                }
            }
        }

        $completedBuilder = $this->db->table('orders')
            ->select('COUNT(id) AS cnt, COALESCE(SUM(total_amount), 0) AS rev')
            ->where('status', 'completed');

        $invoiceBuilder = $this->db->table('orders')
            ->select('COUNT(id) AS cnt');

        if ($periodYm && preg_match('/^\d{4}-\d{2}$/', $periodYm)) {
            $start = $periodYm . '-01 00:00:00';
            $end   = date('Y-m-t 23:59:59', strtotime($periodYm . '-01'));
            $completedBuilder->where('created_at >=', $start)->where('created_at <=', $end);
            $invoiceBuilder->where('created_at >=', $start)->where('created_at <=', $end);
        }

        $completedAgg = $completedBuilder->get()->getRowArray();
        $invoiceAgg   = $invoiceBuilder->get()->getRowArray();

        $totalRevenue          = (int) ($completedAgg['rev'] ?? 0);
        $completedTransactions = (int) ($completedAgg['cnt'] ?? 0);
        $totalInvoices         = (int) ($invoiceAgg['cnt'] ?? 0);

        $activeMembers  = count($customers);
        $championsCount = $segmentCounts['champions'];
        $retentionRate  = $activeMembers > 0 ? (int) round(($repeatCount / $activeMembers) * 100) : 0;
        $avgClv         = $transactingCount > 0 ? (int) round($memberRevenueSum / $transactingCount) : 0;
        $aov            = $completedTransactions > 0 ? (int) round($totalRevenue / $completedTransactions) : 0;
        $avgRfmScore    = $transactingCount > 0 ? round($rfmScoreSum / $transactingCount, 1) : 0.0;

        $activeCampaigns = (new PromotionModel())->where('is_active', 1)
            ->where('start_date <=', date('Y-m-d'))
            ->where('end_date >=', date('Y-m-d'))
            ->countAllResults();

        $monthLabels  = [];
        $actualSeries = [];
        $targetSeries = [];
        $targetMap    = (new SalesTargetModel())->getTargetMap();

        $sixMonthsAgo = date('Y-m-01 00:00:00', strtotime(date('Y-m-01') . ' -5 months'));
        $monthlyRows  = $this->db->table('orders')
            ->select("DATE_FORMAT(created_at, '%Y-%m') AS ym, COALESCE(SUM(total_amount), 0) AS total")
            ->where('status', 'completed')
            ->where('created_at >=', $sixMonthsAgo)
            ->groupBy('ym')
            ->get()
            ->getResultArray();

        $actualMap = [];
        foreach ($monthlyRows as $mr) {
            $actualMap[$mr['ym']] = (int) $mr['total'];
        }

        $indoMonths = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $periodOptions = [];

        for ($m = 5; $m >= 0; $m--) {
            $ts            = strtotime(date('Y-m-01') . " -{$m} months");
            $ym            = date('Y-m', $ts);
            $label         = $indoMonths[(int) date('n', $ts)] . ' ' . date('Y', $ts);
            $monthLabels[] = $label;
            $actualSeries[]= $actualMap[$ym] ?? 0;
            $targetSeries[]= $targetMap[$ym] ?? 0;
            $periodOptions[$ym] = $label;
        }

        $donutLabels = [];
        $donutValues = [];
        $donutColors = [];
        foreach (self::SEGMENTS as $key => $meta) {
            $donutLabels[] = $meta['label'];
            $donutValues[] = $segmentCounts[$key];
            $donutColors[] = $meta['color'];
        }

        return [
            'kpis' => [
                'total_revenue'          => $totalRevenue,
                'active_members'         => $activeMembers,
                'champions_count'        => $championsCount,
                'retention_rate'         => $retentionRate,
                'avg_clv'                => $avgClv,
                'aov'                    => $aov,
                'avg_rfm_score'          => $avgRfmScore,
                'completed_transactions' => $completedTransactions,
                'total_invoices'         => $totalInvoices,
                'active_campaigns'       => $activeCampaigns,
            ],
            'line_chart' => [
                'labels' => $monthLabels,
                'actual' => $actualSeries,
                'target' => $targetSeries,
            ],
            'donut_chart' => [
                'labels' => $donutLabels,
                'values' => $donutValues,
                'colors' => $donutColors,
            ],
            'segment_counts' => $segmentCounts,
            'period_options' => array_reverse($periodOptions, true),
            'recent_orders'  => array_slice((new OrderModel())->getOrdersWithDetails(), 0, 6),
        ];
    }

    /**
     * 4 Indikator Utama Analisis Pelanggan:
     * 1. Pelanggan baru bulan ini
     * 2. Pelanggan paling aktif
     * 3. Menu / produk paling laku
     * 4. Pelanggan sudah lama tidak belanja (>= N hari)
     */
    public function getExecutiveIndicators(int $inactiveDays = 30): array
    {
        $customers  = $this->getCustomerRfmList();
        $monthStart = date('Y-m-01 00:00:00');
        $todayMd    = date('m-d');

        $newThisMonth  = [];
        $inactive      = [];
        $birthdayToday = [];

        foreach ($customers as $c) {
            if (($c['created_at'] ?? '') >= $monthStart) {
                $newThisMonth[] = $c;
            }
            $joinedDays = (int) floor((time() - strtotime($c['created_at'])) / 86400);
            $isIdle     = ($c['recency_days'] !== null && (int) $c['recency_days'] >= $inactiveDays)
                || ($c['recency_days'] === null && $joinedDays >= $inactiveDays);
            if ($isIdle) {
                $inactive[] = $c;
            }
            if (! empty($c['birth_date']) && date('m-d', strtotime($c['birth_date'])) === $todayMd) {
                $birthdayToday[] = $c;
            }
        }

        $mostActive = array_values(array_filter($customers, static fn ($c) => (int) $c['frequency'] > 0));
        usort($mostActive, static fn ($a, $b) => $b['frequency'] <=> $a['frequency'] ?: $b['monetary'] <=> $a['monetary']);
        usort($inactive, static fn ($a, $b) => ($b['recency_days'] ?? 9999) <=> ($a['recency_days'] ?? 9999));

        $topProducts = $this->db->table('order_items oi')
            ->select('p.id, p.name, p.category, COUNT(DISTINCT oi.order_id) AS order_count, SUM(oi.quantity) AS total_qty, SUM(oi.item_subtotal) AS total_revenue')
            ->join('products p', 'p.id = oi.product_id', 'inner')
            ->join('orders o', 'o.id = oi.order_id', 'inner')
            ->where('o.status !=', 'cancelled')
            ->groupBy('p.id')
            ->orderBy('order_count', 'DESC')
            ->orderBy('total_revenue', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $unpaidCount = (int) $this->db->table('orders')
            ->where('payment_status', 'unpaid')
            ->where('status !=', 'cancelled')
            ->countAllResults();

        return [
            'new_customers_month'   => $newThisMonth,
            'most_active_customers' => array_slice($mostActive, 0, 5),
            'top_products'          => $topProducts,
            'inactive_customers'    => $inactive,
            'birthday_today'        => $birthdayToday,
            'unpaid_orders_count'   => $unpaidCount,
            'inactive_days'         => $inactiveDays,
        ];
    }
}
