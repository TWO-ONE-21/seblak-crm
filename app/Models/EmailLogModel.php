<?php

namespace App\Models;

use CodeIgniter\Model;

class EmailLogModel extends Model
{
    protected $table         = 'email_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id',
        'order_id',
        'trigger_type',
        'recipient_email',
        'subject',
        'body_html',
        'delivery_mode',
        'status',
        'error_message',
        'created_at',
    ];

    public function getRecent(int $limit = 100, ?string $trigger = null): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table . ' el')
            ->select('el.*, u.name AS customer_name, u.customer_category, o.invoice_code')
            ->join('users u', 'u.id = el.user_id', 'left')
            ->join('orders o', 'o.id = el.order_id', 'left')
            ->orderBy('el.id', 'DESC');

        if ($trigger !== null && $trigger !== '') {
            $builder->where('el.trigger_type', $trigger);
        }

        return $builder->limit($limit)->get()->getResultArray();
    }
}
