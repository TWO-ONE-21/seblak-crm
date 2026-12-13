<?php

namespace App\Controllers;

use App\Libraries\AccountService;
use App\Libraries\ProductCrudService;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\PromotionModel;
use App\Models\RfmAnalyticsModel;
use App\Models\UserModel;

class AdminController extends BaseController
{
    private function getDashboardMetrics(): array
    {
        $db    = db_connect();
        $today = date('Y-m-d');

        $pendingCount = $db->table('orders')->where('status', 'pending')->countAllResults();
        $activeCount  = $db->table('orders')->whereIn('status', ['processing', 'ready_for_pickup', 'delivering'])->countAllResults();
        $todayAgg     = $db->table('orders')
            ->select('COUNT(id) AS cnt, COALESCE(SUM(total_amount), 0) AS rev')
            ->where('status', 'completed')
            ->where('DATE(created_at)', $today)
            ->get()
            ->getRowArray();

        $orderModel  = new OrderModel();
        $ratingModel = new \App\Models\OrderRatingModel();

        return [
            'pendingCount'          => (int) $pendingCount,
            'activeCount'           => (int) $activeCount,
            'todayOrders'           => (int) ($todayAgg['cnt'] ?? 0),
            'todayRevenue'          => (int) ($todayAgg['rev'] ?? 0),
            'activeCartCount'       => (new \App\Models\CustomerCartModel())->countActiveCarts(),
            'pendingTransferProofs' => $orderModel->countPendingTransferProofs(),
            'ratingSummary'         => $ratingModel->getStoreSummary(),
            'recentReviews'         => $ratingModel->getRecentReviews(5),
            'lowStocks'             => (new ProductModel())->where('stock <=', 15)->orderBy('stock', 'ASC')->findAll(6),
            'recentOrders'          => array_slice($orderModel->getOrdersWithDetails(), 0, 8),
        ];
    }

    public function dashboard()
    {
        return view('admin/dashboard', array_merge([
            'title'     => 'Dashboard Operasional - Admin',
            'pageTitle' => 'Dashboard Operasional & Kasir',
        ], $this->getDashboardMetrics()));
    }

    public function dashboardData()
    {
        $m = $this->getDashboardMetrics();

        return $this->response->setJSON([
            'ok'                    => true,
            'pendingCount'          => $m['pendingCount'],
            'activeCount'           => $m['activeCount'],
            'todayOrders'           => $m['todayOrders'],
            'todayRevenueFmt'       => rupiah($m['todayRevenue']),
            'activeCartCount'       => $m['activeCartCount'],
            'pendingTransferProofs' => $m['pendingTransferProofs'],
            'avgRatingFmt'          => number_format((float) $m['ratingSummary']['avg_rating'], 1, ',', '.'),
            'totalReviews'          => (int) $m['ratingSummary']['total_reviews'],
            'recent_orders_html'    => view('admin/_dashboard_recent_rows', ['recentOrders' => $m['recentOrders']]),
        ]);
    }

    public function orders()
    {
        $status     = (string) ($this->request->getGet('status') ?? 'all');
        $channel    = (string) ($this->request->getGet('channel') ?? 'all');
        $payment    = (string) ($this->request->getGet('payment') ?? 'all');
        $search     = (string) ($this->request->getGet('q') ?? '');
        $orderModel = new OrderModel();

        return view('admin/orders', [
            'title'                 => 'Transaksi & Pengiriman - Admin',
            'pageTitle'             => 'Verifikasi Pesanan & Pengiriman',
            'orders'                => $orderModel->getOrdersWithDetails([
                'status'  => $status,
                'channel' => $channel,
                'payment' => $payment,
                'search'  => $search,
            ]),
            'pendingTransferProofs' => $orderModel->countPendingTransferProofs(),
            'status'                => $status,
            'channel'               => $channel,
            'payment'               => $payment,
            'search'                => $search,
        ]);
    }

