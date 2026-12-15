<?php

namespace App\Libraries;

use App\Models\EmailLogModel;
use App\Models\NotificationModel;
use App\Models\RfmAnalyticsModel;
use App\Models\StoreProfileModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\IncomingRequest;
use Config\Services;
use Throwable;

class AutomationService
{
    public const TRIGGER_LABELS = [
        'birthday'          => 'Ucapan Ulang Tahun',
        'inactive_30d'      => 'Win-Back Pasif ≥30 Hari',
        'payment_reminder'  => 'Pengingat Pembayaran',
        'complaint_alert'   => 'Alert Komplain Baru',
        'complaint_reply'   => 'Balasan Tiket Komplain',
        'omnichannel_reply' => 'Balasan Inbox Email',
        'manual_test'       => 'Email Langsung Manual',
    ];

    public static function resolveFromEmail(array $cfg): string
    {
        $fromEmail = trim((string) ($cfg['from_email'] ?? ''));
        $smtpUser  = trim((string) ($cfg['smtp_user'] ?? ''));
        $smtpHost  = strtolower(trim((string) ($cfg['smtp_host'] ?? '')));

        if ($fromEmail === '') {
            return $smtpUser;
        }

        if (
            $smtpUser !== ''
            && filter_var($smtpUser, FILTER_VALIDATE_EMAIL)
            && str_contains($smtpHost, 'gmail')
            && $fromEmail === 'halo@seblaknyempil.id'
        ) {
            return $smtpUser;
        }

        return $fromEmail;
    }

