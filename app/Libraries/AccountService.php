<?php

namespace App\Libraries;

use App\Models\NotificationModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\IncomingRequest;

class AccountService
{
    public function saveAccount(
        IncomingRequest $request,
        ?int $userId = null,
        bool $requirePhone = false,
        bool $requireAddress = false,
        bool $requirePasswordOnCreate = false,
        string $defaultCreatePassword = 'user123',
        string $defaultRole = 'customer',
        bool $notifyStaffOnCreate = false
    ): array {
        $data = [
            'username'   => trim((string) $request->getPost('username')),
            'email'      => trim((string) $request->getPost('email')),
            'name'       => trim((string) $request->getPost('name')),
            'phone'      => trim((string) $request->getPost('phone')),
            'address'    => trim((string) $request->getPost('address')),
            'birth_date' => trim((string) $request->getPost('birth_date')),
            'password'   => (string) $request->getPost('password'),
        ];

        $uniqueUser  = $userId ? "is_unique[users.username,id,{$userId}]" : 'is_unique[users.username]';
        $uniqueEmail = $userId ? "is_unique[users.email,id,{$userId}]" : 'is_unique[users.email]';

        $rules = [
            'username'   => "required|min_length[3]|max_length[50]|alpha_numeric_punct|{$uniqueUser}",
            'email'      => "required|valid_email|max_length[150]|{$uniqueEmail}",
            'name'       => 'required|min_length[3]|max_length[120]',
            'phone'      => $requirePhone ? 'required|min_length[8]|max_length[25]' : 'permit_empty|min_length[8]|max_length[25]',
            'address'    => $requireAddress ? 'required|min_length[5]' : 'permit_empty',
            'birth_date' => 'permit_empty|valid_date[Y-m-d]',
        ];

        if ($userId === null && $requirePasswordOnCreate) {
            $rules['password'] = 'required|min_length[6]';
        } elseif ($data['password'] !== '') {
            $rules['password'] = 'min_length[6]';
        }

        $validation = service('validation');
        $validation->reset();
        $validation->setRules($rules);

        if (! $validation->run($data)) {
            return ['ok' => false, 'errors' => $validation->getErrors()];
        }

        $model = new UserModel();
        if ($userId !== null && ! $model->find($userId)) {
            return ['ok' => false, 'errors' => ['Akun pengguna tidak ditemukan.']];
        }

        $payload = [
            'username'   => $data['username'],
            'email'      => $data['email'],
            'name'       => $data['name'],
            'phone'      => $data['phone'],
            'address'    => $data['address'],
            'birth_date' => $data['birth_date'] !== '' ? $data['birth_date'] : null,
        ];

        if ($userId === null) {
            $rawPwd                   = $requirePasswordOnCreate ? $data['password'] : ($data['password'] !== '' ? $data['password'] : $defaultCreatePassword);
            $payload['password_hash'] = password_hash($rawPwd, PASSWORD_DEFAULT);
            $payload['role']          = $defaultRole;
            $payload['is_active']     = 1;
            $model->insert($payload);
            $newId         = (int) $model->getInsertID();
            $payload['id'] = $newId;

            if ($notifyStaffOnCreate && $defaultRole === 'customer') {
                $notif = new NotificationModel();
                $notif->pushForRole('admin', 'Pelanggan Baru Terdaftar', $payload['name'] . ' (@' . $payload['username'] . ') bergabung sebagai member.', 'admin/pelanggan/' . $newId, 'info');
                $notif->pushForRole('owner', 'Pelanggan Baru Terdaftar', $payload['name'] . ' (@' . $payload['username'] . ') bergabung sebagai member.', 'owner/pelanggan/' . $newId, 'info');
                $notif->pushForRole('cs', 'Pelanggan Baru Terdaftar', $payload['name'] . ' (@' . $payload['username'] . ') siap ditindaklanjuti.', 'cs/pelanggan/' . $newId, 'info');
            }

            return ['ok' => true, 'user' => $payload];
        }

        if ($data['password'] !== '') {
            $payload['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $model->update($userId, $payload);
        $payload['id'] = $userId;

        if ((int) session('user_id') === $userId) {
            session()->set([
                'user_username' => $payload['username'],
                'user_name'     => $payload['name'],
                'user_email'    => $payload['email'],
            ]);
        }

        return ['ok' => true, 'user' => $payload];
    }
}
