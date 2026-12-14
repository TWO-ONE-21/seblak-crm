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
        'order_id', 'user_id', 'rating', 'review_text',
        'admin_reply', 'replied_by', 'replied_role', 'replied_at',
        'created_at',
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
                    admin_reply TEXT NULL,
                    replied_by INT UNSIGNED NULL,
                    replied_role VARCHAR(20) NULL,
                    replied_at DATETIME NULL,
                    created_at DATETIME NULL,
                    UNIQUE KEY uq_order_rating_order (order_id),
                    KEY idx_order_rating_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
            return;
        }

        if (! $this->db->fieldExists('admin_reply', 'order_ratings')) {
            $this->db->query(
                'ALTER TABLE order_ratings
                    ADD COLUMN admin_reply TEXT NULL AFTER review_text,
                    ADD COLUMN replied_by INT UNSIGNED NULL AFTER admin_reply,
                    ADD COLUMN replied_role VARCHAR(20) NULL AFTER replied_by,
                    ADD COLUMN replied_at DATETIME NULL AFTER replied_role'
            );
        }
    }

    public function findByOrderId(int $orderId): ?array
    {
        $this->ensureTable();
        return $this->db->table('order_ratings r')
            ->select('r.*, rep.name AS replier_name')
            ->join('users rep', 'rep.id = r.replied_by', 'left')
            ->where('r.order_id', $orderId)
            ->get()
            ->getRowArray() ?: null;
    }

    /**
     * @return array{avg_rating: float, total_reviews: int, breakdown: array<int, int>}
     */
    public function getStoreSummary(): array
    {
        $this->ensureTable();
        $row = $this->db->table($this->table)
            ->select('COUNT(*) AS total_reviews, COALESCE(AVG(rating), 0) AS avg_rating')
            ->get()
            ->getRowArray();

        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $starRows  = $this->db->table($this->table)
            ->select('rating, COUNT(*) AS cnt')
            ->groupBy('rating')
            ->get()
            ->getResultArray();
        foreach ($starRows as $sr) {
            $s = (int) $sr['rating'];
            if (isset($breakdown[$s])) {
                $breakdown[$s] = (int) $sr['cnt'];
            }
        }

        return [
            'avg_rating'    => round((float) ($row['avg_rating'] ?? 0), 1),
            'total_reviews' => (int) ($row['total_reviews'] ?? 0),
            'breakdown'     => $breakdown,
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
        return $this->getReviewsList(null, false, $limit);
    }

    public function getReviewsList(?int $starFilter = null, bool $onlyUnreplied = false, int $limit = 100): array
    {
        $this->ensureTable();
        $builder = $this->db->table('order_ratings r')
            ->select('r.*, o.invoice_code, o.total_amount, u.name AS customer_name, u.username, rep.name AS replier_name')
            ->join('orders o', 'o.id = r.order_id', 'left')
            ->join('users u', 'u.id = r.user_id', 'left')
            ->join('users rep', 'rep.id = r.replied_by', 'left');

        if ($starFilter !== null && $starFilter >= 1 && $starFilter <= 5) {
            $builder->where('r.rating', $starFilter);
        }
        if ($onlyUnreplied) {
            $builder->groupStart()
                ->where('r.admin_reply IS NULL', null, false)
                ->orWhere('r.admin_reply', '')
                ->groupEnd();
        }

        $reviews = $builder->orderBy('r.created_at', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        if (empty($reviews)) {
            return [];
        }

        $orderIds = array_unique(array_filter(array_map(static fn ($r) => (int) ($r['order_id'] ?? 0), $reviews)));
        $itemsMap = [];
        if (! empty($orderIds)) {
            $items = $this->db->table('order_items oi')
                ->select('oi.order_id, oi.quantity, pr.name AS product_name')
                ->join('products pr', 'pr.id = oi.product_id', 'left')
                ->whereIn('oi.order_id', $orderIds)
                ->get()
                ->getResultArray();
            foreach ($items as $it) {
                $oid = (int) $it['order_id'];
                $itemsMap[$oid][] = (int) $it['quantity'] . 'x ' . ($it['product_name'] ?? 'Menu');
            }
        }

        foreach ($reviews as &$rev) {
            $oid = (int) ($rev['order_id'] ?? 0);
            $rev['items_summary'] = implode(', ', $itemsMap[$oid] ?? []);
        }

        return $reviews;
    }

    public function saveReply(int $ratingId, int $staffId, string $staffRole, string $replyText): ?array
    {
        $this->ensureTable();
        $row = $this->find($ratingId);
        if (! $row) {
            return null;
        }

        $this->update($ratingId, [
            'admin_reply'  => trim($replyText),
            'replied_by'   => $staffId,
            'replied_role' => $staffRole,
            'replied_at'   => date('Y-m-d H:i:s'),
        ]);

        return $this->find($ratingId);
    }

    /**
     * @return array{ok: bool, message: string, order_id: ?int}
     */
    public function submitReplyWithNotification(int $ratingId, int $staffId, string $staffRole, string $replyText): array
    {
        $clean = trim($replyText);
        if ($clean === '') {
            return ['ok' => false, 'message' => 'Teks balasan ulasan tidak boleh kosong.', 'order_id' => null];
        }

        $row = $this->find($ratingId);
        if (! $row) {
            return ['ok' => false, 'message' => 'Data ulasan tidak ditemukan.', 'order_id' => null];
        }

        $this->saveReply($ratingId, $staffId, $staffRole, $clean);

        $order = (new OrderModel())->find((int) $row['order_id']);
        if (! empty($row['user_id'])) {
            $invoice = $order['invoice_code'] ?? ('#' . $row['order_id']);
            (new NotificationModel())->pushForUser(
                (int) $row['user_id'],
                'Balasan Ulasan ' . $invoice,
                ucfirst($staffRole) . ' membalas ulasan Anda: "' . mb_strimwidth($clean, 0, 80, '...') . '"',
                'user/pesanan/' . $row['order_id'] . '#rating-section',
                'info'
            );
        }

        return ['ok' => true, 'message' => 'Balasan ulasan berhasil disimpan dan dikirim ke pelanggan.', 'order_id' => (int) $row['order_id']];
    }
}
