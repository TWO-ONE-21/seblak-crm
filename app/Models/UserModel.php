<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'username', 'name', 'email', 'phone', 'address', 'password_hash', 'role',
    ];

    public function findByLogin(string $identity): ?array
    {
        $clean = trim($identity);
        if ($clean === '') {
            return null;
        }

        return $this->groupStart()
            ->where('username', $clean)
            ->orWhere('email', $clean)
            ->groupEnd()
            ->first();
    }

    public function getCustomers(): array
    {
        return $this->where('role', 'customer')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