    public function dispatchEmail(
        ?int $userId,
        ?int $orderId,
        string $triggerType,
        string $recipientEmail,
        string $subject,
        string $bodyHtml
    ): array {
        $recipientEmail = trim($recipientEmail);
        if ($recipientEmail === '') {
            return ['ok' => false, 'status' => 'failed', 'mode' => 'outbox_sim'];
        }

        $store        = (new StoreProfileModel())->getProfile();
        $cfg          = (new StoreProfileModel())->getAutomationConfig();
        $deliveryMode = 'outbox_sim';
        $status       = 'simulated';
        $errorMsg     = null;

        if (! empty($cfg['smtp_enabled']) && ! empty($cfg['smtp_host']) && ! empty($cfg['smtp_user']) && ! empty($cfg['smtp_pass'])) {
            $deliveryMode = 'smtp';
            try {
                $email = Services::email();
                $email->clear(true);
                $email->initialize([
                    'protocol'    => 'smtp',
                    'SMTPHost'    => (string) $cfg['smtp_host'],
                    'SMTPPort'    => (int) ($cfg['smtp_port'] ?: 587),
                    'SMTPCrypto'  => (string) ($cfg['smtp_crypto'] ?? 'tls'),
                    'SMTPUser'    => (string) $cfg['smtp_user'],
                    'SMTPPass'    => (string) $cfg['smtp_pass'],
                    'SMTPTimeout' => 8,
                    'mailType'    => 'html',
                    'charset'     => 'UTF-8',
                    'newline'     => "\r\n",
                    'CRLF'        => "\r\n",
                ]);
                $fromEmail = self::resolveFromEmail($cfg);
                $fromName  = ! empty($cfg['from_name']) ? $cfg['from_name'] : ($store['store_name'] ?? 'Seblak Nyemil Nyempil');
                $email->setFrom($fromEmail, $fromName);
                $email->setTo($recipientEmail);
                $email->setSubject($subject);
                $email->setMessage($bodyHtml);

                if ($email->send(false)) {
                    $status = 'sent';
                } else {
                    $status   = 'failed';
                    $errorMsg = mb_substr(strip_tags((string) $email->printDebugger(['headers'])), 0, 500);
                }
            } catch (Throwable $e) {
                $status   = 'failed';
                $errorMsg = mb_substr($e->getMessage(), 0, 500);
            }
        }

        $logId = (int) (new EmailLogModel())->insert([
            'user_id'         => $userId,
            'order_id'        => $orderId,
            'trigger_type'    => $triggerType,
            'recipient_email' => mb_substr($recipientEmail, 0, 150),
            'subject'         => mb_substr($subject, 0, 180),
            'body_html'       => $bodyHtml,
            'delivery_mode'   => $deliveryMode,
            'status'          => $status,
            'error_message'   => $errorMsg,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return [
            'ok'     => $status !== 'failed',
            'log_id' => $logId,
            'status' => $status,
            'mode'   => $deliveryMode,
            'error'  => $errorMsg,
        ];
    }

    private function wrapHtmlEmail(string $heading, string $bodyContent, ?string $ctaUrl = null, string $ctaText = 'Buka Portal Pelanggan'): string
    {
        $store = store_profile_cached();
        $btn   = $ctaUrl
            ? '<p style="margin-top:18px;"><a href="' . esc($ctaUrl) . '" style="display:inline-block;padding:10px 18px;background:#f06548;color:#fff;text-decoration:none;border-radius:8px;font-weight:bold;">' . esc($ctaText) . '</a></p>'
            : '';

        return '<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">'
            . '<div style="background:#0f172a;color:#ffffff;padding:18px 22px;">'
            . '<div style="font-size:12px;color:#fb923c;font-weight:bold;">' . esc($store['store_name']) . ' &bull; Layanan Pelanggan</div>'
            . '<h2 style="margin:6px 0 0;font-size:18px;">' . esc($heading) . '</h2>'
            . '</div>'
            . '<div style="padding:20px 22px;color:#1e293b;font-size:14px;line-height:1.6;">'
            . $bodyContent . $btn
            . '<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0 12px;">'
            . '<div style="font-size:11px;color:#64748b;">' . esc($store['address']) . ' &bull; WA: ' . esc($store['contact_whatsapp']) . '</div>'
            . '</div></div>';
    }

    public function runDailyAutomation(bool $force = false): array
    {
        $db           = db_connect();
        $profileModel = new StoreProfileModel();
        $cfg          = $profileModel->getAutomationConfig();
        $today        = date('Y-m-d');

        if (! $db->tableExists('email_logs') || empty($cfg['enabled'])) {
            return ['ran' => false, 'birthday' => 0, 'inactive_30d' => 0, 'payment_reminder' => 0];
        }

        if (! $force && ($cfg['last_daily_run'] ?? '') === $today) {
            return ['ran' => false, 'birthday' => 0, 'inactive_30d' => 0, 'payment_reminder' => 0];
        }

        $notif      = new NotificationModel();
        $todayMd    = date('m-d');
        $idleDays   = max(7, (int) ($cfg['inactive_days'] ?? ($cfg['winback_days'] ?? 30)));
        $bdaySent   = 0;
        $idleSent   = 0;
        $unpaidSent = 0;

        $customers = (new RfmAnalyticsModel())->getCustomerRfmList();
        foreach ($customers as $c) {
            $bdate = (string) ($c['birth_date'] ?? '');
            if ($bdate !== '' && date('m-d', strtotime($bdate)) === $todayMd && ! empty($c['email'])) {
                $already = $db->table('email_logs')
                    ->where('user_id', (int) $c['id'])
                    ->where('trigger_type', 'birthday')
                    ->where('DATE(created_at)', $today)
                    ->countAllResults();

                if ($already === 0) {
                    $voucher = ($c['customer_category'] ?? 'Baru') === 'VIP' ? 'CHAMP20' : 'LOYAL10';
                    $html    = $this->wrapHtmlEmail(
                        "Selamat Ulang Tahun, {$c['name']}!",
                        '<p>Halo Kak <strong>' . esc($c['name']) . '</strong>,</p>'
                        . '<p>Segenap tim <strong>Seblak Nyemil Nyempil</strong> mengucapkan Selamat Ulang Tahun! Semoga sehat selalu &amp; lancar aktivitasnya.</p>'
                        . '<p>Sebagai kado spesial hari ini, gunakan kode promo <strong>' . $voucher . '</strong> saat checkout seblak prasmanan online maupun di outlet.</p>',
                        site_url('user/promo'),
                        'Klaim Voucher Ulang Tahun'
                    );
                    $this->dispatchEmail((int) $c['id'], null, 'birthday', $c['email'], "Selamat Ulang Tahun Kak {$c['name']}! Kado Voucher {$voucher}", $html);
                    $notif->pushForUser((int) $c['id'], 'Selamat Ulang Tahun!', "Gunakan kode voucher spesial {$voucher} hari ini di Seblak Nyemil Nyempil.", 'user/promo', 'success');
                    $bdaySent++;
                }
            }

            $joinedDays = (int) floor((time() - strtotime($c['created_at'])) / 86400);
            $isIdle     = ($c['recency_days'] !== null && (int) $c['recency_days'] >= $idleDays)
                || ($c['recency_days'] === null && $joinedDays >= $idleDays);

            if ($isIdle && ! empty($c['email'])) {
                $cooldownDate = date('Y-m-d H:i:s', strtotime('-14 days'));
                $alreadyIdle  = $db->table('email_logs')
                    ->where('user_id', (int) $c['id'])
                    ->where('trigger_type', 'inactive_30d')
                    ->where('created_at >=', $cooldownDate)
                    ->countAllResults();

                if ($alreadyIdle === 0) {
                    $daysTxt = $c['recency_days'] !== null ? ((int) $c['recency_days'] . ' hari') : 'lebih dari 30 hari';
                    $html    = $this->wrapHtmlEmail(
                        'Kami Kangen Pesanan Seblak Anda — Diskon 15% WINBACK15',
                        '<p>Halo Kak <strong>' . esc($c['name']) . '</strong>,</p>'
                        . '<p>Sudah <strong>' . $daysTxt . '</strong> Anda belum jajan seblak prasmanan lagi di Seblak Nyemil Nyempil. Racik level pedas favoritmu sekarang dengan layanan antar lokal kami!</p>'
                        . '<p>Gunakan voucher khusus <strong>WINBACK15</strong> untuk potongan 15% pada pesanan Anda berikutnya.</p>',
                        site_url('user/katalog'),
                        'Pesan Seblak Sekarang'
                    );
                    $this->dispatchEmail((int) $c['id'], null, 'inactive_30d', $c['email'], 'Promo Kangen 15% (WINBACK15) Khusus Untuk Anda!', $html);
                    $notif->pushForUser((int) $c['id'], 'Voucher Kangen 15% (WINBACK15)', "Sudah {$daysTxt} belum jajan seblak? Nikmati diskon 15% dengan kode WINBACK15.", 'user/katalog', 'info');
                    $idleSent++;
                }
            }
        }

        $unpaidOrders = $db->table('orders o')
            ->select('o.id, o.invoice_code, o.user_id, o.customer_name, o.total_amount, o.payment_method, u.email')
            ->join('users u', 'u.id = o.user_id', 'inner')
            ->where('o.payment_status', 'unpaid')
            ->where('o.status !=', 'cancelled')
            ->where('u.email !=', '')
            ->orderBy('o.id', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        foreach ($unpaidOrders as $ord) {
            $alreadyPay = $db->table('email_logs')
                ->where('order_id', (int) $ord['id'])
                ->where('trigger_type', 'payment_reminder')
                ->where('DATE(created_at)', $today)
                ->countAllResults();

            if ($alreadyPay === 0) {
                $totalFmt = rupiah($ord['total_amount']);
                $html     = $this->wrapHtmlEmail(
                    "Pengingat Pembayaran {$ord['invoice_code']}",
                    '<p>Halo Kak <strong>' . esc($ord['customer_name']) . '</strong>,</p>'
                    . '<p>Pesanan Seblak Nyemil Nyempil Anda dengan nomor faktur <strong>' . esc($ord['invoice_code']) . '</strong> sebesar <strong>' . $totalFmt . '</strong> saat ini berstatus belum lunas (' . esc(payment_method_label($ord['payment_method'])) . ').</p>'
                    . '<p>Jika sudah melakukan transfer / scan QRIS, silakan unggah bukti bayar di portal member Anda.</p>',
                    site_url('user/pesanan/' . $ord['id']),
                    'Lihat Faktur & Bayar'
                );
                $this->dispatchEmail((int) $ord['user_id'], (int) $ord['id'], 'payment_reminder', $ord['email'], "Pengingat Tagihan Seblak {$ord['invoice_code']} ({$totalFmt})", $html);
                $notif->pushForUser((int) $ord['user_id'], "Pengingat Pembayaran {$ord['invoice_code']}", "Tagihan {$totalFmt} menunggu penyelesaian / konfirmasi pembayaran.", 'user/pesanan/' . $ord['id'], 'warning');
                $unpaidSent++;
            }
        }

        $cfg['last_daily_run'] = $today;
        $profileRow            = $profileModel->first();
        if ($profileRow) {
            $profileModel->update($profileRow['id'], [
                'automation_config_json' => json_encode($cfg),
                'updated_at'             => date('Y-m-d H:i:s'),
            ]);
        }

        if ($force || ($bdaySent + $idleSent + $unpaidSent) > 0) {
            ActivityLogger::record(
                'automation',
                $force ? 'manual_run' : 'daily_run',
                "Automation E-CRM dijalankan: Ultah={$bdaySent}, Pasif30h={$idleSent}, Tagihan={$unpaidSent}."
            );
        }

        return [
            'ran'              => true,
            'birthday'         => $bdaySent,
            'inactive_30d'     => $idleSent,
            'payment_reminder' => $unpaidSent,
        ];
    }

    public function sendQuickWinBack(int $userId): array
    {
        $user = (new UserModel())->where('role', 'customer')->find($userId);
        if (! $user || empty($user['email'])) {
            return ['ok' => false, 'message' => 'Email pelanggan tidak tersedia.'];
        }

        $html = $this->wrapHtmlEmail(
            'Promo Kangen WINBACK15 Khusus Untuk Anda!',
            '<p>Halo Kak <strong>' . esc($user['name']) . '</strong>,</p>'
            . '<p>Kami merindukan kunjungan Anda di Seblak Nyemil Nyempil! Dapatkan diskon spesial <strong>15% (kode: WINBACK15)</strong> untuk pesanan seblak berikutnya.</p>',
            site_url('user/katalog'),
            'Klaim & Pesan Seblak'
        );

        $res = $this->dispatchEmail($userId, null, 'inactive_30d', $user['email'], 'Promo Spesial WINBACK15 Dari Seblak Nyemil Nyempil!', $html);
        (new NotificationModel())->pushForUser($userId, 'Promo Kangen WINBACK15', 'Nikmati diskon 15% untuk pesanan seblak berikutnya dengan kode WINBACK15.', 'user/katalog', 'info');
        ActivityLogger::record('automation', 'quick_winback', "Mengirim promo win-back ke {$user['name']}.", 'users', $userId);

        return ['ok' => $res['ok'], 'message' => "Promo win-back berhasil dikirim ke {$user['name']}."];
    }

    public function sendManualTest(IncomingRequest $request): array
    {
        $email   = trim((string) $request->getPost('recipient_email'));
        $subject = trim((string) $request->getPost('subject')) ?: 'Pesan Otomatis E-CRM Seblak Nyemil Nyempil';
        $msg     = trim((string) $request->getPost('message')) ?: 'Halo! Nikmati beragam menu seblak prasmanan & promo terbaru di Seblak Nyemil Nyempil.';

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Masukkan alamat email tujuan yang valid.'];
        }

        $html = $this->wrapHtmlEmail($subject, '<p>' . nl2br(esc($msg)) . '</p>', site_url('user/katalog'), 'Buka Portal Seblak Nyemil Nyempil');
        $res  = $this->dispatchEmail(null, null, 'manual_test', $email, $subject, $html);

        ActivityLogger::record('automation', 'manual_test', "Mengirim email manual ke {$email} ({$res['mode']}: {$res['status']}).");

        if ($res['status'] === 'sent') {
            return ['ok' => true, 'message' => "Email berhasil dikirim ke {$email} via SMTP!"];
        }
        if ($res['status'] === 'failed') {
            return ['ok' => false, 'message' => "Pengiriman SMTP gagal ({$res['error']}), tetap dicatat di Riwayat Kotak Keluar."];
        }

        return ['ok' => true, 'message' => 'Email tercatat di Riwayat Kotak Keluar. Aktifkan SMTP di pengaturan bila ingin mengirim langsung ke kotak masuk email tujuan.'];
    }

    public function saveConfig(IncomingRequest $request): array
    {
        $profileModel = new StoreProfileModel();
        $row          = $profileModel->first();
        if (! $row) {
            return ['ok' => false, 'message' => 'Profil usaha tidak ditemukan.'];
        }

        $current  = $profileModel->getAutomationConfig();
        $smtpHost = trim((string) $request->getPost('smtp_host')) ?: 'smtp.gmail.com';
        $smtpUser = trim((string) $request->getPost('smtp_user'));
        $newPass  = trim((string) $request->getPost('smtp_pass'));
        if ($newPass !== '' && str_contains(strtolower($smtpHost), 'gmail')) {
            $newPass = str_replace(' ', '', $newPass);
        }

        $fromEmail = trim((string) $request->getPost('from_email'));
        if ($fromEmail === 'halo@seblaknyempil.id' && self::resolveFromEmail([
            'from_email' => $fromEmail,
            'smtp_user'  => $smtpUser,
            'smtp_host'  => $smtpHost,
        ]) === $smtpUser) {
            $fromEmail = '';
        }

        $newCfg = [
            'enabled'        => (bool) $request->getPost('enabled'),
            'smtp_enabled'   => (bool) $request->getPost('smtp_enabled'),
            'smtp_host'      => $smtpHost,
            'smtp_port'      => max(1, (int) ($request->getPost('smtp_port') ?: 587)),
            'smtp_crypto'    => in_array($request->getPost('smtp_crypto'), ['tls', 'ssl', ''], true) ? (string) $request->getPost('smtp_crypto') : 'tls',
            'smtp_user'      => $smtpUser,
            'smtp_pass'      => $newPass !== '' ? $newPass : ($current['smtp_pass'] ?? ''),
            'from_name'      => trim((string) $request->getPost('from_name')) ?: 'Seblak Nyemil Nyempil',
            'from_email'     => $fromEmail,
            'inactive_days'  => max(7, (int) ($request->getPost('inactive_days') ?: 30)),
            'last_daily_run' => $current['last_daily_run'] ?? '',
        ];

        $profileModel->update($row['id'], [
            'contact_email'          => trim((string) $request->getPost('contact_email')) ?: ($row['contact_email'] ?? ''),
            'contact_instagram'      => trim((string) $request->getPost('contact_instagram')) ?: ($row['contact_instagram'] ?? ''),
            'automation_config_json' => json_encode($newCfg),
            'updated_at'             => date('Y-m-d H:i:s'),
        ]);

        ActivityLogger::record('automation', 'update_config', 'Memperbarui konfigurasi otomatisasi & SMTP email.', 'store_profiles', (int) $row['id']);

        return ['ok' => true, 'message' => 'Konfigurasi Otomatisasi & SMTP Email berhasil disimpan.'];
    }

    public function getPageData(?string $triggerFilter = null): array
    {
        $profileModel = new StoreProfileModel();
        $cfg          = $profileModel->getAutomationConfig();
        $store        = $profileModel->getProfile();
        $emailLogs    = (new EmailLogModel())->getRecent(100, $triggerFilter);
        $idleDays     = (int) ($cfg['inactive_days'] ?? ($cfg['winback_days'] ?? 30));
        $indicators   = (new RfmAnalyticsModel())->getExecutiveIndicators($idleDays);

        return [
            'cfg'           => $cfg,
            'store'         => $store,
            'emailLogs'     => $emailLogs,
            'triggerLabels' => self::TRIGGER_LABELS,
            'triggerFilter' => $triggerFilter,
            'indicators'    => $indicators,
        ];
    }
}
