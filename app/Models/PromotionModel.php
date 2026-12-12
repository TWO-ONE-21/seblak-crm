<?php

namespace App\Models;

use CodeIgniter\Model;

class PromotionModel extends Model
{
    protected $table            = 'promotions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'code', 'title', 'description', 'discount_type', 'discount_value',
        'min_purchase', 'target_segment', 'start_date', 'end_date', 'is_active',
    ];

    public const SEGMENT_LABELS = [
        'all'        => 'Semua Pelanggan',
        'non_member' => 'Non-Member / Pembeli Baru',
        'champions'  => 'Champions',
        'loyal'      => 'Loyal Customers',
        'potential'  => 'Potential Loyalist',
        'at_risk'    => 'At Risk',
        'lost'       => 'Lost / Hibernating',
    ];

    private static bool $nonMemberChecked = false;

    public function ensureNonMemberSupport(): void
    {
        if (self::$nonMemberChecked) {
            return;
        }
        self::$nonMemberChecked = true;

        $col = $this->db->query("SHOW COLUMNS FROM promotions LIKE 'target_segment'")->getRowArray();
        if ($col && strpos((string) ($col['Type'] ?? ''), 'non_member') === false) {
            $this->db->query(
                "ALTER TABLE promotions MODIFY COLUMN target_segment ENUM('all','non_member','champions','loyal','potential','at_risk','lost') NOT NULL DEFAULT 'all'"
            );
        }

        if ($this->where('code', 'NONMEMBER2K')->first() === null) {
            $this->insert([
                'code'           => 'NONMEMBER2K',
                'title'          => 'Voucher Hemat Non-Member & Pembeli Baru',
                'description'    => 'Potongan ringan Rp 2.000 untuk pembeli umum / kasir non-member dan transaksi pertama.',
                'discount_type'  => 'fixed',
                'discount_value' => 2000,
                'min_purchase'   => 15000,
                'target_segment' => 'non_member',
                'start_date'     => date('Y-m-d', strtotime('-1 day')),
                'end_date'       => date('Y-m-d', strtotime('+365 days')),
                'is_active'      => 1,
            ]);
        }
    }

    public function getActivePromos(?string $today = null): array
    {
        $this->ensureNonMemberSupport();
        $today = $today ?? date('Y-m-d');
        return $this->where('is_active', 1)
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function getEligiblePromosForSegment(string $segment, ?string $today = null, bool $isNonMemberEligible = false): array
    {
        $this->ensureNonMemberSupport();
        $today = $today ?? date('Y-m-d');
        return $this->where('is_active', 1)
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->groupStart()
                ->where('target_segment', 'all')
                ->orWhere('target_segment', $segment)
                ->when($isNonMemberEligible || $segment === 'non_member', static function ($q) {
                    $q->orWhere('target_segment', 'non_member');
                })
            ->groupEnd()
            ->orderBy('discount_value', 'DESC')
            ->findAll();
    }

    public static function isCustomerEligibleForSegment(string $targetSegment, string $customerSegment, bool $isNonMemberEligible = false): bool
    {
        if ($targetSegment === 'all') {
            return true;
        }
        if ($targetSegment === 'non_member') {
            return $isNonMemberEligible || $customerSegment === 'non_member';
        }
        return $targetSegment === $customerSegment;
    }

    public function validatePromoForCustomer(string $code, int $subtotal, string $customerSegment, ?string $today = null, bool $isNonMemberEligible = false): array
    {
        $this->ensureNonMemberSupport();
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return ['valid' => false, 'message' => 'Masukkan kode promo terlebih dahulu.', 'discount' => 0, 'promotion' => null];
        }

        $promo = $this->where('code', $cleanCode)->first();
        if (! $promo || (int) $promo['is_active'] !== 1) {
            return ['valid' => false, 'message' => 'Kode promo tidak ditemukan atau sedang nonaktif.', 'discount' => 0, 'promotion' => null];
        }

        $today = $today ?? date('Y-m-d');
        if ($today < $promo['start_date'] || $today > $promo['end_date']) {
            return ['valid' => false, 'message' => 'Masa berlaku kode promo sudah berakhir atau belum dimulai.', 'discount' => 0, 'promotion' => null];
        }

        if (! self::isCustomerEligibleForSegment($promo['target_segment'], $customerSegment, $isNonMemberEligible)) {
            $targetName = self::SEGMENT_LABELS[$promo['target_segment']] ?? $promo['target_segment'];
            return [
                'valid'     => false,
                'message'   => "Kode promo {$cleanCode} khusus untuk segmen {$targetName}.",
                'discount'  => 0,
                'promotion' => null,
            ];
        }

        if ($subtotal < (int) $promo['min_purchase']) {
            $minFmt = 'Rp ' . number_format((int) $promo['min_purchase'], 0, ',', '.');
            return [
                'valid'     => false,
                'message'   => "Minimal belanja untuk promo {$cleanCode} adalah {$minFmt}.",
                'discount'  => 0,
                'promotion' => null,
            ];
        }

        $discount = self::calculateDiscount($promo, $subtotal);

        return [
            'valid'     => true,
            'message'   => "Promo {$cleanCode} ({$promo['title']}) berhasil diterapkan!",
            'discount'  => $discount,
            'promotion' => $promo,
        ];
    }

    public static function calculateDiscount(array $promo, int $subtotal): int
    {
        if ($promo['discount_type'] === 'percent') {
            $raw = (int) round($subtotal * ((int) $promo['discount_value'] / 100));
        } else {
            $raw = (int) $promo['discount_value'];
        }
        return min($subtotal, max(0, $raw));
    }

    public function getPromoUsageStats(): array
    {
        $rows = $this->db->table('promotions p')
            ->select('p.*, COUNT(o.id) AS usage_count, COALESCE(SUM(o.discount_amount), 0) AS total_discount_given, COALESCE(SUM(o.total_amount), 0) AS total_revenue_generated')
            ->join('orders o', "o.promotion_id = p.id AND o.status = 'completed'", 'left')
            ->groupBy('p.id')
            ->orderBy('p.id', 'ASC')
            ->get()
            ->getResultArray();

        return $rows;
    }
}
