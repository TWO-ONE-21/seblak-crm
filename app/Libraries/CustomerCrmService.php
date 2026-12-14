<?php

namespace App\Libraries;

use App\Models\CustomerCartModel;
use App\Models\InteractionModel;
use App\Models\OrderModel;
use App\Models\RfmAnalyticsModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * Mengelola CRUD Pelanggan (Baru/Loyal/VIP), Jejak Interaksi, dan Sales Pipeline
 * secara seragam lintas role (Owner, Admin, CS/Sales).
 */
class CustomerCrmService
{
    public const VALID_CATEGORIES = ['Baru', 'Loyal', 'VIP'];
    public const VALID_STAGES     = ['prospek', 'negosiasi', 'deal', 'loyal'];

    public function getCustomersPageData(array $query): array
    {
        $all = (new RfmAnalyticsModel())->getCustomerRfmList();

        $counts = ['all' => count($all), 'Baru' => 0, 'Loyal' => 0, 'VIP' => 0];
        foreach ($all as $c) {
            $cat = $c['customer_category'] ?? 'Baru';
            if (isset($counts[$cat])) {
                $counts[$cat]++;
            }
        }

        $q        = mb_strtolower(trim((string) ($query['q'] ?? '')));
        $category = trim((string) ($query['category'] ?? ''));
        $stage    = trim((string) ($query['stage'] ?? ''));

        $filtered = array_values(array_filter($all, static function (array $c) use ($q, $category, $stage): bool {
            if ($category !== '' && ($c['customer_category'] ?? 'Baru') !== $category) {
                return false;
            }
            if ($stage !== '' && ($c['pipeline_stage'] ?? 'prospek') !== $stage) {
                return false;
            }
            if ($q !== '') {
                $haystack = mb_strtolower(
                    ($c['name'] ?? '') . ' ' .
                    ($c['username'] ?? '') . ' ' .
                    ($c['email'] ?? '') . ' ' .
                    ($c['phone'] ?? '') . ' ' .
                    ($c['address'] ?? '')
                );
                if (! str_contains($haystack, $q)) {
                    return false;
                }
            }
            return true;
        }));

        return [
            'customers' => $filtered,
            'counts'    => $counts,
            'filters'   => [
                'q'        => trim((string) ($query['q'] ?? '')),
                'category' => $category,
                'stage'    => $stage,
            ],
        ];
    }

    public function saveCustomer(IncomingRequest $request, ?int $userId = null): array
    {
        $userModel = new UserModel();
        if ($userId !== null) {
            $before = $userModel->where('role', 'customer')->find($userId);
            if (! $before) {
                return ['ok' => false, 'message' => 'Data pelanggan tidak ditemukan.'];
            }
        }

        $res = (new AccountService())->saveAccount(
            $request,
            $userId,
            false,
            false,
            false,
            'user123',
            'customer',
            $userId === null
        );

        if (! $res['ok']) {
            return ['ok' => false, 'message' => implode(' ', $res['errors'])];
        }

        $targetId = $userId ?? (int) $res['user']['id'];
        $cat      = trim((string) $request->getPost('customer_category'));
        $stage    = trim((string) $request->getPost('pipeline_stage'));
        $notes    = trim((string) $request->getPost('pipeline_notes'));
        $bdate    = trim((string) $request->getPost('birth_date'));

        $extra = [];
        if (in_array($cat, self::VALID_CATEGORIES, true)) {
            $extra['customer_category'] = $cat;
        }
        if (in_array($stage, self::VALID_STAGES, true)) {
            $extra['pipeline_stage'] = $stage;
        }
        if ($request->getPost('pipeline_notes') !== null) {
            $extra['pipeline_notes'] = mb_substr($notes, 0, 255);
        }
        if ($bdate === '' && $userId !== null && $request->getPost('birth_date') !== null) {
            $extra['birth_date'] = null;
        }

        if (! empty($extra)) {
            $userModel->update($targetId, $extra);
        }

        ActivityLogger::record(
            'customer',
            $userId === null ? 'create' : 'update',
            ($userId === null ? 'Menambahkan' : 'Memperbarui') . ' data pelanggan: ' . $res['user']['name'] . ' (@' . $res['user']['username'] . ').',
            'users',
            $targetId,
            array_filter([
                'customer_category' => $extra['customer_category'] ?? null,
                'pipeline_stage'    => $extra['pipeline_stage'] ?? null,
            ])
        );

        $customPass = trim((string) $request->getPost('password'));
        $msg        = $userId === null
            ? ($customPass !== ''
                ? 'Member pelanggan baru berhasil ditambahkan.'
                : 'Member pelanggan baru berhasil ditambahkan (kata sandi awal: user123).')
            : 'Data member ' . $res['user']['name'] . ' berhasil diperbarui.';

        return ['ok' => true, 'message' => $msg, 'user_id' => $targetId];
    }

