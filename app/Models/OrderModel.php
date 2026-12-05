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
        'payment_proof', 'subtotal', 'discount_amount', 'total_amount', 'status',
        'paid_at', 'received_at',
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

    public function generatePaymentToken(): string
    {
        return bin2hex(random_bytes(16));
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
        if (! empty($filters['search'])) {
            $s = trim($filters['search']);
            $builder->groupStart()
                ->like('o.invoice_code', $s)
                ->orLike('o.customer_name', $s)
                ->groupEnd();
        }

        return $builder->orderBy('o.created_at', 'DESC')
            ->orderBy('o.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getOrderDetail(int $orderId): ?array
    {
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
