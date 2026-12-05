<?php

namespace App\Controllers;

use App\Libraries\ProductCrudService;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\PromotionModel;
use App\Models\RfmAnalyticsModel;
use App\Models\SalesTargetModel;
use App\Models\StoreProfileModel;
use App\Models\UserModel;

class OwnerController extends BaseController
{
    public function dashboard()
    {
        $periode   = (string) ($this->request->getGet('periode') ?? 'all');
        $analytics = new RfmAnalyticsModel();
        $data      = $analytics->getOwnerDashboardData($periode === 'all' ? null : $periode);
        $store     = (new StoreProfileModel())->getProfile();

        return view('owner/dashboard', [
            'title'     => 'Dashboard Analitik Pemilik - ' . $store['store_name'],
            'pageTitle' => 'Dashboard Analitik Pemilik',
            'periode'   => $periode,
            'store'     => $store,
            'dashboard' => $data,
        ]);
    }

    public function rfm()
    {
        $segmen    = (string) ($this->request->getGet('segmen') ?? 'all');
        $analytics = new RfmAnalyticsModel();

        return view('owner/rfm', [
            'title'     => 'Metode CRM & Segmentasi RFM',
            'pageTitle' => 'Metode CRM & Segmentasi RFM',
            'segmen'    => $segmen,
            'segments'  => RfmAnalyticsModel::SEGMENTS,
            'customers' => $analytics->getCustomerRfmList($segmen === 'all' ? null : $segmen),
            'rfmConfig' => (new StoreProfileModel())->getRfmConfig(),
        ]);
    }

    public function customers()
    {
        return view('owner/customers', [
            'title'     => 'Data Pelanggan - Owner',
            'pageTitle' => 'Data Pelanggan & Loyalitas',
            'customers' => (new RfmAnalyticsModel())->getCustomerRfmList(),
        ]);
    }

    public function customerDetail(int $id)
    {
        $customer = (new UserModel())->where('role', 'customer')->find($id);
        if (! $customer) {
            return redirect()->to(site_url('owner/pelanggan'))->with('error', 'Data pelanggan tidak ditemukan.');
        }

        return view('owner/customer_detail', [
            'title'     => 'Detail Pelanggan - ' . $customer['name'],
            'pageTitle' => 'Detail Member & Riwayat RFM',
            'customer'  => $customer,
            'rfm'       => (new RfmAnalyticsModel())->getCustomerRfmByUserId($id),
            'orders'    => (new OrderModel())->getCustomerOrders($id),
        ]);
    }

    public function orders()
    {
        $status  = (string) ($this->request->getGet('status') ?? 'all');
        $channel = (string) ($this->request->getGet('channel') ?? 'all');
        $search  = (string) ($this->request->getGet('q') ?? '');

        return view('owner/orders', [
            'title'     => 'Transaksi & Pengiriman - Owner',
            'pageTitle' => 'Daftar Transaksi & Pengiriman',
            'orders'    => (new OrderModel())->getOrdersWithDetails([
                'status'  => $status,
                'channel' => $channel,
                'search'  => $search,
            ]),
            'status'    => $status,
            'channel'   => $channel,
            'search'    => $search,
        ]);
    }

    public function orderDetail(int $id)
    {
        $order = (new OrderModel())->getOrderDetail($id);
        if (! $order) {
            return redirect()->to(site_url('owner/transaksi'))->with('error', 'Faktur transaksi tidak ditemukan.');
        }

        return view('owner/order_detail', [
            'title'     => 'Detail Faktur ' . $order['invoice_code'],
            'pageTitle' => 'Detail Faktur ' . $order['invoice_code'],
            'order'     => $order,
        ]);
    }

    public function products()
    {
        $category = (string) ($this->request->getGet('kategori') ?? 'all');
        $keyword  = (string) ($this->request->getGet('q') ?? '');

        return view('owner/products', [
            'title'      => 'Katalog Produk - Owner',
            'pageTitle'  => 'Kelola Katalog Produk',
            'products'   => (new ProductModel())->getCatalog($category, $keyword, false),
            'categories' => ProductModel::CATEGORY_LABELS,
            'category'   => $category,
            'keyword'    => $keyword,
            'actionBase' => 'owner/produk',
        ]);
    }

