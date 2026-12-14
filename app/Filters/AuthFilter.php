<?php

namespace App\Filters;

use App\Libraries\ActivityLogger;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('is_logged_in')) {
            if ($request->isAJAX()) {
                return response()->setStatusCode(401)->setJSON([
                    'ok'      => false,
                    'message' => 'Silakan login terlebih dahulu.',
                ]);
            }

            $uri = ltrim((string) $request->getUri()->getPath(), '/');
            if (str_starts_with($uri, 'user/')) {
                session()->set('redirect_after_login', $uri);
            }

            return redirect()->to(site_url('login'))
                ->with('error', 'Silakan login terlebih dahulu untuk melanjutkan.');
        }

        // Validasi status aktif akun secara real-time (memutus akses staff nonaktif seketika)
        $userId = (int) session()->get('user_id');
        $user   = (new UserModel())->select('id, name, role, is_active')->find($userId);

        if (! $user || (int) ($user['is_active'] ?? 1) !== 1) {
            ActivityLogger::record(
                'auth',
                'force_logout',
                'Sesi dihentikan otomatis karena akun berstatus nonaktif atau dihapus.',
                'users',
                $userId
            );

            session()->remove(['is_logged_in', 'user_id', 'user_username', 'user_name', 'user_email', 'user_role', 'cart', 'redirect_after_login']);
            session()->regenerate(true);

            if ($request->isAJAX()) {
                return response()->setStatusCode(401)->setJSON([
                    'ok'      => false,
                    'message' => 'Akun Anda telah dinonaktifkan oleh administrator.',
                ]);
            }

            return redirect()->to(site_url('login'))
                ->with('error', 'Akun Anda telah dinonaktifkan oleh administrator dan sesi Anda telah diputus.');
        }

        // Sinkronkan role terbaru jika terjadi perubahan dari Owner
        if ((string) session()->get('user_role') !== (string) $user['role']) {
            session()->set('user_role', (string) $user['role']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
