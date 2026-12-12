<?php

namespace App\Libraries;

use App\Models\PromotionModel;
use CodeIgniter\HTTP\IncomingRequest;

class PromotionCrudService
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function savePromo(IncomingRequest $request, ?int $id = null): array
    {
        $model = new PromotionModel();
        $model->ensureNonMemberSupport();

        $codeRule = $id
            ? "required|alpha_numeric|min_length[3]|max_length[40]|is_unique[promotions.code,id,{$id}]"
            : 'required|alpha_numeric|min_length[3]|max_length[40]|is_unique[promotions.code]';

        $allowedSegments = implode(',', array_keys(PromotionModel::SEGMENT_LABELS));

        $validation = \Config\Services::validation();
        $validation->setRules([
            'code'           => $codeRule,
            'title'          => 'required|min_length[3]|max_length[150]',
            'discount_type'  => 'required|in_list[percent,fixed]',
            'discount_value' => 'required|integer|greater_than[0]',
            'min_purchase'   => 'required|integer|greater_than_equal_to[0]',
            'target_segment' => "required|in_list[{$allowedSegments}]",
            'start_date'     => 'required|valid_date',
            'end_date'       => 'required|valid_date',
        ]);

        if (! $validation->withRequest($request)->run()) {
            return ['ok' => false, 'message' => implode(' ', $validation->getErrors())];
        }

        $payload = [
            'code'           => strtoupper(trim((string) $request->getPost('code'))),
            'title'          => trim((string) $request->getPost('title')),
            'description'    => trim((string) $request->getPost('description')),
            'discount_type'  => (string) $request->getPost('discount_type'),
            'discount_value' => (int) $request->getPost('discount_value'),
            'min_purchase'   => (int) $request->getPost('min_purchase'),
            'target_segment' => (string) $request->getPost('target_segment'),
            'start_date'     => (string) $request->getPost('start_date'),
            'end_date'       => (string) $request->getPost('end_date'),
            'is_active'      => $request->getPost('is_active') ? 1 : 0,
        ];

        if ($id) {
            $model->update($id, $payload);
            return ['ok' => true, 'message' => 'Kampanye promo berhasil diperbarui.'];
        }

        $model->insert($payload);
        return ['ok' => true, 'message' => 'Voucher/promo baru berhasil diterbitkan.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function togglePromo(int $id): array
    {
        $model = new PromotionModel();
        $promo = $model->find($id);
        if (! $promo) {
            return ['ok' => false, 'message' => 'Promo tidak ditemukan.'];
        }

        $model->update($id, ['is_active' => ((int) $promo['is_active'] === 1) ? 0 : 1]);
        return ['ok' => true, 'message' => 'Status aktif promo berhasil diubah.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function deletePromo(int $id): array
    {
        $model = new PromotionModel();
        $used  = db_connect()->table('orders')->where('promotion_id', $id)->countAllResults();
        if ($used > 0) {
            $model->update($id, ['is_active' => 0]);
            return ['ok' => true, 'message' => 'Promo sudah pernah dipakai transaksi sehingga dinonaktifkan.'];
        }

        $model->delete($id);
        return ['ok' => true, 'message' => 'Promo berhasil dihapus.'];
    }
}