    public function saveProduct()
    {
        $res = (new ProductCrudService())->saveProduct($this->request);
        return redirect()->to(site_url('owner/produk'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateProduct(int $id)
    {
        $res = (new ProductCrudService())->saveProduct($this->request, $id);
        return redirect()->to(site_url('owner/produk'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function deleteProduct(int $id)
    {
        $res = (new ProductCrudService())->deleteProduct($id);
        return redirect()->to(site_url('owner/produk'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function promotions()
    {
        return view('owner/promotions', [
            'title'         => 'Kampanye & Promo CRM - Owner',
            'pageTitle'     => 'Kampanye & Promo Tersegmentasi RFM',
            'promotions'    => (new PromotionModel())->getPromoUsageStats(),
            'segmentLabels' => PromotionModel::SEGMENT_LABELS,
        ]);
    }

    public function savePromo()
    {
        return $this->persistPromo(null);
    }

    public function updatePromo(int $id)
    {
        return $this->persistPromo($id);
    }

    private function persistPromo(?int $id)
    {
        $codeRule = $id
            ? "required|alpha_numeric|min_length[3]|max_length[40]|is_unique[promotions.code,id,{$id}]"
            : 'required|alpha_numeric|min_length[3]|max_length[40]|is_unique[promotions.code]';

        $rules = [
            'code'           => $codeRule,
            'title'          => 'required|min_length[3]|max_length[150]',
            'discount_type'  => 'required|in_list[percent,fixed]',
            'discount_value' => 'required|integer|greater_than[0]',
            'min_purchase'   => 'required|integer|greater_than_equal_to[0]',
            'target_segment' => 'required|in_list[all,champions,loyal,potential,at_risk,lost]',
            'start_date'     => 'required|valid_date',
            'end_date'       => 'required|valid_date',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('owner/promo'))
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $payload = [
            'code'           => strtoupper(trim((string) $this->request->getPost('code'))),
            'title'          => trim((string) $this->request->getPost('title')),
            'description'    => trim((string) $this->request->getPost('description')),
            'discount_type'  => (string) $this->request->getPost('discount_type'),
            'discount_value' => (int) $this->request->getPost('discount_value'),
            'min_purchase'   => (int) $this->request->getPost('min_purchase'),
            'target_segment' => (string) $this->request->getPost('target_segment'),
            'start_date'     => (string) $this->request->getPost('start_date'),
            'end_date'       => (string) $this->request->getPost('end_date'),
            'is_active'      => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $model = new PromotionModel();
        if ($id) {
            $model->update($id, $payload);
            return redirect()->to(site_url('owner/promo'))->with('success', 'Kampanye promo berhasil diperbarui.');
        }

        $model->insert($payload);
        return redirect()->to(site_url('owner/promo'))->with('success', 'Kampanye promo baru berhasil diterbitkan.');
    }

    public function togglePromo(int $id)
    {
        $model = new PromotionModel();
        $promo = $model->find($id);
        if (! $promo) {
            return redirect()->to(site_url('owner/promo'))->with('error', 'Promo tidak ditemukan.');
        }
        $model->update($id, ['is_active' => ((int) $promo['is_active'] === 1) ? 0 : 1]);
        return redirect()->to(site_url('owner/promo'))->with('success', 'Status aktif promo berhasil diubah.');
    }

    public function deletePromo(int $id)
    {
        $model = new PromotionModel();
        $used  = db_connect()->table('orders')->where('promotion_id', $id)->countAllResults();
        if ($used > 0) {
            $model->update($id, ['is_active' => 0]);
            return redirect()->to(site_url('owner/promo'))->with('success', 'Promo sudah pernah dipakai transaksi sehingga dinonaktifkan.');
        }
        $model->delete($id);
        return redirect()->to(site_url('owner/promo'))->with('success', 'Promo berhasil dihapus.');
    }

    public function storeProfile()
    {
        $profileModel = new StoreProfileModel();

        return view('owner/store', [
            'title'     => 'Profil & Target Toko - Owner',
            'pageTitle' => 'Profil Toko & Target Penjualan',
            'store'     => $profileModel->getProfile(),
            'rfmConfig' => $profileModel->getRfmConfig(),
            'targets'   => (new SalesTargetModel())->getAllOrdered(),
        ]);
    }

    public function saveStoreProfile()
    {
        $rules = [
            'store_name'       => 'required|min_length[3]|max_length[150]',
            'owner_name'       => 'required|min_length[3]|max_length[120]',
            'address'          => 'required|min_length[5]',
            'operating_hours'  => 'required|max_length[120]',
            'contact_whatsapp' => 'required|max_length[30]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('owner/profil'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $model   = new StoreProfileModel();
        $current = $model->first();
        $payload = [
            'store_name'         => trim((string) $this->request->getPost('store_name')),
            'owner_name'         => trim((string) $this->request->getPost('owner_name')),
            'address'            => trim((string) $this->request->getPost('address')),
            'maps_url'           => trim((string) $this->request->getPost('maps_url')),
            'operating_hours'    => trim((string) $this->request->getPost('operating_hours')),
            'contact_whatsapp'   => trim((string) $this->request->getPost('contact_whatsapp')),
            'contact_whatsapp_2' => trim((string) $this->request->getPost('contact_whatsapp_2')),
            'bank_account_info'  => trim((string) $this->request->getPost('bank_account_info')),
            'updated_at'         => date('Y-m-d H:i:s'),
        ];

        if ($current) {
            $model->update($current['id'], $payload);
        } else {
            $payload['rfm_config_json'] = json_encode(StoreProfileModel::defaultRfmConfig());
            $model->insert($payload);
        }

        return redirect()->to(site_url('owner/profil'))->with('success', 'Profil UMKM berhasil diperbarui.');
    }

    public function saveTarget()
    {
        $year   = (int) $this->request->getPost('period_year');
        $month  = (int) $this->request->getPost('period_month');
        $amount = (int) $this->request->getPost('target_amount');

        if ($year < 2020 || $year > 2100 || $month < 1 || $month > 12 || $amount < 0) {
            return redirect()->to(site_url('owner/profil'))->with('error', 'Periode atau nominal target tidak valid.');
        }

        (new SalesTargetModel())->upsertTarget($year, $month, $amount, (int) session('user_id'));
        return redirect()->to(site_url('owner/profil'))->with('success', 'Target pendapatan bulanan berhasil disimpan.');
    }

    public function saveRfmConfig()
    {
        $config = [
            'recency' => [
                's5' => max(1, (int) $this->request->getPost('r_s5')),
                's4' => max(2, (int) $this->request->getPost('r_s4')),
                's3' => max(3, (int) $this->request->getPost('r_s3')),
                's2' => max(4, (int) $this->request->getPost('r_s2')),
            ],
            'frequency' => [
                's5' => max(5, (int) $this->request->getPost('f_s5')),
                's4' => max(4, (int) $this->request->getPost('f_s4')),
                's3' => max(3, (int) $this->request->getPost('f_s3')),
                's2' => max(2, (int) $this->request->getPost('f_s2')),
            ],
            'monetary' => [
                's5' => max(10000, (int) $this->request->getPost('m_s5')),
                's4' => max(5000, (int) $this->request->getPost('m_s4')),
                's3' => max(3000, (int) $this->request->getPost('m_s3')),
                's2' => max(1000, (int) $this->request->getPost('m_s2')),
            ],
        ];

        $model   = new StoreProfileModel();
        $current = $model->first();
        if ($current) {
            $model->update($current['id'], [
                'rfm_config_json' => json_encode($config),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to(site_url('owner/profil'))->with('success', 'Ambang batas skoring RFM berhasil diperbarui.');
    }

    public function backupDb()
    {
        $db     = db_connect();
        $tables = ['users', 'products', 'promotions', 'orders', 'order_items', 'sales_targets', 'store_profiles'];

        $sql  = "-- Backup Database Seblak Nyemil Nyempil CRM\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->getRowArray();
            $createSql = $createRow['Create Table'] ?? '';
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n";

            $rows = $db->table($table)->get()->getResultArray();
            if (! empty($rows)) {
                $colList = implode(', ', array_map(static fn ($c) => "`{$c}`", array_keys($rows[0])));
                foreach ($rows as $row) {
                    $vals = array_map(static fn ($v) => $v === null ? 'NULL' : $db->escape($v), $row);
                    $sql .= "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
                }
                $sql .= "\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $this->response
            ->setHeader('Content-Type', 'application/sql')
            ->setHeader('Content-Disposition', 'attachment; filename="backup_seblak_crm_' . date('Ymd_His') . '.sql"')
            ->setBody($sql);
    }
}
