<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table         = 'activity_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id',
        'actor_name',
        'actor_role',
        'module',
        'action',
        'target_table',
        'target_id',
        'description',
        'changes_json',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    public function getFiltered(array $filters = [], int $limit = 120): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->orderBy('id', 'DESC');

        if (! empty($filters['module'])) {
            $builder->where('module', (string) $filters['module']);
        }
        if (! empty($filters['actor_role'])) {
            $builder->where('actor_role', (string) $filters['actor_role']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('actor_name', $q)
                ->orLike('description', $q)
                ->orLike('action', $q)
                ->orLike('ip_address', $q)
                ->groupEnd();
        }

        return $builder->limit($limit)->findAll();
    }

    public function getModules(): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $rows = $this->db->table($this->table)
            ->select('module')
            ->distinct()
            ->orderBy('module', 'ASC')
            ->get()
            ->getResultArray();

        return array_values(array_filter(array_column($rows, 'module')));
    }

    public function buildFilterViewData(array $query, int $limit = 150): array
    {
        $filters = [
            'module'     => trim((string) ($query['module'] ?? '')),
            'actor_role' => trim((string) ($query['actor_role'] ?? '')),
            'q'          => trim((string) ($query['q'] ?? '')),
        ];

        return [
            'logs'    => $this->getFiltered($filters, $limit),
            'modules' => $this->getModules(),
            'filters' => $filters,
        ];
    }
}
