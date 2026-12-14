<?php

namespace App\Libraries;

use App\Models\ComplaintModel;
use App\Models\ComplaintReplyModel;
use App\Models\EmailLogModel;
use App\Models\InteractionModel;
use App\Models\NotificationModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * Mengelola tiket komplain pelanggan, notifikasi otomatis,
 * pencocokan pelanggan lintas kanal (WA/IG/Email -> 1 user_id), serta penggabungan tiket.
 */
class ComplaintService
{
    /**
     * Mencocokkan kontak lintas kanal (Instagram, WhatsApp, Email) ke 1 profil pelanggan terdaftar.
     */
    public function resolveCustomerByContact(?string $email, ?string $phone): ?array
    {
        $userModel = new UserModel();
        $email     = strtolower(trim((string) $email));
        if ($email !== '') {
            $byEmail = $userModel->where('role', 'customer')
                ->where('LOWER(email)', $email)
                ->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits !== '' && strlen($digits) >= 8) {
            $tail = substr($digits, -9);
            $rows = $userModel->where('role', 'customer')->findAll();
            foreach ($rows as $row) {
                $rowDigits = preg_replace('/\D+/', '', (string) ($row['phone'] ?? ''));
                if ($rowDigits !== '' && (str_ends_with($rowDigits, $tail) || $rowDigits === $digits)) {
                    return $row;
                }
            }
        }

        return null;
    }

