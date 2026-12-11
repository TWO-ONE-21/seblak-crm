<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table            = 'orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'invoice_code', 'user_id', 'customer_name', 'promotion_id', 'order_channel',
        'fulfillment_type', 'courier_service', 'shipping_cost', 'shipping_address',
        'tracking_note', 'payment_method', 'payment_status', 'payment_token',
        'transfer_bank', 'transfer_code',
        'payment_proof', 'subtotal', 'discount_amount', 'total_amount', 'status',
        'paid_at', 'received_at',
    ];

    public const BANK_OPTIONS = [
        'mandiri' => [
            'name'    => 'Bank Mandiri',
            'account' => '107-00-1892-4510',
            'holder'  => 'Novia Ariyandini (Seblak Nyemil Nyempil)',
            'va_code' => '88908',
        ],
        'bri' => [
            'name'    => 'Bank BRI',
            'account' => '0334-01-045218-50-7',
            'holder'  => 'Novia Ariyandini (Seblak Nyemil Nyempil)',
            'va_code' => '88902',
        ],
        'bca' => [
            'name'    => 'Bank BCA',
            'account' => '8215-4092-11',
            'holder'  => 'Novia Ariyandini (Seblak Nyemil Nyempil)',
            'va_code' => '88901',
        ],
        'seabank' => [
            'name'    => 'SeaBank',
            'account' => '9012-3456-7890',
            'holder'  => 'Novia Ariyandini',
            'va_code' => '88909',
        ],
    ];

    public const STATUS_META = [
        'pending'          => ['label' => 'Menunggu Konfirmasi', 'badge' => 'warning'],
        'processing'       => ['label' => 'Sedang Diproses',     'badge' => 'info'],
        'ready_for_pickup' => ['label' => 'Siap Diambil',        'badge' => 'primary'],
        'delivering'       => ['label' => 'Sedang Diantar',      'badge' => 'primary'],
        'completed'        => ['label' => 'Selesai',             'badge' => 'success'],
        'cancelled'        => ['label' => 'Dibatalkan',          'badge' => 'danger'],
    ];

    public const PAYMENT_STATUS_META = [
        'unpaid' => ['label' => 'Belum Lunas', 'badge' => 'warning'],
        'paid'   => ['label' => 'Lunas',       'badge' => 'success'],
    ];

    private static bool $transferColumnsChecked = false;

    public function ensureTransferColumns(): void
    {
        if (self::$transferColumnsChecked) {
            return;
        }
        self::$transferColumnsChecked = true;

        if (! $this->db->fieldExists('transfer_bank', 'orders')) {
            \Config\Database::forge()->addColumn('orders', [
                'transfer_bank' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                    'after'      => 'payment_token',
                ],
                'transfer_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'transfer_bank',
                ],
            ]);
        }
    }

    public function generatePaymentToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function generateTransferCode(string $bankKey, string $invoiceCode): string
    {
        $bank   = self::BANK_OPTIONS[$bankKey] ?? self::BANK_OPTIONS['mandiri'];
        $digits = preg_replace('/\D+/', '', $invoiceCode) ?: date('Ymd');
        return $bank['va_code'] . substr($digits, -6) . random_int(10, 99);
    }

    public function generateInvoiceCode(): string
    {
        $prefix = 'INV-' . date('Ymd') . '-';
        $count  = $this->like('invoice_code', $prefix, 'after')->countAllResults() + 1;
        $code   = $prefix . sprintf('%04d', $count);

        while ($this->where('invoice_code', $code)->first() !== null) {
            $count++;
            $code = $prefix . sprintf('%04d', $count);
        }

        return $code;
    }

    public function getOrdersWithDetails(array $filters = []): array
    {
        $this->ensureTransferColumns();
        $builder = $this->db->table('orders o')
            ->select('o.*, u.username AS member_username, u.phone AS member_phone, p.code AS promo_code')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->join('promotions p', 'p.id = o.promotion_id', 'left');

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $builder->where('o.status', $filters['status']);
        }
        if (! empty($filters['channel']) && $filters['channel'] !== 'all') {
            $builder->where('o.order_channel', $filters['channel']);
        }
        if (! empty($filters['user_id'])) {
            $builder->where('o.user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['payment']) && $filters['payment'] === 'proof_uploaded') {
            $builder->where('o.payment_method', 'transfer')
                ->where('o.payment_status', 'unpaid')
                ->where('o.status !=', 'cancelled')
                ->where('o.payment_proof IS NOT NULL', null, false)
                ->where('o.payment_proof !=', '');
        }
        if (! empty($filters['search'])) {
            $s = trim($filters['search']);
            $builder->groupStart()
                ->like('o.invoice_code', $s)
                ->orLike('o.customer_name', $s)
                ->orLike('o.transfer_code', $s)
                ->groupEnd();
        }

        return $builder->orderBy('o.created_at', 'DESC')
            ->orderBy('o.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function countPendingTransferProofs(): int
    {
        $this->ensureTransferColumns();
        return $this->db->table('orders')
            ->where('payment_method', 'transfer')
            ->where('payment_status', 'unpaid')
            ->where('status !=', 'cancelled')
            ->where('payment_proof IS NOT NULL', null, false)
            ->where('payment_proof !=', '')
            ->countAllResults();
    }

    public function getOrderDetail(int $orderId): ?array
    {
        $this->ensureTransferColumns();
        $order = $this->db->table('orders o')
            ->select('o.*, u.username AS member_username, u.email AS member_email, u.phone AS member_phone, p.code AS promo_code, p.title AS promo_title')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->join('promotions p', 'p.id = o.promotion_id', 'left')
            ->where('o.id', $orderId)
            ->get()
            ->getRowArray();

        if (! $order) {
            return null;
        }

        $order['items'] = $this->db->table('order_items oi')
            ->select('oi.*, pr.name AS product_name, pr.image_path, pr.category')
            ->join('products pr', 'pr.id = oi.product_id', 'left')
            ->where('oi.order_id', $orderId)
            ->get()
            ->getResultArray();

        return $order;
    }

    public function getCustomerOrders(int $userId): array
    {
        $orders = $this->getOrdersWithDetails(['user_id' => $userId]);
        if (empty($orders)) {
            return [];
        }

        $ids = array_column($orders, 'id');
        $items = $this->db->table('order_items oi')
            ->select('oi.*, pr.name AS product_name, pr.image_path')
            ->join('products pr', 'pr.id = oi.product_id', 'left')
            ->whereIn('oi.order_id', $ids)
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($items as $it) {
            $grouped[$it['order_id']][] = $it;
        }

        foreach ($orders as &$ord) {
            $ord['items'] = $grouped[$ord['id']] ?? [];
        }

        return $orders;
    }

    public function getSalesReport(string $startDate, string $endDate): array
    {
        $start = $startDate . ' 00:00:00';
        $end   = $endDate . ' 23:59:59';

        $completedOrders = $this->db->table('orders o')
            ->select('o.*, p.code AS promo_code')
            ->join('promotions p', 'p.id = o.promotion_id', 'left')
            ->where('o.status', 'completed')
            ->where('o.created_at >=', $start)
            ->where('o.created_at <=', $end)
            ->orderBy('o.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $totalRevenue  = 0;
        $totalDiscount = 0;
        $totalShipping = 0;
        $onlineCount   = 0;
        $walkInCount   = 0;
        $promoUsed     = 0;

        foreach ($completedOrders as $row) {
            $totalRevenue  += (int) $row['total_amount'];
            $totalDiscount += (int) $row['discount_amount'];
            $totalShipping += (int) $row['shipping_cost'];
            if ($row['order_channel'] === 'online') {
                $onlineCount++;
            } else {
                $walkInCount++;
            }
            if (! empty($row['promotion_id'])) {
                $promoUsed++;
            }
        }

        $count = count($completedOrders);
        return [
            'orders'         => $completedOrders,
            'total_orders'   => $count,
            'total_revenue'  => $totalRevenue,
            'total_discount' => $totalDiscount,
            'total_shipping' => $totalShipping,
            'avg_order'      => $count > 0 ? (int) round($totalRevenue / $count) : 0,
            'online_count'   => $onlineCount,
            'walk_in_count'  => $walkInCount,
            'promo_used'     => $promoUsed,
        ];
    }
}