    public function ordersData()
    {
        $status     = (string) ($this->request->getGet('status') ?? 'all');
        $channel    = (string) ($this->request->getGet('channel') ?? 'all');
        $payment    = (string) ($this->request->getGet('payment') ?? 'all');
        $search     = (string) ($this->request->getGet('q') ?? '');
        $orderModel = new OrderModel();
        $orders     = $orderModel->getOrdersWithDetails([
            'status'  => $status,
            'channel' => $channel,
            'payment' => $payment,
            'search'  => $search,
        ]);

        return $this->response->setJSON([
            'ok'             => true,
            'pending_proofs' => $orderModel->countPendingTransferProofs(),
            'rows_html'      => view('admin/_orders_rows', ['orders' => $orders]),
        ]);
    }

    public function orderDetail(int $id)
    {
        $order = (new OrderModel())->getOrderDetail($id);
        if (! $order) {
            return redirect()->to(site_url('admin/transaksi'))->with('error', 'Pesanan tidak ditemukan.');
        }

        return view('admin/order_detail', [
            'title'     => 'Detail Pesanan ' . $order['invoice_code'],
            'pageTitle' => 'Kelola Pesanan ' . $order['invoice_code'],
            'order'     => $order,
            'rating'    => (new \App\Models\OrderRatingModel())->findByOrderId($id),
        ]);
    }

    public function updateOrderStatus(int $id)
    {
        $orderModel = new OrderModel();
        $order      = $orderModel->getOrderDetail($id);
        if (! $order) {
            return redirect()->to(site_url('admin/transaksi'))->with('error', 'Pesanan tidak ditemukan.');
        }

        $nextStatus   = (string) $this->request->getPost('status');
        $trackingNote = trim((string) $this->request->getPost('tracking_note'));

        $allowed = [
            'pending'          => ['processing', 'cancelled'],
            'processing'       => ['ready_for_pickup', 'delivering', 'completed', 'cancelled'],
            'ready_for_pickup' => ['completed', 'cancelled'],
            'delivering'       => ['completed', 'cancelled'],
            'completed'        => [],
            'cancelled'        => [],
        ];

        if (! in_array($nextStatus, $allowed[$order['status']] ?? [], true)) {
            return redirect()->back()->with('error', 'Transisi status pesanan tidak diizinkan.');
        }

        $defaultNote = match ($nextStatus) {
            'processing'       => 'Pembayaran terverifikasi, pesanan sedang dimasak di dapur.',
            'ready_for_pickup' => 'Pesanan matang dan siap diambil di outlet Seblak Nyemil Nyempil.',
            'delivering'       => 'Driver Kurir Lokal sedang mengantar pesanan ke alamat tujuan.',
            'completed'        => $order['fulfillment_type'] === 'pickup' ? 'Pesanan telah diambil di outlet.' : 'Pesanan selesai diterima pelanggan.',
            'cancelled'        => 'Pesanan dibatalkan oleh admin.',
            default            => 'Menunggu konfirmasi admin.',
        };

        $updateData = [
            'status'        => $nextStatus,
            'tracking_note' => $trackingNote !== '' ? $trackingNote : $defaultNote,
        ];

        if (($order['payment_status'] ?? 'unpaid') !== 'paid' && ($nextStatus === 'completed' || ($order['payment_method'] === 'transfer' && $nextStatus === 'processing'))) {
            $updateData['payment_status'] = 'paid';
            $updateData['paid_at']        = date('Y-m-d H:i:s');
        }

        if ($nextStatus === 'completed') {
            $updateData['received_at'] = date('Y-m-d H:i:s');
        }

        $orderModel->update($id, $updateData);

        if (! empty($order['user_id'])) {
            $statusLabel = OrderModel::STATUS_META[$nextStatus]['label'] ?? $nextStatus;
            $notifType   = $nextStatus === 'cancelled' ? 'warning' : 'success';
            (new \App\Models\NotificationModel())->pushForUser(
                (int) $order['user_id'],
                'Update Pesanan ' . $order['invoice_code'],
                'Status pesanan Anda: ' . $statusLabel . '. ' . ($updateData['tracking_note'] ?? ''),
                'user/pesanan/' . $id,
                $notifType
            );
        }

        if ($nextStatus === 'cancelled') {
            $productModel = new ProductModel();
            foreach ($order['items'] as $item) {
                $productModel->adjustStock((int) $item['product_id'], (int) $item['quantity']);
            }
        }

        return redirect()->back()->with('success', 'Status pesanan ' . $order['invoice_code'] . ' berhasil diperbarui.');
    }

