<?php

namespace App\Controllers;

use App\Models\NotificationModel;

class NotificationController extends BaseController
{
    public function poll()
    {
        $userId = (int) session('user_id');
        $role   = (string) (session('user_role') ?? 'customer');

        $model = new NotificationModel();
        $rows  = $model->getForUser($userId, $role, 15);
        foreach ($rows as &$row) {
            $row['id']       = (int) $row['id'];
            $row['is_read']  = (int) $row['is_read'];
            $row['full_url'] = ($row['link_url'] ?? '') !== '' ? site_url($row['link_url']) : '';
            $row['time_fmt'] = ! empty($row['created_at']) ? indo_date($row['created_at'], true) : '';
        }

        return $this->response->setJSON([
            'ok'           => true,
            'unread_count' => $model->countUnread($userId, $role),
            'items'        => $rows,
            'csrf_hash'    => csrf_hash(),
        ]);
    }

    public function markRead(int $id)
    {
        $userId = (int) session('user_id');
        $role   = (string) (session('user_role') ?? 'customer');

        $model = new NotificationModel();
        $model->markRead($id, $userId, $role);

        return $this->response->setJSON([
            'ok'           => true,
            'unread_count' => $model->countUnread($userId, $role),
            'csrf_hash'    => csrf_hash(),
        ]);
    }

    public function markAllRead()
    {
        $userId = (int) session('user_id');
        $role   = (string) (session('user_role') ?? 'customer');

        $model = new NotificationModel();
        $model->markAllRead($userId, $role);

        return $this->response->setJSON([
            'ok'           => true,
            'unread_count' => 0,
            'csrf_hash'    => csrf_hash(),
        ]);
    }
}