    public function deleteCustomer(int $userId): array
    {
        $userModel = new UserModel();
        $customer  = $userModel->where('role', 'customer')->find($userId);
        if (! $customer) {
            return ['ok' => false, 'message' => 'Data pelanggan tidak ditemukan.'];
        }

        $orderCount = (int) (new OrderModel())->where('user_id', $userId)->countAllResults();

        ActivityLogger::record(
            'customer',
            'delete',
            'Menghapus akun pelanggan: ' . $customer['name'] . ' (@' . $customer['username'] . ').',
            'users',
            $userId,
            ['email' => $customer['email'], 'orders_preserved' => $orderCount]
        );

        (new CustomerCartModel())->where('user_id', $userId)->delete();
        $userModel->delete($userId);

        $note = $orderCount > 0
            ? " Pelanggan memiliki {$orderCount} faktur riwayat yang tetap diarsipkan demi audit keuangan."
            : '';

        return ['ok' => true, 'message' => 'Data pelanggan ' . $customer['name'] . ' berhasil dihapus.' . $note];
    }

    public function getCustomerDetailData(int $userId): ?array
    {
        $customer = (new UserModel())->where('role', 'customer')->find($userId);
        if (! $customer) {
            return null;
        }

        $db         = db_connect();
        $complaints = $db->tableExists('complaints')
            ? $db->table('complaints')->where('user_id', $userId)->orderBy('id', 'DESC')->get()->getResultArray()
            : [];

        return [
            'customer'     => $customer,
            'rfm'          => (new RfmAnalyticsModel())->getCustomerRfmByUserId($userId),
            'orders'       => (new OrderModel())->getCustomerOrders($userId),
            'interactions' => (new InteractionModel())->getByCustomer($userId, 50),
            'complaints'   => $complaints,
        ];
    }

    public function recordInteraction(IncomingRequest $request, int $staffId): array
    {
        $userId  = (int) $request->getPost('user_id');
        $channel = trim((string) $request->getPost('channel'));
        $type    = trim((string) $request->getPost('interaction_type'));
        $subject = trim((string) $request->getPost('subject'));
        $notes   = trim((string) $request->getPost('notes'));
        $fupRaw  = trim((string) $request->getPost('follow_up_date'));
        $status  = trim((string) $request->getPost('status'));

        $customer = (new UserModel())->where('role', 'customer')->find($userId);
        if (! $customer) {
            return ['ok' => false, 'message' => 'Pilih pelanggan yang valid terlebih dahulu.'];
        }
        if ($subject === '') {
            return ['ok' => false, 'message' => 'Topik / ringkasan interaksi wajib diisi.'];
        }

        $channel = array_key_exists($channel, InteractionModel::CHANNELS) ? $channel : 'outlet';
        $type    = array_key_exists($type, InteractionModel::TYPES) ? $type : 'chat';
        $status  = array_key_exists($status, InteractionModel::STATUS_META) ? $status : 'done';

        $followUpAt = null;
        if ($fupRaw !== '') {
            $ts = strtotime($fupRaw);
            if ($ts) {
                $followUpAt = date('Y-m-d H:i:s', $ts);
                if ($status === 'done') {
                    $status = 'scheduled';
                }
            }
        }

        $id = (new InteractionModel())->insert([
            'user_id'          => $userId,
            'staff_id'         => $staffId > 0 ? $staffId : null,
            'channel'          => $channel,
            'interaction_type' => $type,
            'subject'          => mb_substr($subject, 0, 160),
            'notes'            => $notes,
            'follow_up_date'   => $followUpAt,
            'status'           => $status,
        ]);

        ActivityLogger::record(
            'interaction',
            'create',
            'Mencatat interaksi [' . strtoupper($channel) . '/' . $type . '] dengan ' . $customer['name'] . ': ' . $subject,
            'customer_interactions',
            (int) $id
        );

        return ['ok' => true, 'message' => 'Jejak interaksi dengan ' . $customer['name'] . ' berhasil dicatat.'];
    }

