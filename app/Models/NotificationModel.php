<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id', 'recipient_role', 'title', 'message', 'link_url', 'type', 'is_read', 'created_at',
    ];

    private static bool $tableChecked = false;

    public function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        if (! $this->db->tableExists('notifications')) {
            $this->db->query(
                'CREATE TABLE IF NOT EXISTS notifications (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT UNSIGNED NULL,
                    recipient_role VARCHAR(20) NOT NULL DEFAULT \'admin\',
                    title VARCHAR(140) NOT NULL,
                    message VARCHAR(255) NOT NULL,
                    link_url VARCHAR(255) NOT NULL DEFAULT \'\',
                    type VARCHAR(20) NOT NULL DEFAULT \'info\',
                    is_read TINYINT(1) NOT NULL DEFAULT 0,
                    created_at DATETIME NULL,
                    KEY idx_notif_lookup (recipient_role, user_id, is_read)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }
    }

    public function pushForRole(string $role, string $title, string $message, string $linkUrl = '', string $type = 'info'): int
    {
        $this->ensureTable();
        $this->insert([
            'user_id'        => null,
            'recipient_role' => $role,
            'title'          => mb_substr($title, 0, 140),
            'message'        => mb_substr($message, 0, 255),
            'link_url'       => mb_substr($linkUrl, 0, 255),
            'type'           => $type,
            'is_read'        => 0,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->getInsertID();
    }

    public function pushForUser(int $userId, string $title, string $message, string $linkUrl = '', string $type = 'info', string $role = 'customer'): int
    {
        $this->ensureTable();
        $this->insert([
            'user_id'        => $userId,
            'recipient_role' => $role,
            'title'          => mb_substr($title, 0, 140),
            'message'        => mb_substr($message, 0, 255),
            'link_url'       => mb_substr($linkUrl, 0, 255),
            'type'           => $type,
            'is_read'        => 0,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->getInsertID();
    }

    private function applyRecipientFilter($builder, int $userId, string $role)
    {
        if ($role === 'customer') {
            return $builder->where('recipient_role', 'customer')->where('user_id', $userId);
        }

        return $builder->where('recipient_role', $role)
            ->groupStart()
                ->where('user_id IS NULL', null, false)
                ->orWhere('user_id', $userId)
            ->groupEnd();
    }

    public function getForUser(int $userId, string $role, int $limit = 15): array
    {
        $this->ensureTable();
        $builder = $this->db->table($this->table);
        $this->applyRecipientFilter($builder, $userId, $role);

        return $builder->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function countUnread(int $userId, string $role): int
    {
        $this->ensureTable();
        $builder = $this->db->table($this->table);
        $this->applyRecipientFilter($builder, $userId, $role);

        return (int) $builder->where('is_read', 0)->countAllResults();
    }

    public function markRead(int $id, int $userId, string $role): bool
    {
        $this->ensureTable();
        $builder = $this->db->table($this->table)->where('id', $id);
        $this->applyRecipientFilter($builder, $userId, $role);

        return (bool) $builder->update(['is_read' => 1]);
    }

    public function markAllRead(int $userId, string $role): bool
    {
        $this->ensureTable();
        $builder = $this->db->table($this->table)->where('is_read', 0);
        $this->applyRecipientFilter($builder, $userId, $role);

        return (bool) $builder->update(['is_read' => 1]);
    }
}
