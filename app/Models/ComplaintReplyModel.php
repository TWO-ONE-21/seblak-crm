<?php

namespace App\Models;

use CodeIgniter\Model;

class ComplaintReplyModel extends Model
{
    protected $table         = 'complaint_replies';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'complaint_id',
        'sender_id',
        'sender_role',
        'channel',
        'message',
        'created_at',
    ];

    public function getByComplaint(int $complaintId): array
    {
        return $this->db->table($this->table . ' cr')
            ->select('cr.*, u.name AS sender_name, u.username AS sender_username')
            ->join('users u', 'u.id = cr.sender_id', 'left')
            ->where('cr.complaint_id', $complaintId)
            ->orderBy('cr.id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
