<?php

namespace App\Models;

use CodeIgniter\Model;

class InteractionModel extends Model
{
    protected $table         = 'customer_interactions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id',
        'staff_id',
        'channel',
        'interaction_type',
        'subject',
        'notes',
        'follow_up_date',
        'status',
    ];

    public const CHANNELS = [
        'whatsapp'  => 'WhatsApp',
        'instagram' => 'Instagram',
        'email'     => 'Email',
        'web'       => 'Portal Web / Live Chat',
        'telepon'   => 'Telepon',
        'outlet'    => 'Outlet Langsung',
    ];

    public const TYPES = [
        'chat'      => 'Chat / Konsultasi',
        'komplain'  => 'Komplain / Keluhan',
        'janji'     => 'Janji Kirim / Ambil',
        'follow_up' => 'Follow-Up Promo',
        'penawaran' => 'Penawaran Menu & Paket',
    ];

    public const STATUS_META = [
        'open'      => ['label' => 'Perlu Tindak Lanjut', 'badge' => 'warning'],
        'scheduled' => ['label' => 'Terjadwal', 'badge' => 'info'],
        'done'      => ['label' => 'Selesai', 'badge' => 'success'],
    ];

    public function getList(array $filters = [], int $limit = 100): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table . ' ci')
            ->select('ci.*, c.name AS customer_name, c.username AS customer_username, c.phone AS customer_phone, c.customer_category, s.name AS staff_name')
            ->join('users c', 'c.id = ci.user_id', 'left')
            ->join('users s', 's.id = ci.staff_id', 'left')
            ->orderBy('ci.id', 'DESC');

        if (! empty($filters['user_id'])) {
            $builder->where('ci.user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['channel'])) {
            $builder->where('ci.channel', (string) $filters['channel']);
        }
        if (! empty($filters['type'])) {
            $builder->where('ci.interaction_type', (string) $filters['type']);
        }
        if (! empty($filters['status'])) {
            $builder->where('ci.status', (string) $filters['status']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('c.name', $q)
                ->orLike('ci.subject', $q)
                ->orLike('ci.notes', $q)
                ->groupEnd();
        }

        return $builder->limit($limit)->get()->getResultArray();
    }

    public function getByCustomer(int $userId, int $limit = 30): array
    {
        return $this->getList(['user_id' => $userId], $limit);
    }
}
