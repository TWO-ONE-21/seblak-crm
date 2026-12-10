<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('is_logged_in')) {
            $path = trim(uri_string(), '/');
            if (strtolower($request->getMethod()) === 'get' && $path !== '' && ! str_starts_with($path, 'login') && ! str_starts_with($path, 'logout')) {
                $query = $request->getUri()->getQuery();
                session()->set('redirect_after_login', $path . ($query !== '' ? '?' . $query : ''));
            }

            $msg = str_starts_with($path, 'user/checkout')
                ? 'Silakan login terlebih dahulu (atau daftar member) untuk melanjutkan checkout & pembayaran.'
                : 'Silakan login terlebih dahulu untuk mengakses halaman ini.';

            return redirect()->to(site_url('login'))->with('error', $msg);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
