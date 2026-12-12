<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderRatingModel extends Model
{
    protected $table            = 'order_ratings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'order_id', 'user_id', 'rating', 'review_text', 'created_at',
    ];

    private static bool $tableChecked = false;

    public function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        if (! $this->db->tableExists('order_ratings')) {
            $this->db->query(
                'CREATE TABLE IF NOT EXISTS order_ratings (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    order_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    rating TINYINT UNSIGNED NOT NULL,
                    review_text TEXT NULL,
                    created_at DATETIME NULL,
                    UNIQUE KEY uq_order_rating_order (order_id),
                    KEY idx_order_rating_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }
    }

    public function findByOrderId(int $orderId): ?array
    {
        $this->ensureTable();
        return $this->where('order_id', $orderId)->first();
    }

    /**
     * @return array{avg_rating: float, total_reviews: int}
     */
    public function getStoreSummary(): array
    {
        $this->ensureTable();
        $row = $this->db->table($this->table)
            ->select('COUNT(*) AS total_reviews, COALESCE(AVG(rating), 0) AS avg_rating')
            ->get()
            ->getRowArray();

        return [
            'avg_rating'    => round((float) ($row['avg_rating'] ?? 0), 1),
            'total_reviews' => (int) ($row['total_reviews'] ?? 0),
        ];
    }

    /**
     * @return array<int, array{avg_rating: float, review_count: int}>
     */
    public function getProductRatingStats(): array
    {
        $this->ensureTable();
        $rows = $this->db->table('order_ratings r')
            ->select('oi.product_id, AVG(r.rating) AS avg_rating, COUNT(DISTINCT r.order_id) AS review_count')
            ->join('order_items oi', 'oi.order_id = r.order_id', 'inner')
            ->groupBy('oi.product_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['product_id']] = [
                'avg_rating'   => round((float) $row['avg_rating'], 1),
                'review_count' => (int) $row['review_count'],
            ];
        }

        return $map;
    }

    public function getRecentReviews(int $limit = 8): array
    {
        $this->ensureTable();
        return $this->db->table('order_ratings r')
            ->select('r.*, o.invoice_code, u.name AS customer_name, u.username')
            ->join('orders o', 'o.id = r.order_id', 'left')
            ->join('users u', 'u.id = r.user_id', 'left')
            ->orderBy('r.created_at', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
