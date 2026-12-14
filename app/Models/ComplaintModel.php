<?php

namespace App\Models;

use CodeIgniter\Model;

class ComplaintModel extends Model
{
    protected $table         = 'complaints';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'ticket_code',
        'user_id',
        'order_id',
        'channel',
        'category',
        'subject',
        'description',
        'attachment_path',
        'priority',
        'status',
        'assigned_to',
        'resolved_at',
    ];

    public const CHANNELS = [
        'web'       => 'Portal Member',
        'whatsapp'  => 'WhatsApp',
        'instagram' => 'Instagram',
        'email'     => 'Email',
        'outlet'    => 'Outlet',
    ];

    public const CATEGORIES = [
        'Kualitas & Rasa Seblak',
        'Level Pedas / Kuah',
        'Topping Kurang / Keliru',
        'Keterlambatan Pengantaran',
        'Pembayaran / Nota',
        'Pelayanan Outlet',
        'Lainnya',
    ];

    public const PRIORITIES = [
        'rendah' => ['label' => 'Rendah', 'badge' => 'secondary'],
        'normal' => ['label' => 'Normal', 'badge' => 'info'],
        'tinggi' => ['label' => 'Tinggi (Urgent)', 'badge' => 'danger'],
    ];

    public const STATUS_META = [
        'terbuka'  => ['label' => 'Terbuka', 'badge' => 'danger'],
        'diproses' => ['label' => 'Diproses', 'badge' => 'warning'],
        'selesai'  => ['label' => 'Selesai', 'badge' => 'success'],
    ];

    public function generateTicketCode(): string
    {
        $prefix = 'TKT-' . date('Ymd') . '-';
        $count  = (int) $this->like('ticket_code', $prefix, 'after')->countAllResults() + 1;
        do {
            $code   = $prefix . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $exists = $this->where('ticket_code', $code)->first();
            $count++;
        } while ($exists !== null);

        return $code;
    }

    public function getList(array $filters = [], int $limit = 100): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table . ' cp')
            ->select('cp.*, c.name AS customer_name, c.username AS customer_username, c.email AS customer_email, c.phone AS customer_phone, c.customer_category, o.invoice_code, s.name AS assigned_name')
            ->join('users c', 'c.id = cp.user_id', 'left')
            ->join('orders o', 'o.id = cp.order_id', 'left')
            ->join('users s', 's.id = cp.assigned_to', 'left')
            ->orderBy('cp.id', 'DESC');

        if (! empty($filters['user_id'])) {
            $builder->where('cp.user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('cp.status', (string) $filters['status']);
        }
        if (! empty($filters['channel'])) {
            $builder->where('cp.channel', (string) $filters['channel']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('cp.ticket_code', $q)
                ->orLike('cp.subject', $q)
                ->orLike('c.name', $q)
                ->orLike('c.phone', $q)
                ->orLike('o.invoice_code', $q)
                ->groupEnd();
        }

        return $builder->limit($limit)->get()->getResultArray();
    }

    public function getDetail(int $id): ?array
    {
        $row = $this->db->table($this->table . ' cp')
            ->select('cp.*, c.name AS customer_name, c.username AS customer_username, c.email AS customer_email, c.phone AS customer_phone, c.customer_category, o.invoice_code, o.total_amount AS order_total, o.status AS order_status, s.name AS assigned_name')
            ->join('users c', 'c.id = cp.user_id', 'left')
            ->join('orders o', 'o.id = cp.order_id', 'left')
            ->join('users s', 's.id = cp.assigned_to', 'left')
            ->where('cp.id', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function countByStatus(?int $userId = null): array
    {
        $counts = ['all' => 0, 'terbuka' => 0, 'diproses' => 0, 'selesai' => 0];
        if (! $this->db->tableExists($this->table)) {
            return $counts;
        }

        $builder = $this->db->table($this->table)->select('status, COUNT(id) AS cnt')->groupBy('status');
        if ($userId !== null) {
            $builder->where('user_id', $userId);
        }
        foreach ($builder->get()->getResultArray() as $r) {
            $st = (string) ($r['status'] ?? '');
            if (isset($counts[$st])) {
                $counts[$st] = (int) $r['cnt'];
                $counts['all'] += (int) $r['cnt'];
            }
        }

        return $counts;
    }
}