    public function handleAttachmentUpload(IncomingRequest $request): array
    {
        $file = $request->getFile('attachment');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null, 'error' => null];
        }
        if (! $file->isValid() || $file->hasMoved()) {
            return ['ok' => false, 'path' => null, 'error' => 'Gagal mengunggah foto lampiran komplain.'];
        }
        $ext = strtolower($file->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Lampiran komplain harus berupa gambar JPG/PNG/WEBP.'];
        }

        $dir = FCPATH . 'uploads/complaints';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $file->getRandomName();
        $file->move($dir, $name);

        return ['ok' => true, 'path' => 'uploads/complaints/' . $name, 'error' => null];
    }

    public function createTicket(array $input, ?string $attachmentPath = null, ?int $staffActorId = null): array
    {
        $userId      = (int) ($input['user_id'] ?? 0);
        $orderId     = ! empty($input['order_id']) ? (int) $input['order_id'] : null;
        $channel     = (string) ($input['channel'] ?? 'web');
        $category    = trim((string) ($input['category'] ?? 'Pesanan & Menu'));
        $subject     = trim((string) ($input['subject'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $priority    = (string) ($input['priority'] ?? 'normal');

        $customer = (new UserModel())->where('role', 'customer')->find($userId);
        if (! $customer) {
            return ['ok' => false, 'message' => 'Profil pelanggan tidak ditemukan.'];
        }
        if ($subject === '' || $description === '') {
            return ['ok' => false, 'message' => 'Judul masalah dan deskripsi keluhan wajib diisi.'];
        }

        if ($orderId !== null) {
            $ord = (new OrderModel())->where('id', $orderId)->where('user_id', $userId)->first();
            if (! $ord) {
                $orderId = null;
            }
        }

        if (! array_key_exists($channel, ComplaintModel::CHANNELS)) {
            $channel = 'web';
        }
        if (! array_key_exists($priority, ComplaintModel::PRIORITIES)) {
            $priority = 'normal';
        }

        $complaintModel = new ComplaintModel();
        $ticketCode     = $complaintModel->generateTicketCode();
        $complaintId    = (int) $complaintModel->insert([
            'ticket_code'     => $ticketCode,
            'user_id'         => $userId,
            'order_id'        => $orderId,
            'channel'         => $channel,
            'category'        => mb_substr($category !== '' ? $category : 'Pesanan & Menu', 0, 60),
            'subject'         => mb_substr($subject, 0, 160),
            'description'     => $description,
            'attachment_path' => $attachmentPath,
            'priority'        => $priority,
            'status'          => 'terbuka',
            'assigned_to'     => $staffActorId,
        ]);

        // 1. Catat otomatis ke Jejak Interaksi Pelanggan
        (new InteractionModel())->insert([
            'user_id'          => $userId,
            'staff_id'         => $staffActorId,
            'channel'          => $channel === 'outlet' ? 'outlet' : $channel,
            'interaction_type' => 'komplain',
            'subject'          => "[{$ticketCode}] " . mb_substr($subject, 0, 130),
            'notes'            => $description,
            'status'           => 'open',
        ]);

        // 2. Notifikasi real-time otomatis untuk Admin, CS, dan Owner
        $notif      = new NotificationModel();
        $notifTitle = "Komplain Baru {$ticketCode}";
        $notifMsg   = "{$customer['name']} melapor via " . (ComplaintModel::CHANNELS[$channel] ?? $channel) . ": {$subject}";
        $notif->pushForRole('admin', $notifTitle, $notifMsg, 'admin/komplain/' . $complaintId, 'warning');
        $notif->pushForRole('cs', $notifTitle, $notifMsg, 'cs/komplain/' . $complaintId, 'warning');
        $notif->pushForRole('owner', $notifTitle, $notifMsg, 'owner/komplain/' . $complaintId, 'info');

        // 3. Notifikasi konfirmasi ke pelanggan
        $notif->pushForUser(
            $userId,
            "Tiket Komplain {$ticketCode} Diterima",
            'Keluhan Anda telah masuk ke sistem kami dan akan segera ditindaklanjuti oleh tim CS.',
            'user/komplain/' . $complaintId,
            'info'
        );

        // 4. Catat alert email otomatis di email_logs
        $store = store_profile_cached();
        (new EmailLogModel())->insert([
            'user_id'         => $userId,
            'order_id'        => $orderId,
            'trigger_type'    => 'complaint_alert',
            'recipient_email' => $store['contact_email'] ?? 'halo@seblaknyempil.id',
            'subject'         => "[Seblak Nyemil Nyempil] Tiket Komplain {$ticketCode} - {$customer['name']}",
            'body_html'       => '<p><strong>Tiket Baru:</strong> ' . esc($ticketCode) . '</p><p><strong>Pelanggan:</strong> ' . esc($customer['name']) . ' (' . esc($customer['customer_category'] ?? 'Baru') . ')</p><p><strong>Saluran:</strong> ' . esc($channel) . '</p><p><strong>Keluhan:</strong> ' . nl2br(esc($description)) . '</p>',
            'delivery_mode'   => 'outbox_sim',
            'status'          => 'simulated',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        // 5. Audit log keamanan
        ActivityLogger::record(
            'complaint',
            'create',
            "Tiket komplain {$ticketCode} dibuat untuk {$customer['name']} melalui saluran " . strtoupper($channel) . '.',
            'complaints',
            $complaintId,
            ['order_id' => $orderId, 'priority' => $priority]
        );

        return [
            'ok'           => true,
            'complaint_id' => $complaintId,
            'ticket_code'  => $ticketCode,
            'message'      => "Tiket komplain {$ticketCode} berhasil dibuat dan notifikasi telah dikirim.",
        ];
    }

    public function addReply(int $complaintId, int $senderId, string $senderRole, string $message, string $channel = 'web', ?string $nextStatus = null): array
    {
        $complaintModel = new ComplaintModel();
        $ticket         = $complaintModel->getDetail($complaintId);
        if (! $ticket) {
            return ['ok' => false, 'message' => 'Tiket komplain tidak ditemukan.'];
        }

        $message = trim($message);
        if ($message === '') {
            return ['ok' => false, 'message' => 'Isi balasan komplain tidak boleh kosong.'];
        }

        (new ComplaintReplyModel())->insert([
            'complaint_id' => $complaintId,
            'sender_id'    => $senderId,
            'sender_role'  => $senderRole,
            'channel'      => $channel,
            'message'      => $message,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $notif = new NotificationModel();
        if ($senderRole !== 'customer') {
            $statusUpdate = [];
            if ($nextStatus && array_key_exists($nextStatus, ComplaintModel::STATUS_META)) {
                $statusUpdate['status'] = $nextStatus;
                if ($nextStatus === 'selesai') {
                    $statusUpdate['resolved_at'] = date('Y-m-d H:i:s');
                }
            } elseif ($ticket['status'] === 'terbuka') {
                $statusUpdate['status'] = 'diproses';
            }
            if (empty($ticket['assigned_to'])) {
                $statusUpdate['assigned_to'] = $senderId;
            }
            if (! empty($statusUpdate)) {
                $complaintModel->update($complaintId, $statusUpdate);
            }

            $notif->pushForUser(
                (int) $ticket['user_id'],
                "Balasan Komplain {$ticket['ticket_code']}",
                mb_substr($message, 0, 200),
                'user/komplain/' . $complaintId,
                'success'
            );

            if (! empty($ticket['customer_email'])) {
                (new EmailLogModel())->insert([
                    'user_id'         => (int) $ticket['user_id'],
                    'order_id'        => $ticket['order_id'] ? (int) $ticket['order_id'] : null,
                    'trigger_type'    => 'complaint_reply',
                    'recipient_email' => $ticket['customer_email'],
                    'subject'         => "[Seblak Nyemil Nyempil] Update Tiket Komplain {$ticket['ticket_code']}",
                    'body_html'       => '<p>Halo <strong>' . esc($ticket['customer_name']) . '</strong>,</p><p>Tim kami membalas tiket <strong>' . esc($ticket['ticket_code']) . '</strong>:</p><blockquote>' . nl2br(esc($message)) . '</blockquote>',
                    'delivery_mode'   => 'outbox_sim',
                    'status'          => 'simulated',
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }
        } else {
            if ($ticket['status'] === 'selesai') {
                $complaintModel->update($complaintId, ['status' => 'diproses', 'resolved_at' => null]);
            }
            $notifMsg = ($ticket['customer_name'] ?? 'Pelanggan') . ' membalas tiket ' . $ticket['ticket_code'] . ': ' . mb_substr($message, 0, 120);
            $notif->pushForRole('admin', "Balasan {$ticket['ticket_code']}", $notifMsg, 'admin/komplain/' . $complaintId, 'info');
            $notif->pushForRole('cs', "Balasan {$ticket['ticket_code']}", $notifMsg, 'cs/komplain/' . $complaintId, 'info');
            $notif->pushForRole('owner', "Balasan {$ticket['ticket_code']}", $notifMsg, 'owner/komplain/' . $complaintId, 'info');
        }

        ActivityLogger::record('complaint', 'reply', "Balasan baru pada tiket {$ticket['ticket_code']} oleh role {$senderRole}.", 'complaints', $complaintId);

        return ['ok' => true, 'message' => 'Balasan komplain berhasil dikirim.'];
    }

    public function updateStatus(int $complaintId, string $status, ?int $assignedTo = null, ?string $priority = null): array
    {
        if (! array_key_exists($status, ComplaintModel::STATUS_META)) {
            return ['ok' => false, 'message' => 'Status komplain tidak valid.'];
        }

        $complaintModel = new ComplaintModel();
        $ticket         = $complaintModel->find($complaintId);
        if (! $ticket) {
            return ['ok' => false, 'message' => 'Tiket komplain tidak ditemukan.'];
        }

        $payload = [
            'status'      => $status,
            'resolved_at' => $status === 'selesai' ? date('Y-m-d H:i:s') : null,
        ];
        if ($assignedTo !== null && $assignedTo > 0) {
            $payload['assigned_to'] = $assignedTo;
        }
        if ($priority !== null && array_key_exists($priority, ComplaintModel::PRIORITIES)) {
            $payload['priority'] = $priority;
        }

        $complaintModel->update($complaintId, $payload);

        $stLabel = ComplaintModel::STATUS_META[$status]['label'];
        (new NotificationModel())->pushForUser(
            (int) $ticket['user_id'],
            "Status Tiket {$ticket['ticket_code']}: {$stLabel}",
            "Status komplain '{$ticket['subject']}' diperbarui menjadi {$stLabel}.",
            'user/komplain/' . $complaintId,
            $status === 'selesai' ? 'success' : 'info'
        );

        ActivityLogger::record(
            'complaint',
            'update_status',
            "Status tiket {$ticket['ticket_code']} diubah menjadi {$stLabel}.",
            'complaints',
            $complaintId,
            ['status' => [$ticket['status'], $status]]
        );

        return ['ok' => true, 'message' => "Status tiket {$ticket['ticket_code']} diperbarui menjadi {$stLabel}."];
    }

    /**
     * Menggabungkan tiket komplain berulang dari pelanggan yang sama lintas saluran (IG/WA/Email) menjadi 1 thread aktif.
     */
    public function mergeTickets(int $sourceId, int $targetId, int $staffId): array
    {
        if ($sourceId <= 0 || $targetId <= 0 || $sourceId === $targetId) {
            return ['ok' => false, 'message' => 'Pilih tiket tujuan yang berbeda untuk penggabungan.'];
        }

        $complaintModel = new ComplaintModel();
        $source         = $complaintModel->find($sourceId);
        $target         = $complaintModel->find($targetId);

        if (! $source || ! $target) {
            return ['ok' => false, 'message' => 'Tiket sumber atau tujuan tidak ditemukan.'];
        }
        if ((int) $source['user_id'] !== (int) $target['user_id']) {
            return ['ok' => false, 'message' => 'Hanya tiket dari pelanggan yang sama yang dapat digabungkan.'];
        }

        $replyModel = new ComplaintReplyModel();
        $replyModel->insert([
            'complaint_id' => $targetId,
            'sender_id'    => (int) $source['user_id'],
            'sender_role'  => 'customer',
            'channel'      => $source['channel'],
            'message'      => "[Digabung dari {$source['ticket_code']} • Saluran " . strtoupper($source['channel']) . "]\nTopik: {$source['subject']}\n{$source['description']}",
            'created_at'   => $source['created_at'] ?? date('Y-m-d H:i:s'),
        ]);

        foreach ($replyModel->where('complaint_id', $sourceId)->orderBy('id', 'ASC')->findAll() as $r) {
            $replyModel->insert([
                'complaint_id' => $targetId,
                'sender_id'    => $r['sender_id'],
                'sender_role'  => $r['sender_role'],
                'channel'      => $r['channel'],
                'message'      => "[Arsip {$source['ticket_code']}] " . $r['message'],
                'created_at'   => $r['created_at'],
            ]);
        }

        $complaintModel->update($sourceId, [
            'status'      => 'selesai',
            'resolved_at' => date('Y-m-d H:i:s'),
            'subject'     => mb_substr('[Digabung ke ' . $target['ticket_code'] . '] ' . $source['subject'], 0, 160),
        ]);

        ActivityLogger::record(
            'complaint',
            'merge',
            "Menggabungkan tiket {$source['ticket_code']} (saluran {$source['channel']}) ke {$target['ticket_code']}.",
            'complaints',
            $targetId,
            ['merged_source' => $source['ticket_code']]
        );

        return ['ok' => true, 'message' => "Tiket {$source['ticket_code']} berhasil digabungkan ke {$target['ticket_code']} dalam 1 profil pelanggan."];
    }

    public function getManageListData(array $query): array
    {
        $filters = [
            'status'  => trim((string) ($query['status'] ?? '')),
            'channel' => trim((string) ($query['channel'] ?? '')),
            'q'       => trim((string) ($query['q'] ?? '')),
        ];

        $model = new ComplaintModel();

        return [
            'complaints' => $model->getList($filters, 120),
            'counts'     => $model->countByStatus(),
            'filters'    => $filters,
            'customers'  => (new UserModel())->getCustomers(),
            'channels'   => ComplaintModel::CHANNELS,
            'categories' => ComplaintModel::CATEGORIES,
            'priorities' => ComplaintModel::PRIORITIES,
            'statusMeta' => ComplaintModel::STATUS_META,
        ];
    }

    public function getDetailViewData(int $id): ?array
    {
        $model  = new ComplaintModel();
        $ticket = $model->getDetail($id);
        if (! $ticket) {
            return null;
        }

        $peers = $model->where('user_id', (int) $ticket['user_id'])
            ->where('id !=', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        return [
            'ticket'      => $ticket,
            'replies'     => (new ComplaintReplyModel())->getByComplaint($id),
            'statusMeta'  => ComplaintModel::STATUS_META,
            'priorities'  => ComplaintModel::PRIORITIES,
            'channels'    => ComplaintModel::CHANNELS,
            'staffList'   => (new UserModel())->getActiveStaffByRoles(['owner', 'admin', 'cs']),
            'peerTickets' => $peers,
        ];
    }

    /**
     * Mencatat komplain yang masuk lewat WA / Instagram / Email dengan pencocokan otomatis ke 1 profil pelanggan.
     */
    public function createCrossChannelTicket(IncomingRequest $request, int $staffId): array
    {
        $selectedUserId = (int) $request->getPost('user_id');
        $contactEmail   = trim((string) $request->getPost('contact_email'));
        $contactPhone   = trim((string) $request->getPost('contact_phone'));

        $matched = null;
        if ($selectedUserId > 0) {
            $matched = (new UserModel())->where('role', 'customer')->find($selectedUserId);
        }
        if (! $matched) {
            $matched = $this->resolveCustomerByContact($contactEmail, $contactPhone);
        }

        if (! $matched) {
            return ['ok' => false, 'message' => 'Pelanggan tidak ditemukan dari email/HP maupun pilihan daftar member. Pilih pelanggan terdaftar terlebih dahulu.'];
        }

        $res = $this->createTicket([
            'user_id'     => (int) $matched['id'],
            'order_id'    => $request->getPost('order_id'),
            'channel'     => $request->getPost('channel') ?: 'whatsapp',
            'category'    => $request->getPost('category') ?: 'Pesanan & Menu',
            'subject'     => $request->getPost('subject'),
            'description' => $request->getPost('description'),
            'priority'    => $request->getPost('priority') ?: 'normal',
        ], null, $staffId);

        if ($res['ok']) {
            $res['message'] .= " Terhubung otomatis ke 1 profil pelanggan: {$matched['name']}.";
        }

        return $res;
    }
}
