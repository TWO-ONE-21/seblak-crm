<?php

namespace App\Controllers;

use App\Libraries\AccountService;
use App\Libraries\AutomationService;
use App\Libraries\ComplaintService;
use App\Libraries\CustomerCrmService;
use App\Libraries\OmnichannelService;
use App\Libraries\ProductCrudService;
use App\Models\ActivityLogModel;
use App\Models\InteractionModel;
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
            'indicators'            => (new RfmAnalyticsModel())->getExecutiveIndicators(30),
        ];
    }

    public function dashboard()
    {
        (new AutomationService())->runDailyAutomation(false);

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
        } elseif ($nextStatus === 'completed' && ! empty($order['user_id'])) {
            (new CustomerCrmService())->syncAfterOrderEvent((int) $order['user_id'], true);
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

        if ($userId > 0) {
            (new CustomerCrmService())->syncAfterOrderEvent($userId, ! $isQris);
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
        $data = (new CustomerCrmService())->getCustomersPageData($this->request->getGet());

        return view('shared/customers_manage', array_merge($data, [
            'title'     => 'Data Pelanggan - Admin',
            'pageTitle' => 'Manajemen Data Pelanggan (Baru / Loyal / VIP)',
            'baseRoute' => 'admin',
        ]));
    }

    public function customerDetail(int $id)
    {
        $detail = (new CustomerCrmService())->getCustomerDetailData($id);
        if (! $detail) {
            return redirect()->to(site_url('admin/pelanggan'))->with('error', 'Data pelanggan tidak ditemukan.');
        }

        return view('shared/customer_detail', array_merge($detail, [
            'title'     => 'Detail Pelanggan - ' . $detail['customer']['name'],
            'pageTitle' => 'Profil 360° Pelanggan & Jejak Interaksi',
            'baseRoute' => 'admin',
            'channels'  => InteractionModel::CHANNELS,
            'intTypes'  => InteractionModel::TYPES,
        ]));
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
        $res = (new CustomerCrmService())->saveCustomer($this->request, null);
        return redirect()->to(site_url('admin/pelanggan'))->withInput()
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateCustomer(int $id)
    {
        $res = (new CustomerCrmService())->saveCustomer($this->request, $id);
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function deleteCustomer(int $id)
    {
        $res = (new CustomerCrmService())->deleteCustomer($id);
        return redirect()->to(site_url('admin/pelanggan'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function interactions()
    {
        $filters = [
            'channel' => trim((string) ($this->request->getGet('channel') ?? '')),
            'type'    => trim((string) ($this->request->getGet('type') ?? '')),
            'status'  => trim((string) ($this->request->getGet('status') ?? '')),
            'q'       => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        return view('shared/interactions', [
            'title'        => 'Log Interaksi Pelanggan - Admin',
            'pageTitle'    => 'Manajemen Interaksi & Komunikasi Pelanggan',
            'baseRoute'    => 'admin',
            'interactions' => (new InteractionModel())->getList($filters),
            'customers'    => (new UserModel())->getCustomers(),
            'channels'     => InteractionModel::CHANNELS,
            'types'        => InteractionModel::TYPES,
            'statuses'     => InteractionModel::STATUS_META,
            'filters'      => $filters,
        ]);
    }

    public function addInteraction()
    {
        $res = (new CustomerCrmService())->recordInteraction($this->request, (int) session('user_id'));
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateInteractionStatus(int $id)
    {
        $res = (new CustomerCrmService())->updateInteractionStatus($id, (string) $this->request->getPost('status'));
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function pipeline()
    {
        $data = (new CustomerCrmService())->getPipelineBoardData($this->request->getGet('q'));

        return view('shared/pipeline', array_merge($data, [
            'title'     => 'Sales Pipeline - Admin',
            'pageTitle' => 'Sales Pipeline (Prospek → Negosiasi → Deal → Loyal)',
            'baseRoute' => 'admin',
        ]));
    }

    public function movePipeline(int $id)
    {
        $notes = $this->request->getPost('pipeline_notes');
        $res   = (new CustomerCrmService())->movePipelineStage(
            $id,
            (string) $this->request->getPost('pipeline_stage'),
            $notes !== null ? (string) $notes : null
        );
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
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

    public function activityLogs()
    {
        $data = (new ActivityLogModel())->buildFilterViewData($this->request->getGet());

        return view('shared/activity_logs', array_merge($data, [
            'title'     => 'Log Aktivitas Keamanan - Admin',
            'pageTitle' => 'Log Aktivitas & Audit Keamanan',
            'roleBase'  => 'admin',
        ]));
    }

    public function complaints()
    {
        $data = (new ComplaintService())->getManageListData($this->request->getGet());

        return view('shared/complaints_manage', array_merge($data, [
            'title'     => 'Manajemen Komplain - Admin',
            'pageTitle' => 'Tiket Komplain & Dukungan Pelanggan',
            'baseRoute' => 'admin',
        ]));
    }

    public function addComplaint()
    {
        $res = (new ComplaintService())->createCrossChannelTicket($this->request, (int) session('user_id'));
        return redirect()->to(site_url('admin/komplain'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function complaintDetail(int $id)
    {
        $data = (new ComplaintService())->getDetailViewData($id);
        if (! $data) {
            return redirect()->to(site_url('admin/komplain'))->with('error', 'Tiket komplain tidak ditemukan.');
        }

        return view('shared/complaint_detail', array_merge($data, [
            'title'     => 'Tiket ' . $data['ticket']['ticket_code'] . ' - Admin',
            'pageTitle' => 'Penanganan Tiket ' . $data['ticket']['ticket_code'],
            'baseRoute' => 'admin',
        ]));
    }

    public function replyComplaint(int $id)
    {
        $res = (new ComplaintService())->addReply(
            $id,
            (int) session('user_id'),
            'admin',
            (string) $this->request->getPost('message'),
            (string) ($this->request->getPost('channel') ?: 'web'),
            $this->request->getPost('next_status') ?: null
        );

        return redirect()->to(site_url('admin/komplain/' . $id))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateComplaintStatus(int $id)
    {
        $res = (new ComplaintService())->updateStatus(
            $id,
            (string) $this->request->getPost('status'),
            $this->request->getPost('assigned_to') ? (int) $this->request->getPost('assigned_to') : null,
            $this->request->getPost('priority') ?: null
        );

        return redirect()->to(site_url('admin/komplain/' . $id))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function mergeComplaint(int $id)
    {
        $res = (new ComplaintService())->mergeTickets(
            $id,
            (int) $this->request->getPost('target_complaint_id'),
            (int) session('user_id')
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function inbox()
    {
        $data = (new OmnichannelService())->getInboxPageData($this->request->getGet());

        return view('shared/omnichannel', array_merge($data, [
            'title'     => 'Omnichannel Inbox - Admin',
            'pageTitle' => 'Integrasi Web & Media Digital (Inbox Terpadu)',
            'baseRoute' => 'admin',
        ]));
    }

    public function inboxSave()
    {
        $res = (new OmnichannelService())->saveInboundOrReply($this->request, (int) session('user_id'));
        return redirect()->to(site_url('admin/inbox'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function inboxConvert(int $id)
    {
        $res = (new OmnichannelService())->convertToComplaint($id, (int) session('user_id'), 'admin');
        if (! empty($res['redirect'])) {
            return redirect()->to($res['redirect'])->with($res['ok'] ? 'success' : 'error', $res['message']);
        }
        return redirect()->to(site_url('admin/inbox'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
