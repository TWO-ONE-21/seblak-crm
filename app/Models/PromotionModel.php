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
        'all'       => 'Semua Pelanggan',
        'champions' => 'Champions',
        'loyal'     => 'Loyal Customers',
        'potential' => 'Potential Loyalist',
        'at_risk'   => 'At Risk',
        'lost'      => 'Lost / Hibernating',
    ];

    public function getActivePromos(?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        return $this->where('is_active', 1)
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function getEligiblePromosForSegment(string $segment, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        return $this->where('is_active', 1)
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->groupStart()
                ->where('target_segment', 'all')
                ->orWhere('target_segment', $segment)
            ->groupEnd()
            ->orderBy('discount_value', 'DESC')
            ->findAll();
    }

    public function validatePromoForCustomer(string $code, int $subtotal, string $customerSegment, ?string $today = null): array
    {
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

        if ($promo['target_segment'] !== 'all' && $promo['target_segment'] !== $customerSegment) {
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
