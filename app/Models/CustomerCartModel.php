<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerCartModel extends Model
{
    protected $table            = 'customer_carts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id', 'cart_json', 'item_count', 'subtotal', 'updated_at',
    ];

    private static bool $tableChecked = false;

    public function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        if (! $this->db->tableExists('customer_carts')) {
            $this->db->query(
                'CREATE TABLE IF NOT EXISTS customer_carts (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT UNSIGNED NOT NULL,
                    cart_json LONGTEXT NOT NULL,
                    item_count INT UNSIGNED NOT NULL DEFAULT 0,
                    subtotal INT UNSIGNED NOT NULL DEFAULT 0,
                    updated_at DATETIME NULL,
                    UNIQUE KEY uq_customer_cart_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }
    }

    public function syncUserCart(int $userId, array $cart): void
    {
        if ($userId <= 0) {
            return;
        }
        $this->ensureTable();

        $summary = cart_summary($cart);
        if ($summary['count'] <= 0 || empty($summary['items'])) {
            $this->clearUserCart($userId);
            return;
        }

        $payload = [
            'user_id'    => $userId,
            'cart_json'  => json_encode(array_values($summary['items']), JSON_UNESCAPED_UNICODE),
            'item_count' => $summary['count'],
            'subtotal'   => $summary['subtotal'],
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $existing = $this->where('user_id', $userId)->first();
        if ($existing) {
            $this->update((int) $existing['id'], $payload);
        } else {
            $this->insert($payload);
        }
    }

    public function clearUserCart(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $this->ensureTable();
        $this->where('user_id', $userId)->delete();
    }

    public function countActiveCarts(): int
    {
        $this->ensureTable();
        return (int) $this->where('item_count >', 0)->countAllResults();
    }

    public function getActiveCartsWithCustomers(): array
    {
        $this->ensureTable();
        $rows = $this->db->table('customer_carts cc')
            ->select('cc.*, u.name AS customer_name, u.username, u.email, u.phone, u.address')
            ->join('users u', 'u.id = cc.user_id', 'left')
            ->where('cc.item_count >', 0)
            ->orderBy('cc.updated_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $decoded      = json_decode((string) ($row['cart_json'] ?? '[]'), true);
            $row['items'] = is_array($decoded) ? $decoded : [];
        }

        return $rows;
    }
}
