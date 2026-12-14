<?php

namespace App\Controllers;

use App\Libraries\AccountService;
use App\Libraries\ActivityLogger;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function index()
    {
        if (session()->get('is_logged_in')) {
            return redirect()->to(role_home_url(session()->get('user_role')));
        }
        return redirect()->to(site_url('user/katalog'));
    }

    public function login()
    {
        if (session()->get('is_logged_in')) {
            return redirect()->to(role_home_url(session()->get('user_role')));
        }

        return view('auth/login', [
            'title' => 'Login Sistem - Seblak Nyemil Nyempil',
        ]);
    }

    public function attemptLogin()
    {
        $identity = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($identity === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $userModel = new UserModel();
        $user      = $userModel->findByLogin($identity);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            ActivityLogger::record('auth', 'login_failed', 'Percobaan login gagal untuk identitas: ' . $identity, 'users', $user ? (int) $user['id'] : null);
            return redirect()->back()->withInput()->with('error', 'Username atau password salah.');
        }

        if ((int) ($user['is_active'] ?? 1) !== 1) {
            ActivityLogger::record(
                'auth',
                'login_blocked',
                'Login ditolak karena akun ' . $user['name'] . ' (@' . $user['username'] . ') berstatus nonaktif.',
                'users',
                (int) $user['id'],
                [],
                (int) $user['id'],
                $user['name'],
                $user['role']
            );
            return redirect()->back()->withInput()->with('error', 'Akun Anda berstatus nonaktif. Hubungi Owner atau Admin untuk informasi lebih lanjut.');
        }

        $userModel->update((int) $user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        $redirectAfter = (string) (session()->get('redirect_after_login') ?? '');
        session()->remove('redirect_after_login');

        session()->regenerate(true);
        session()->set([
            'is_logged_in'  => true,
            'user_id'       => (int) $user['id'],
            'user_username' => $user['username'],
            'user_name'     => $user['name'],
            'user_email'    => $user['email'],
            'user_role'     => $user['role'],
        ]);

        ActivityLogger::record(
            'auth',
            'login',
            $user['name'] . ' (@' . $user['username'] . ') masuk ke sistem.',
            'users',
            (int) $user['id']
        );

        if ($user['role'] !== 'customer') {
            session()->remove('cart');
            $resp = redirect()->to(role_home_url($user['role']));
            if ($redirectAfter !== '') {
                return $resp->with('info', 'Anda login sebagai ' . ucfirst($user['role']) . '. Checkout pelanggan hanya untuk akun Member; gunakan menu Kasir Langsung untuk transaksi outlet.');
            }
            return $resp;
        }

        $cartModel = new \App\Models\CustomerCartModel();
        $sessCart  = session()->get('cart') ?? [];
        if (! empty($sessCart)) {
            $cartModel->syncUserCart((int) $user['id'], $sessCart);
        } else {
            $cartModel->ensureTable();
            $saved = $cartModel->where('user_id', (int) $user['id'])->first();
            if ($saved && ! empty($saved['cart_json'])) {
                $decoded = json_decode((string) $saved['cart_json'], true);
                if (is_array($decoded) && ! empty($decoded)) {
                    $restored = [];
                    foreach ($decoded as $item) {
                        if (! empty($item['key'])) {
                            $restored[(string) $item['key']] = $item;
                        }
                    }
                    if (! empty($restored)) {
                        session()->set('cart', $restored);
                    }
                }
            }
        }

        if ($redirectAfter !== '' && str_starts_with($redirectAfter, 'user/')) {
            return redirect()->to(site_url($redirectAfter));
        }

        return redirect()->to(role_home_url($user['role']));
    }

    public function register()
    {
        if (session()->get('is_logged_in')) {
            return redirect()->to(role_home_url(session()->get('user_role')));
        }

        return view('auth/register', [
            'title' => 'Daftar Member - Seblak Nyemil Nyempil',
        ]);
    }

    public function attemptRegister()
    {
        $res = (new AccountService())->saveAccount($this->request, null, true, true, true, 'user123', 'customer', true);
        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('errors', $res['errors']);
        }

        ActivityLogger::record(
            'auth',
            'register',
            'Registrasi member baru: ' . $res['user']['name'] . ' (@' . $res['user']['username'] . ').',
            'users',
            (int) $res['user']['id'],
            [],
            (int) $res['user']['id'],
            $res['user']['name'],
            'customer'
        );

        return redirect()->to(site_url('login'))
            ->with('success', 'Registrasi member berhasil! Silakan login dengan akun Anda.');
    }

    public function account()
    {
        if (session('user_role') === 'customer') {
            return redirect()->to(site_url('user/profil'));
        }

        $user = (new UserModel())->find((int) session('user_id'));
        if (! $user) {
            return redirect()->to(site_url('logout'));
        }

        return view('auth/account', [
            'title'     => 'Pengaturan Akun Login',
            'pageTitle' => 'Pengaturan Akun Login',
            'user'      => $user,
        ]);
    }

    public function saveAccount()
    {
        if (session('user_role') === 'customer') {
            return redirect()->to(site_url('user/profil'));
        }

        $userId = (int) session('user_id');
        $res    = (new AccountService())->saveAccount($this->request, $userId);
        if (! $res['ok']) {
            return redirect()->to(site_url('akun'))->withInput()->with('error', implode(' ', $res['errors']));
        }

        return redirect()->to(site_url('akun'))
            ->with('success', 'Data akun login (username/email) berhasil diperbarui.');
    }

    public function logout()
    {
        if (session()->get('is_logged_in')) {
            ActivityLogger::record('auth', 'logout', (string) (session('user_name') ?? 'User') . ' keluar dari sistem.');
        }
        session()->remove(['is_logged_in', 'user_id', 'user_username', 'user_name', 'user_email', 'user_role', 'cart', 'redirect_after_login']);
        session()->regenerate(true);

        return redirect()->to(site_url('login'))->with('success', 'Anda berhasil logout');
    }
}
