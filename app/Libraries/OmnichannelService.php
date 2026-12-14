<?php

namespace App\Libraries;

use App\Models\EmailLogModel;
use App\Models\NotificationModel;
use App\Models\OmnichannelMessageModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * Mengelola Omnichannel Inbox terpadu (Form Kontak Web, Live Chat, WA, Email, Instagram).
 */
class OmnichannelService
{
    public function ensureLiveChatToken(): string
    {
        $token = (string) session()->get('live_chat_token');
        if ($token === '') {
            $token = bin2hex(random_bytes(16));
            session()->set('live_chat_token', $token);
        }
        return $token;
    }

    private function notifyStaffIncoming(string $channelLabel, string $senderName, string $snippet): void
    {
        $notif = new NotificationModel();
        $title = "Pesan {$channelLabel} Baru";
        $msg   = "{$senderName}: " . mb_substr($snippet, 0, 140);
        $notif->pushForRole('cs', $title, $msg, 'cs/inbox', 'info');
        $notif->pushForRole('admin', $title, $msg, 'admin/inbox', 'info');
        $notif->pushForRole('owner', $title, $msg, 'owner/inbox', 'info');
    }

    public function submitPublicContact(IncomingRequest $request): array
    {
        $name    = trim((string) $request->getPost('sender_name'));
        $contact = trim((string) $request->getPost('sender_contact'));
        $subject = trim((string) $request->getPost('subject'));
        $message = trim((string) $request->getPost('message'));
        $channel = trim((string) ($request->getPost('channel') ?: 'contact_form'));

        if ($name === '' || $contact === '' || $message === '') {
            return ['ok' => false, 'message' => 'Nama, kontak (Email/No. WA), dan isi pesan wajib diisi.'];
        }

        if (! array_key_exists($channel, OmnichannelMessageModel::CHANNELS)) {
            $channel = 'contact_form';
        }

        $isLoggedCustomer = session()->get('is_logged_in') && session()->get('user_role') === 'customer';
        $userId           = $isLoggedCustomer ? (int) session('user_id') : null;

        if (! $userId) {
            $matched = (new ComplaintService())->resolveCustomerByContact(
                str_contains($contact, '@') ? $contact : null,
                ! str_contains($contact, '@') ? $contact : null
            );
            $userId = $matched ? (int) $matched['id'] : null;
        }

        $id = (int) (new OmnichannelMessageModel())->insert([
            'user_id'        => $userId,
            'channel'        => $channel,
            'direction'      => 'inbound',
            'sender_name'    => mb_substr($name, 0, 120),
            'sender_contact' => mb_substr($contact, 0, 150),
            'subject'        => mb_substr($subject !== '' ? $subject : 'Pesan dari Halaman Kontak', 0, 160),
            'message'        => $message,
            'status'         => 'unread',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $this->notifyStaffIncoming(OmnichannelMessageModel::CHANNELS[$channel]['label'], $name, $message);
        ActivityLogger::record('omnichannel', 'contact_form', "Pesan masuk dari {$name} ({$contact}) via {$channel}.", 'omnichannel_messages', $id);

        return ['ok' => true, 'message' => 'Pesan Anda berhasil dikirim! Tim CS Seblak Nyemil Nyempil akan segera membalasnya.'];
    }

    public function sendLiveChat(IncomingRequest $request): array
    {
        $message = trim((string) $request->getPost('message'));
        if ($message === '') {
            return ['ok' => false, 'message' => 'Tulis pesan terlebih dahulu.'];
        }

        $isCustomer = session()->get('is_logged_in') && session()->get('user_role') === 'customer';
        $userId     = $isCustomer ? (int) session('user_id') : null;
        $token      = $this->ensureLiveChatToken();

        $senderName    = $isCustomer ? (string) session('user_name') : trim((string) ($request->getPost('sender_name') ?: 'Pengunjung Web'));
        $senderContact = $isCustomer ? (string) session('user_email') : trim((string) ($request->getPost('sender_contact') ?: 'Live Chat Tamu'));

        if (! $userId && str_contains($senderContact, '@')) {
            $matched = (new ComplaintService())->resolveCustomerByContact($senderContact, null);
            $userId  = $matched ? (int) $matched['id'] : null;
        }

        $id = (int) (new OmnichannelMessageModel())->insert([
            'user_id'        => $userId,
            'channel'        => 'live_chat',
            'direction'      => 'inbound',
            'sender_name'    => mb_substr($senderName, 0, 120),
            'sender_contact' => mb_substr($senderContact, 0, 150),
            'session_token'  => $token,
            'subject'        => 'Live Chat Web',
            'message'        => $message,
            'status'         => 'unread',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $this->notifyStaffIncoming('Live Chat', $senderName, $message);

        return ['ok' => true, 'id' => $id];
    }

    public function getInboxPageData(array $query): array
    {
        $filters = [
            'channel' => trim((string) ($query['channel'] ?? '')),
            'status'  => trim((string) ($query['status'] ?? '')),
            'q'       => trim((string) ($query['q'] ?? '')),
        ];

        $model = new OmnichannelMessageModel();

        return [
            'messages'   => $model->getInbox($filters, 120),
            'counts'     => $model->countByChannel(),
            'channels'   => OmnichannelMessageModel::CHANNELS,
            'statusMeta' => OmnichannelMessageModel::STATUS_META,
            'customers'  => (new UserModel())->getCustomers(),
            'filters'    => $filters,
        ];
    }

    public function saveInboundOrReply(IncomingRequest $request, int $staffId): array
    {
        $replyToId = (int) $request->getPost('reply_to_id');
        $model     = new OmnichannelMessageModel();

        if ($replyToId > 0) {
            $orig = $model->find($replyToId);
            if (! $orig) {
                return ['ok' => false, 'message' => 'Pesan sumber tidak ditemukan.'];
            }
            $replyText = trim((string) $request->getPost('message'));
            if ($replyText === '') {
                return ['ok' => false, 'message' => 'Isi balasan tidak boleh kosong.'];
            }

            $outId = (int) $model->insert([
                'user_id'        => $orig['user_id'] ? (int) $orig['user_id'] : null,
                'channel'        => $orig['channel'],
                'direction'      => 'outbound',
                'sender_name'    => (string) (session('user_name') ?: 'Tim CS Seblak Nyemil Nyempil'),
                'sender_contact' => $orig['sender_contact'],
                'session_token'  => $orig['session_token'],
                'subject'        => 'Re: ' . ($orig['subject'] ?: 'Pesan Pelanggan'),
                'message'        => $replyText,
                'status'         => 'replied',
                'replied_by'     => $staffId,
                'complaint_id'   => $orig['complaint_id'] ? (int) $orig['complaint_id'] : null,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            $model->update($replyToId, ['status' => 'replied', 'replied_by' => $staffId]);

            if (! empty($orig['user_id'])) {
                (new NotificationModel())->pushForUser(
                    (int) $orig['user_id'],
                    'Balasan CS (' . (OmnichannelMessageModel::CHANNELS[$orig['channel']]['label'] ?? $orig['channel']) . ')',
                    mb_substr($replyText, 0, 180),
                    'kontak',
                    'success'
                );
            }

            if (in_array($orig['channel'], ['email', 'contact_form'], true) && str_contains((string) $orig['sender_contact'], '@')) {
                (new EmailLogModel())->insert([
                    'user_id'         => $orig['user_id'] ? (int) $orig['user_id'] : null,
                    'trigger_type'    => 'omnichannel_reply',
                    'recipient_email' => $orig['sender_contact'],
                    'subject'         => 'Re: ' . ($orig['subject'] ?: 'Pesan Anda di Seblak Nyemil Nyempil'),
                    'body_html'       => '<p>Halo <strong>' . esc($orig['sender_name']) . '</strong>,</p><p>' . nl2br(esc($replyText)) . '</p>',
                    'delivery_mode'   => 'outbox_sim',
                    'status'          => 'simulated',
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }

            ActivityLogger::record('omnichannel', 'reply', "Membalas pesan {$orig['channel']} untuk {$orig['sender_name']}.", 'omnichannel_messages', $outId);

            return ['ok' => true, 'message' => 'Balasan berhasil dikirim dan tersimpan di Inbox Terpadu.'];
        }

        // Input pesan masuk dari saluran eksternal (WhatsApp / Instagram / Email)
        $channel    = trim((string) ($request->getPost('channel') ?: 'whatsapp'));
        $senderName = trim((string) $request->getPost('sender_name'));
        $contact    = trim((string) $request->getPost('sender_contact'));
        $subject    = trim((string) $request->getPost('subject'));
        $message    = trim((string) $request->getPost('message'));
        $userIdPost = (int) $request->getPost('user_id');

        if (! array_key_exists($channel, OmnichannelMessageModel::CHANNELS)) {
            $channel = 'whatsapp';
        }
        if ($message === '') {
            return ['ok' => false, 'message' => 'Isi pesan wajib diisi.'];
        }

        $matched = null;
        if ($userIdPost > 0) {
            $matched = (new UserModel())->where('role', 'customer')->find($userIdPost);
        } elseif ($contact !== '') {
            $matched = (new ComplaintService())->resolveCustomerByContact(
                str_contains($contact, '@') ? $contact : null,
                ! str_contains($contact, '@') ? $contact : null
            );
        }

        if ($senderName === '' && $matched) {
            $senderName = $matched['name'];
        }
        if ($contact === '' && $matched) {
            $contact = $matched['phone'] ?: $matched['email'];
        }
        if ($senderName === '') {
            return ['ok' => false, 'message' => 'Nama pengirim wajib diisi (atau pilih member).'];
        }

        $id = (int) $model->insert([
            'user_id'        => $matched ? (int) $matched['id'] : null,
            'channel'        => $channel,
            'direction'      => 'inbound',
            'sender_name'    => mb_substr($senderName, 0, 120),
            'sender_contact' => mb_substr($contact, 0, 150),
            'subject'        => mb_substr($subject !== '' ? $subject : 'Pesan ' . strtoupper($channel), 0, 160),
            'message'        => $message,
            'status'         => 'unread',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $this->notifyStaffIncoming(OmnichannelMessageModel::CHANNELS[$channel]['label'], $senderName, $message);
        ActivityLogger::record('omnichannel', 'log_inbound', "Mencatat pesan masuk {$channel} dari {$senderName}.", 'omnichannel_messages', $id);

        $matchNote = $matched ? " Terhubung otomatis ke profil pelanggan {$matched['name']}." : '';
        return ['ok' => true, 'message' => 'Pesan masuk berhasil dicatat ke Inbox Terpadu.' . $matchNote];
    }

    public function convertToComplaint(int $msgId, int $staffId, string $baseRoute): array
    {
        $model = new OmnichannelMessageModel();
        $msg   = $model->find($msgId);
        if (! $msg) {
            return ['ok' => false, 'message' => 'Pesan omnichannel tidak ditemukan.'];
        }
        if (! empty($msg['complaint_id'])) {
            return ['ok' => true, 'message' => 'Pesan ini sudah terhubung dengan tiket komplain.', 'redirect' => site_url($baseRoute . '/komplain/' . $msg['complaint_id'])];
        }

        $userId = $msg['user_id'] ? (int) $msg['user_id'] : null;
        if (! $userId) {
            $matched = (new ComplaintService())->resolveCustomerByContact(
                str_contains((string) $msg['sender_contact'], '@') ? $msg['sender_contact'] : null,
                ! str_contains((string) $msg['sender_contact'], '@') ? $msg['sender_contact'] : null
            );
            $userId = $matched ? (int) $matched['id'] : null;
        }

        if (! $userId) {
            return ['ok' => false, 'message' => 'Pengirim belum terdaftar sebagai member. Tambahkan/pilih data pelanggannya dulu di Data Pelanggan sebelum eskalasi ke tiket komplain.'];
        }

        $compChannel = match ($msg['channel']) {
            'whatsapp'  => 'whatsapp',
            'instagram' => 'instagram',
            'email'     => 'email',
            default     => 'web',
        };

        $res = (new ComplaintService())->createTicket([
            'user_id'     => $userId,
            'channel'     => $compChannel,
            'category'    => 'Pesanan & Menu',
            'subject'     => $msg['subject'] ?: 'Eskalasi Pesan ' . strtoupper($msg['channel']),
            'description' => $msg['message'],
            'priority'    => 'normal',
        ], null, $staffId);

        if (! $res['ok']) {
            return $res;
        }

        $model->update($msgId, [
            'user_id'      => $userId,
            'complaint_id' => (int) $res['complaint_id'],
            'status'       => 'resolved',
            'replied_by'   => $staffId,
        ]);

        return [
            'ok'       => true,
            'message'  => $res['message'],
            'redirect' => site_url($baseRoute . '/komplain/' . $res['complaint_id']),
        ];
    }
}
