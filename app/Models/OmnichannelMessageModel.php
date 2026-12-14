<?php

namespace App\Models;

use CodeIgniter\Model;

class OmnichannelMessageModel extends Model
{
    protected $table         = 'omnichannel_messages';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id',
        'channel',
        'direction',
        'sender_name',
        'sender_contact',
        'session_token',
        'subject',
        'message',
        'status',
        'replied_by',
        'complaint_id',
        'created_at',
    ];

    public const CHANNELS = [
        'contact_form' => ['label' => 'Form Kontak Web', 'badge' => 'info', 'icon' => 'mdi-email-edit-outline'],
        'live_chat'    => ['label' => 'Live Chat Web', 'badge' => 'success', 'icon' => 'mdi-chat-processing-outline'],
        'whatsapp'     => ['label' => 'WhatsApp', 'badge' => 'success', 'icon' => 'mdi-whatsapp'],
        'instagram'    => ['label' => 'Instagram', 'badge' => 'warning', 'icon' => 'mdi-instagram'],
        'email'        => ['label' => 'Email', 'badge' => 'primary', 'icon' => 'mdi-email-outline'],
    ];

    public const STATUS_META = [
        'unread'   => ['label' => 'Belum Dibalas', 'badge' => 'danger'],
        'replied'  => ['label' => 'Sudah Dibalas', 'badge' => 'info'],
        'resolved' => ['label' => 'Selesai / Tiket', 'badge' => 'success'],
    ];

    public function getInbox(array $filters = [], int $limit = 120): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table . ' om')
            ->select('om.*, u.name AS customer_name, u.customer_category, u.email AS customer_email, u.phone AS customer_phone, s.name AS staff_name, cp.ticket_code')
            ->join('users u', 'u.id = om.user_id', 'left')
            ->join('users s', 's.id = om.replied_by', 'left')
            ->join('complaints cp', 'cp.id = om.complaint_id', 'left')
            ->orderBy('om.id', 'DESC');

        if (! empty($filters['channel'])) {
            $builder->where('om.channel', (string) $filters['channel']);
        }
        if (! empty($filters['status'])) {
            $builder->where('om.status', (string) $filters['status']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('om.sender_name', $q)
                ->orLike('om.sender_contact', $q)
                ->orLike('om.subject', $q)
                ->orLike('om.message', $q)
                ->orLike('u.name', $q)
                ->groupEnd();
        }

        return $builder->limit($limit)->get()->getResultArray();
    }

    public function getLiveChatThread(?int $userId, ?string $sessionToken, int $limit = 40): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table)
            ->where('channel', 'live_chat')
            ->orderBy('id', 'ASC');

        if ($userId && $userId > 0) {
            $builder->where('user_id', $userId);
        } elseif (! empty($sessionToken)) {
            $builder->where('session_token', $sessionToken);
        } else {
            return [];
        }

        return $builder->limit($limit)->get()->getResultArray();
    }

    public function countByChannel(): array
    {
        $counts = ['all' => 0, 'unread' => 0];
        foreach (array_keys(self::CHANNELS) as $ch) {
            $counts[$ch] = 0;
        }

        if (! $this->db->tableExists($this->table)) {
            return $counts;
        }

        $rows = $this->db->table($this->table)
            ->select('channel, status, direction')
            ->get()
            ->getResultArray();

        foreach ($rows as $r) {
            $counts['all']++;
            if (isset($counts[$r['channel']])) {
                $counts[$r['channel']]++;
            }
            if ($r['direction'] === 'inbound' && $r['status'] === 'unread') {
                $counts['unread']++;
            }
        }

        return $counts;
    }
}