    public function pos()
    {
        return view('admin/pos', [
            'title'     => 'Kasir Langsung - Admin',
            'pageTitle' => 'Kasir Penjualan Langsung',
            'products'  => (new ProductModel())->getCatalog('all', null, true),
            'customers' => (new UserModel())->getCustomers(),
            'promos'    => (new PromotionModel())->getActivePromos(),
        ]);
    }

    public function processPos()
    {
        $productIds   = $this->request->getPost('product_id') ?? [];
        $quantities   = $this->request->getPost('qty') ?? [];
        $itemNotes    = $this->request->getPost('item_note') ?? [];
        $productModel = new ProductModel();
        $selected     = [];

        foreach ($productIds as $idx => $pid) {
            $pid = (int) $pid;
            $qty = (int) ($quantities[$idx] ?? 0);
            if ($pid <= 0 || $qty <= 0) {
                continue;
            }
            $product = $productModel->find($pid);
            if (! $product || (int) $product['stock'] < $qty) {
                return redirect()->back()->with('error', 'Stok produk ' . ($product['name'] ?? '') . ' tidak mencukupi.');
            }
            $selected[] = [
                'product' => $product,
                'qty'     => $qty,
                'note'    => trim((string) ($itemNotes[$idx] ?? '')),
            ];
        }

        if (empty($selected)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 menu atau topping untuk diproses.');
        }

        $userId       = (int) $this->request->getPost('user_id');
        $walkInName   = trim((string) $this->request->getPost('customer_name'));
        $customerName = $walkInName !== '' ? $walkInName : 'Pembeli Langsung';
        $segment      = 'non_member';
        $isNonMember  = true;

        if ($userId > 0) {
            $member = (new UserModel())->find($userId);
            if ($member) {
                $customerName = $member['name'];
                $memberRfm    = (new RfmAnalyticsModel())->getCustomerRfmByUserId($userId);
                $segment      = $memberRfm['segment_key'];
                $isNonMember  = ((int) $memberRfm['frequency'] === 0);
            } else {
                $userId = 0;
            }
        }

        $subtotal = 0;
        foreach ($selected as $row) {
            $subtotal += (int) $row['product']['price'] * $row['qty'];
        }

        $promoCode   = trim((string) $this->request->getPost('promo_code'));
        $promotionId = null;
        $discount    = 0;

        if ($promoCode !== '') {
            $check = (new PromotionModel())->validatePromoForCustomer($promoCode, $subtotal, $segment, null, $isNonMember);
            if (! $check['valid']) {
                return redirect()->back()->with('error', $check['message']);
            }
            $promotionId = (int) $check['promotion']['id'];
            $discount    = (int) $check['discount'];
        }

        $orderModel = new OrderModel();
        $itemModel  = new OrderItemModel();
        $nowStr     = date('Y-m-d H:i:s');
        $rawPay     = (string) $this->request->getPost('payment_method');
        $payMethod  = in_array($rawPay, ['cod', 'transfer', 'qris'], true) ? $rawPay : 'cod';
        $isQris     = $payMethod === 'qris';

        $orderId = $orderModel->insert([
            'invoice_code'     => $orderModel->generateInvoiceCode(),
            'user_id'          => $userId > 0 ? $userId : null,
            'customer_name'    => $customerName,
            'promotion_id'     => $promotionId,
            'order_channel'    => 'walk_in',
            'fulfillment_type' => 'pickup',
            'courier_service'  => null,
            'shipping_cost'    => 0,
            'shipping_address' => 'Outlet Hessa Air Genting',
            'tracking_note'    => $isQris ? 'Menunggu pembayaran QRIS di kasir.' : 'Transaksi kasir langsung selesai',
            'payment_method'   => $payMethod,
            'payment_status'   => $isQris ? 'unpaid' : 'paid',
            'payment_token'    => $isQris ? $orderModel->generatePaymentToken() : null,
            'subtotal'         => $subtotal,
            'discount_amount'  => $discount,
            'total_amount'     => max(0, $subtotal - $discount),
            'status'           => $isQris ? 'pending' : 'completed',
            'paid_at'          => $isQris ? null : $nowStr,
            'received_at'      => $isQris ? null : $nowStr,
        ]);

        foreach ($selected as $row) {
            $p = $row['product'];
            $itemModel->insert([
                'order_id'      => $orderId,
                'product_id'    => (int) $p['id'],
                'quantity'      => $row['qty'],
                'unit_price'    => (int) $p['price'],
                'item_subtotal' => (int) $p['price'] * $row['qty'],
                'notes'         => $row['note'] !== '' ? $row['note'] : 'Kasir Langsung',
            ]);
            $productModel->adjustStock((int) $p['id'], -$row['qty']);
        }

        return redirect()->to(site_url('admin/transaksi/' . $orderId))
            ->with('success', $isQris
                ? 'Tagihan QRIS kasir berhasil dibuat. Silakan pindai QR di bawah untuk menyelesaikan pembayaran.'
                : 'Transaksi kasir langsung berhasil dicatat dan selesai.');
    }

