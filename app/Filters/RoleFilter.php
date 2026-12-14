<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $role = session()->get('user_role');
        if (! $role) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Sesi Anda telah berakhir. Silakan login kembali.');
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if (! empty($allowedRoles) && ! in_array($role, $allowedRoles, true)) {
            $home = match ($role) {
                'owner' => 'owner/dashboard',
                'admin' => 'admin/dashboard',
                'cs'    => 'cs/dashboard',
                default => 'user/katalog',
            };

            return redirect()->to(site_url($home))
                ->with('error', 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
