<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'username',
        'name',
        'email',
        'phone',
        'address',
        'birth_date',
        'password_hash',
        'role',
        'customer_category',
        'pipeline_stage',
        'pipeline_notes',
        'is_active',
        'last_login_at',
    ];

    public function findByLogin(string $identity): ?array
    {
        $identity = trim($identity);
        if ($identity === '') {
            return null;
        }

        return $this->groupStart()
            ->where('username', $identity)
            ->orWhere('email', $identity)
            ->groupEnd()
            ->first();
    }

    public function getCustomers(): array
    {
        return $this->where('role', 'customer')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    public function getStaffAccounts(): array
    {
        return $this->whereIn('role', ['owner', 'admin', 'cs'])
            ->orderBy("FIELD(role, 'owner', 'admin', 'cs')", '', false)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    public function getActiveStaffByRoles(array $roles = ['admin', 'cs']): array
    {
        return $this->whereIn('role', $roles)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