    public function updateInteractionStatus(int $id, string $status): array
    {
        if (! array_key_exists($status, InteractionModel::STATUS_META)) {
            return ['ok' => false, 'message' => 'Status interaksi tidak valid.'];
        }

        $model = new InteractionModel();
        $row   = $model->find($id);
        if (! $row) {
            return ['ok' => false, 'message' => 'Data interaksi tidak ditemukan.'];
        }

        $model->update($id, ['status' => $status]);
        ActivityLogger::record('interaction', 'update_status', 'Mengubah status interaksi #' . $id . ' menjadi ' . $status . '.', 'customer_interactions', $id);

        return ['ok' => true, 'message' => 'Status tindak lanjut interaksi berhasil diperbarui.'];
    }

    public function getPipelineBoardData(?string $q = null): array
    {
        $list = (new RfmAnalyticsModel())->getCustomerRfmList();
        $qLow = mb_strtolower(trim((string) $q));

        $columns = [
            'prospek'   => ['meta' => pipeline_stage_meta('prospek'),   'items' => [], 'total_monetary' => 0],
            'negosiasi' => ['meta' => pipeline_stage_meta('negosiasi'), 'items' => [], 'total_monetary' => 0],
            'deal'      => ['meta' => pipeline_stage_meta('deal'),      'items' => [], 'total_monetary' => 0],
            'loyal'     => ['meta' => pipeline_stage_meta('loyal'),     'items' => [], 'total_monetary' => 0],
        ];

        foreach ($list as $c) {
            if ($qLow !== '') {
                $hay = mb_strtolower($c['name'] . ' ' . $c['username'] . ' ' . ($c['phone'] ?? ''));
                if (! str_contains($hay, $qLow)) {
                    continue;
                }
            }
            $stage = in_array($c['pipeline_stage'] ?? '', self::VALID_STAGES, true) ? $c['pipeline_stage'] : 'prospek';
            $columns[$stage]['items'][]         = $c;
            $columns[$stage]['total_monetary'] += (int) $c['monetary'];
        }

        return [
            'columns' => $columns,
            'q'       => trim((string) $q),
            'total'   => count($list),
        ];
    }

    public function movePipelineStage(int $userId, string $stage, ?string $notes = null): array
    {
        if (! in_array($stage, self::VALID_STAGES, true)) {
            return ['ok' => false, 'message' => 'Tahap sales pipeline tidak valid.'];
        }

        $userModel = new UserModel();
        $customer  = $userModel->where('role', 'customer')->find($userId);
        if (! $customer) {
            return ['ok' => false, 'message' => 'Pelanggan tidak ditemukan.'];
        }

        $oldStage = (string) ($customer['pipeline_stage'] ?? 'prospek');
        $payload  = ['pipeline_stage' => $stage];
        if ($notes !== null) {
            $payload['pipeline_notes'] = mb_substr(trim($notes), 0, 255);
        }
        $userModel->update($userId, $payload);

        ActivityLogger::record(
            'pipeline',
            'move_stage',
            'Memindahkan ' . $customer['name'] . ' pada Sales Pipeline: ' . strtoupper($oldStage) . ' -> ' . strtoupper($stage) . '.',
            'users',
            $userId,
            ['pipeline_stage' => [$oldStage, $stage]]
        );

        return ['ok' => true, 'message' => $customer['name'] . ' dipindahkan ke tahap ' . pipeline_stage_meta($stage)['label'] . '.'];
    }

    public function syncAfterOrderEvent(int $userId, bool $isCompleted = false): void
    {
        if ($userId <= 0) {
            return;
        }

        $userModel = new UserModel();
        $user      = $userModel->where('role', 'customer')->find($userId);
        if (! $user) {
            return;
        }

        if (! $isCompleted) {
            if (in_array($user['pipeline_stage'] ?? 'prospek', ['prospek', 'negosiasi'], true)) {
                $userModel->update($userId, ['pipeline_stage' => 'deal']);
            }
            return;
        }

        $rfm     = (new RfmAnalyticsModel())->getCustomerRfmByUserId($userId);
        $derived = RfmAnalyticsModel::deriveCategoryAndPipeline(
            (int) $rfm['frequency'],
            (int) $rfm['monetary'],
            (int) $rfm['total_score']
        );

        $userModel->update($userId, [
            'customer_category' => $derived['customer_category'],
            'pipeline_stage'    => $derived['pipeline_stage'],
        ]);
    }
}