    public function products()
    {
        $category = (string) ($this->request->getGet('kategori') ?? 'all');
        $keyword  = (string) ($this->request->getGet('q') ?? '');

        return view('owner/products', [
            'title'      => 'Katalog Produk & Stok - Admin',
            'pageTitle'  => 'Kelola Katalog Produk & Stok Harian',
            'products'   => (new ProductModel())->getCatalog($category, $keyword, false),
            'categories' => ProductModel::CATEGORY_LABELS,
            'category'   => $category,
            'keyword'    => $keyword,
            'actionBase' => 'admin/produk',
        ]);
    }

    public function saveProduct()
    {
        $res = (new ProductCrudService())->saveProduct($this->request);
        return redirect()->to(site_url('admin/produk'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateProduct(int $id)
    {
        $res = (new ProductCrudService())->saveProduct($this->request, $id);
        return redirect()->to(site_url('admin/produk'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function deleteProduct(int $id)
    {
        $res = (new ProductCrudService())->deleteProduct($id);
        return redirect()->to(site_url('admin/produk'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function customers()
    {
        return view('admin/customers', [
            'title'     => 'Data Pelanggan - Admin',
            'pageTitle' => 'Data Pelanggan Member',
            'customers' => (new RfmAnalyticsModel())->getCustomerRfmList(),
        ]);
    }

    public function customerDetail(int $id)
    {
        $customer = (new UserModel())->where('role', 'customer')->find($id);
        if (! $customer) {
            return redirect()->to(site_url('admin/pelanggan'))->with('error', 'Data pelanggan tidak ditemukan.');
        }

        return view('admin/customer_detail', [
            'title'     => 'Detail Pelanggan - ' . $customer['name'],
            'pageTitle' => 'Detail Pelanggan & Bukti Pembayaran',
            'customer'  => $customer,
            'rfm'       => (new RfmAnalyticsModel())->getCustomerRfmByUserId($id),
            'orders'    => (new OrderModel())->getCustomerOrders($id),
        ]);
    }

    public function carts()
    {
        return view('shared/abandoned_carts', [
            'title'     => 'Data Keranjang - Admin',
            'pageTitle' => 'Data Keranjang Belum Checkout',
            'baseRoute' => 'admin',
            'carts'     => (new \App\Models\CustomerCartModel())->getActiveCartsWithCustomers(),
        ]);
    }

    public function cartsData()
    {
        $carts = (new \App\Models\CustomerCartModel())->getActiveCartsWithCustomers();
        return $this->response->setJSON([
            'ok'    => true,
            'count' => count($carts),
            'carts' => $carts,
        ]);
    }

    public function addCustomer()
    {
        $res = (new AccountService())->saveAccount($this->request, null, true, false);
        if (! $res['ok']) {
            return redirect()->to(site_url('admin/pelanggan'))
                ->with('error', implode(' ', $res['errors']));
        }

        $newUser   = $res['user'] ?? [];
        $newUserId = (int) ($newUser['id'] ?? 0);
        $name      = (string) ($newUser['name'] ?? 'Member Baru');
        $username  = (string) ($newUser['username'] ?? '');
        $notif     = new \App\Models\NotificationModel();
        $notif->pushForRole(
            'owner',
            'Member Baru Didaftarkan',
            'Admin mendaftarkan member baru: ' . $name . ($username !== '' ? ' (@' . $username . ')' : '') . '.',
            $newUserId > 0 ? 'owner/pelanggan/' . $newUserId : 'owner/pelanggan',
            'info'
        );
        if ($newUserId > 0) {
            $notif->pushForUser(
                $newUserId,
                'Selamat Datang Member Baru!',
                'Akun member Anda telah didaftarkan oleh admin. Silakan lihat promo & menu terbaru kami.',
                'user/promo',
                'success'
            );
        }

        return redirect()->to(site_url('admin/pelanggan'))
            ->with('success', 'Member baru berhasil didaftarkan (kata sandi awal: user123).');
    }

    public function updateCustomer(int $id)
    {
        $target = (new UserModel())->where('role', 'customer')->find($id);
        if (! $target) {
            return redirect()->to(site_url('admin/pelanggan'))
                ->with('error', 'Data member tidak ditemukan.');
        }

        $res = (new AccountService())->saveAccount($this->request, $id, true, false);
        if (! $res['ok']) {
            return redirect()->to(site_url('admin/pelanggan'))
                ->with('error', implode(' ', $res['errors']));
        }

        return redirect()->to(site_url('admin/pelanggan'))
            ->with('success', 'Data member (' . $res['user']['name'] . ') berhasil diperbarui.');
    }

    public function promotions()
    {
        $promoModel = new PromotionModel();
        $promoModel->ensureNonMemberSupport();

        return view('admin/promotions', [
            'title'         => 'Kampanye & Voucher Promo - Admin',
            'pageTitle'     => 'Manajemen Voucher & Promo CRM',
            'promotions'    => $promoModel->getPromoUsageStats(),
            'segmentLabels' => PromotionModel::SEGMENT_LABELS,
        ]);
    }

    public function savePromo()
    {
        $res = (new \App\Libraries\PromotionCrudService())->savePromo($this->request, null);
        return redirect()->to(site_url('admin/promo'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updatePromo(int $id)
    {
        $res = (new \App\Libraries\PromotionCrudService())->savePromo($this->request, $id);
        return redirect()->to(site_url('admin/promo'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function togglePromo(int $id)
    {
        $res = (new \App\Libraries\PromotionCrudService())->togglePromo($id);
        return redirect()->to(site_url('admin/promo'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function deletePromo(int $id)
    {
        $res = (new \App\Libraries\PromotionCrudService())->deletePromo($id);
        return redirect()->to(site_url('admin/promo'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function reviews()
    {
        $star          = $this->request->getGet('bintang');
        $starFilter    = ($star !== null && $star !== '') ? (int) $star : null;
        $onlyUnreplied = $this->request->getGet('belum_dibalas') === '1';
        $ratingModel   = new \App\Models\OrderRatingModel();

        return view('shared/reviews_index', [
            'title'         => 'Rating & Ulasan - Admin',
            'pageTitle'     => 'Rating & Ulasan Pelanggan',
            'baseRoute'     => 'admin',
            'listRoute'     => 'admin/ulasan',
            'canReply'      => true,
            'starFilter'    => $starFilter,
            'onlyUnreplied' => $onlyUnreplied,
            'ratingSummary' => $ratingModel->getStoreSummary(),
            'reviews'       => $ratingModel->getReviewsList($starFilter, $onlyUnreplied),
        ]);
    }

    public function replyReview(int $id)
    {
        $res = (new \App\Models\OrderRatingModel())->submitReplyWithNotification(
            $id,
            (int) session('user_id'),
            'admin',
            (string) $this->request->getPost('admin_reply')
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
