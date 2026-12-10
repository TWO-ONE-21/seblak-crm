<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class GuestOrCustomerFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('is_logged_in')) {
            return null;
        }

        $role = (string) session()->get('user_role');
        if ($role === 'customer') {
            return null;
        }

        if (! function_exists('role_home_url')) {
            helper('crm');
        }

        $wantsJson = (method_exists($request, 'isAJAX') && $request->isAJAX())
            || str_contains((string) $request->getHeaderLine('Accept'), 'application/json');

        if ($wantsJson) {
            return service('response')->setStatusCode(403)->setJSON([
                'ok'        => false,
                'message'   => 'Akun Owner/Admin tidak dapat berbelanja di halaman pelanggan. Gunakan Kasir Langsung.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return redirect()->to(role_home_url($role))
            ->with('error', 'Akun Owner/Admin tidak dapat melakukan pemesanan di halaman pelanggan. Gunakan akun Member atau fitur Kasir Langsung.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
