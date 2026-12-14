<?php

namespace App\Controllers;

use App\Libraries\AccountService;
use App\Libraries\ComplaintService;
use App\Models\ComplaintModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\PromotionModel;
use App\Models\RfmAnalyticsModel;
use App\Models\StoreProfileModel;
use App\Models\UserModel;

class UserController extends BaseController
{
    public const COURIER_OPTIONS = [
        'hemat'   => ['label' => 'Kurir Hemat Hessa (Estimasi 25–35 mnt)', 'cost' => 5000],
        'express' => ['label' => 'Kurir Lokal Express (Estimasi 15–20 mnt)', 'cost' => 8000],
    ];

    public function catalog()
    {
        $category   = (string) ($this->request->getGet('kategori') ?? 'all');
        $keyword    = (string) ($this->request->getGet('q') ?? '');
        $isCustomer = (bool) session()->get('is_logged_in') && session()->get('user_role') === 'customer';
        $rfm        = $isCustomer
            ? (new RfmAnalyticsModel())->getCustomerRfmByUserId((int) session('user_id'))
            : null;
        $segmentKey          = $rfm['segment_key'] ?? 'all';
        $isNonMemberEligible = ! $isCustomer || ((int) ($rfm['frequency'] ?? 0) === 0);
        $ratingModel         = new \App\Models\OrderRatingModel();

        return view('user/catalog', [
            'title'          => 'Katalog Menu - Seblak Nyemil Nyempil',
            'pageTitle'      => 'Katalog Menu & Pemesanan Daring',
            'products'       => (new ProductModel())->getCatalog($category, $keyword, true),
            'categories'     => ProductModel::CATEGORY_LABELS,
            'category'       => $category,
            'keyword'        => $keyword,
            'rfm'            => $rfm,
            'promos'         => (new PromotionModel())->getEligiblePromosForSegment($segmentKey, null, $isNonMemberEligible),
            'cart'           => session()->get('cart') ?? [],
            'ratingSummary'  => $ratingModel->getStoreSummary(),
            'productRatings' => $ratingModel->getProductRatingStats(),
        ]);
    }

    public function addToCart()
    {
        $productId = (int) $this->request->getPost('product_id');
        $qty       = max(1, (int) ($this->request->getPost('qty') ?? 1));
        $level     = trim((string) $this->request->getPost('level_pedas'));
        $kuahType  = trim((string) $this->request->getPost('kuah_type'));
        $extraNote = trim((string) $this->request->getPost('notes'));

        $product = (new ProductModel())->find($productId);
        if (! $product || (int) $product['is_available'] !== 1) {
            return $this->respondCartMutation(false, 'Produk tidak tersedia.', null, 404);
        }

        $cart              = session()->get('cart') ?? [];
        $currentProductQty = $this->getProductCartQty($cart, $productId);
        if ($currentProductQty + $qty > (int) $product['stock']) {
            $remaining = max(0, (int) $product['stock'] - $currentProductQty);
            $msg       = $remaining > 0
                ? "Stok {$product['name']} tidak mencukupi (maksimal tambah {$remaining} lagi)."
                : "Stok {$product['name']} di keranjang sudah mencapai batas ({$product['stock']}).";

            return $this->respondCartMutation(false, $msg, null, 422);
        }

        $noteParts = [];
        if ((int) $product['allow_custom_seblak'] === 1) {
            $noteParts[] = 'Level ' . ($level !== '' ? $level : '3');
            if (in_array($product['category'], ['seblak', 'paket'], true) && $kuahType !== '') {
                $noteParts[] = $kuahType;
            }
        }
        if ($extraNote !== '') {
            $noteParts[] = $extraNote;
        }
        $finalNote = implode(' | ', $noteParts);

        $key = md5($productId . '|' . $finalNote);

        if (isset($cart[$key])) {
            $cart[$key]['qty'] += $qty;
        } else {
            $cart[$key] = [
                'key'        => $key,
                'product_id' => $productId,
                'name'       => $product['name'],
                'price'      => (int) $product['price'],
                'image_path' => $product['image_path'],
                'qty'        => $qty,
                'notes'      => $finalNote,
            ];
        }

        session()->set('cart', $cart);
        return $this->respondCartMutation(true, $product['name'] . ' ditambahkan ke keranjang.', $key);
    }

    public function updateCart()
    {
        $key  = (string) $this->request->getPost('key');
        $qty  = (int) $this->request->getPost('qty');
        $cart = session()->get('cart') ?? [];

        if (! isset($cart[$key])) {
            return $this->respondCartMutation(false, 'Item tidak ditemukan di keranjang.', null, 404);
        }

        if ($qty <= 0) {
            $removedName = $cart[$key]['name'] ?? 'Item';
            unset($cart[$key]);
            session()->set('cart', $cart);
            return $this->respondCartMutation(true, $removedName . ' dihapus dari keranjang.');
        }

        $productId = (int) $cart[$key]['product_id'];
        $product   = (new ProductModel())->find($productId);
        if (! $product || (int) $product['is_available'] !== 1) {
            return $this->respondCartMutation(false, 'Produk tidak tersedia.', null, 422);
        }

        $otherQty = $this->getProductCartQty($cart, $productId, $key);
        if ($otherQty + $qty > (int) $product['stock']) {
            $maxForLine = max(0, (int) $product['stock'] - $otherQty);
            return $this->respondCartMutation(
                false,
                "Stok {$product['name']} tidak mencukupi (maksimal {$maxForLine}).",
                $key,
                422
            );
        }

        $cart[$key]['qty'] = $qty;
        session()->set('cart', $cart);
        return $this->respondCartMutation(true, 'Keranjang diperbarui.', $key);
    }

    public function removeCart()
    {
        $key  = (string) $this->request->getPost('key');
        $cart = session()->get('cart') ?? [];
        unset($cart[$key]);
        session()->set('cart', $cart);

        return $this->respondCartMutation(true, 'Item dihapus dari keranjang.');
    }

    public function clearCart()
    {
        session()->remove('cart');
        return $this->respondCartMutation(true, 'Keranjang dikosongkan.', null, 200, site_url('user/katalog'));
    }

    private function getProductCartQty(array $cart, int $productId, ?string $excludeKey = null): int
    {
        $total = 0;
        foreach ($cart as $k => $item) {
            if ($excludeKey !== null && (string) $k === $excludeKey) {
                continue;
            }
            if ((int) ($item['product_id'] ?? 0) === $productId) {
                $total += max(0, (int) ($item['qty'] ?? 0));
            }
        }
        return $total;
    }

    private function respondCartMutation(
        bool $ok,
        string $message,
        ?string $addedKey = null,
        int $statusCode = 200,
        ?string $redirectUrl = null
    ) {
        if ($ok && session('is_logged_in') && session('user_role') === 'customer') {
            (new \App\Models\CustomerCartModel())->syncUserCart((int) session('user_id'), session()->get('cart') ?? []);
        }

        $wantsJson = $this->request->isAJAX()
            || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json');

        if ($wantsJson) {
            $summary = cart_summary();
            return $this->response->setStatusCode($statusCode)->setJSON([
                'ok'        => $ok,
                'message'   => $message,
                'cart'      => $summary['items'],
                'count'     => $summary['count'],
                'subtotal'  => $summary['subtotal'],
                'added_key' => $addedKey,
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $target = $redirectUrl ? redirect()->to($redirectUrl) : redirect()->back();
        return $target->with($ok ? 'success' : 'error', $message);
    }

    public function checkout()
    {
        $cart     = session()->get('cart') ?? [];
        $userId   = (int) session('user_id');
        $rfm      = (new RfmAnalyticsModel())->getCustomerRfmByUserId($userId);
        $summary  = cart_summary($cart);
        $subtotal = $summary['subtotal'];

        return view('user/checkout', [
            'title'          => 'Keranjang & Checkout - Seblak Nyemil Nyempil',
            'pageTitle'      => 'Keranjang Belanja & Checkout',
            'cart'           => $cart,
            'subtotal'       => $subtotal,
            'user'           => (new UserModel())->find($userId),
            'rfm'            => $rfm,
            'promos'         => (new PromotionModel())->getEligiblePromosForSegment($rfm['segment_key'], null, (int) $rfm['frequency'] === 0),
            'store'          => (new StoreProfileModel())->getProfile(),
            'courierOptions' => self::COURIER_OPTIONS,
            'bankOptions'    => OrderModel::BANK_OPTIONS,
        ]);
    }

    public function checkPromo()
    {
        $code     = (string) $this->request->getPost('promo_code');
        $subtotal = (int) $this->request->getPost('subtotal');
        $rfm      = (new RfmAnalyticsModel())->getCustomerRfmByUserId((int) session('user_id'));
        $res      = (new PromotionModel())->validatePromoForCustomer($code, $subtotal, $rfm['segment_key'], null, (int) $rfm['frequency'] === 0);

        return $this->response->setJSON([
            'valid'    => $res['valid'],
            'message'  => $res['message'],
            'discount' => $res['discount'],
            'code'     => $res['promotion']['code'] ?? '',
        ]);
    }

    public function processCheckout()
    {
        $cart = session()->get('cart') ?? [];
        if (empty($cart)) {
            return redirect()->to(site_url('user/katalog'))->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $userId          = (int) session('user_id');
        $user            = (new UserModel())->find($userId);
        $fulfillmentType = ((string) $this->request->getPost('fulfillment_type') === 'pickup') ? 'pickup' : 'delivery';
        $courierKey      = (string) ($this->request->getPost('courier_key') ?? 'hemat');
        $rawPay          = (string) $this->request->getPost('payment_method');
        $paymentMethod   = in_array($rawPay, ['cod', 'transfer', 'qris'], true) ? $rawPay : 'cod';
        $shippingAddress = trim((string) $this->request->getPost('shipping_address'));

        if ($fulfillmentType === 'delivery' && $shippingAddress === '') {
            $shippingAddress = (string) ($user['address'] ?? '');
            if ($shippingAddress === '') {
                return redirect()->back()->withInput()->with('error', 'Alamat pengiriman wajib diisi untuk layanan antar.');
            }
        }

        $productModel = new ProductModel();
        $subtotal     = 0;
        foreach ($cart as $item) {
            $product = $productModel->find($item['product_id']);
            if (! $product || (int) $product['is_available'] !== 1 || (int) $product['stock'] < $item['qty']) {
                return redirect()->back()->with('error', 'Stok ' . $item['name'] . ' tidak mencukupi.');
            }
            $subtotal += (int) $product['price'] * (int) $item['qty'];
        }

        $shippingCost   = 0;
        $courierService = null;
        if ($fulfillmentType === 'delivery') {
            $opt            = self::COURIER_OPTIONS[$courierKey] ?? self::COURIER_OPTIONS['hemat'];
            $shippingCost   = $opt['cost'];
            $courierService = $opt['label'];
        }

        $promoCode   = trim((string) $this->request->getPost('promo_code'));
        $promotionId = null;
        $discount    = 0;
        if ($promoCode !== '') {
            $rfm   = (new RfmAnalyticsModel())->getCustomerRfmByUserId($userId);
            $check = (new PromotionModel())->validatePromoForCustomer($promoCode, $subtotal, $rfm['segment_key'], null, (int) $rfm['frequency'] === 0);
            if (! $check['valid']) {
                return redirect()->back()->withInput()->with('error', $check['message']);
            }
            $promotionId = (int) $check['promotion']['id'];
            $discount    = (int) $check['discount'];
        }

        $orderModel = new OrderModel();
        $itemModel  = new OrderItemModel();
        $orderModel->ensureTransferColumns();

        $invoiceCode  = $orderModel->generateInvoiceCode();
        $transferBank = null;
        $transferCode = null;
        $paymentProof = null;

        if ($paymentMethod === 'transfer') {
            $rawBank      = (string) ($this->request->getPost('transfer_bank') ?? 'mandiri');
            $transferBank = isset(OrderModel::BANK_OPTIONS[$rawBank]) ? $rawBank : 'mandiri';
            $transferCode = $orderModel->generateTransferCode($transferBank, $invoiceCode);

            $proofRes = $this->saveUploadedPaymentProof(false);
            if (! $proofRes['ok']) {
                return redirect()->back()->withInput()->with('error', $proofRes['error']);
            }
            $paymentProof = $proofRes['path'];
        }

        $trackingNote = match ($paymentMethod) {
            'qris'     => 'Menunggu pembayaran QRIS oleh pelanggan.',
            'transfer' => $paymentProof !== null
                ? 'Bukti transfer ke ' . OrderModel::BANK_OPTIONS[$transferBank]['name'] . ' telah diunggah, menunggu verifikasi admin.'
                : 'Menunggu transfer ke rekening ' . OrderModel::BANK_OPTIONS[$transferBank]['name'] . ' (' . OrderModel::BANK_OPTIONS[$transferBank]['account'] . ').',
            default    => 'Pesanan daring baru masuk, menunggu konfirmasi admin.',
        };

        $orderId = $orderModel->insert([
            'invoice_code'     => $invoiceCode,
            'user_id'          => $userId,
            'customer_name'    => $user['name'] ?? session('user_name'),
            'promotion_id'     => $promotionId,
            'order_channel'    => 'online',
            'fulfillment_type' => $fulfillmentType,
            'courier_service'  => $courierService,
            'shipping_cost'    => $shippingCost,
            'shipping_address' => $fulfillmentType === 'pickup' ? 'Ambil langsung di outlet Hessa Air Genting' : $shippingAddress,
            'tracking_note'    => $trackingNote,
            'payment_method'   => $paymentMethod,
            'payment_status'   => 'unpaid',
            'payment_token'    => $paymentMethod === 'qris' ? $orderModel->generatePaymentToken() : null,
            'transfer_bank'    => $transferBank,
            'transfer_code'    => $transferCode,
            'payment_proof'    => $paymentProof,
            'subtotal'         => $subtotal,
            'discount_amount'  => $discount,
            'total_amount'     => max(0, $subtotal - $discount) + $shippingCost,
            'status'           => 'pending',
        ]);

        foreach ($cart as $item) {
            $itemModel->insert([
                'order_id'      => $orderId,
                'product_id'    => $item['product_id'],
                'quantity'      => $item['qty'],
                'unit_price'    => $item['price'],
                'item_subtotal' => $item['price'] * $item['qty'],
                'notes'         => $item['notes'],
            ]);
            $productModel->adjustStock($item['product_id'], -$item['qty']);
        }

        session()->remove('cart');
        if ($userId > 0) {
            (new \App\Models\CustomerCartModel())->clearUserCart($userId);
            (new \App\Libraries\CustomerCrmService())->syncAfterOrderEvent($userId, false);
        }

        $notif      = new \App\Models\NotificationModel();
        $custLabel  = $user['name'] ?? session('user_name') ?? 'Pelanggan';
        $totalFmt   = rupiah(max(0, $subtotal - $discount) + $shippingCost);
        $notifTitle = ($paymentMethod === 'transfer' && $paymentProof !== null)
            ? 'Pesanan + Bukti Transfer Baru'
            : 'Pesanan Daring Baru ' . $invoiceCode;
        $notifMsg = $custLabel . ' membuat pesanan ' . $invoiceCode . ' (' . $totalFmt . ').';
        $notif->pushForRole('admin', $notifTitle, $notifMsg, 'admin/transaksi/' . $orderId, ($paymentMethod === 'transfer' && $paymentProof !== null) ? 'warning' : 'info');
        $notif->pushForRole('owner', $notifTitle, $notifMsg, 'owner/transaksi/' . $orderId, 'info');
        $notif->pushForUser($userId, 'Pesanan ' . $invoiceCode . ' Berhasil Dibuat', $trackingNote, 'user/pesanan/' . $orderId, 'success');

        $successMsg = match (true) {
            $paymentMethod === 'qris' => 'Pesanan berhasil dibuat! Silakan pindai kode QRIS di bawah dan tekan tombol Bayar.',
            $paymentMethod === 'transfer' && $paymentProof === null => 'Pesanan berhasil dibuat! Silakan transfer ke nomor rekening ' . OrderModel::BANK_OPTIONS[$transferBank]['name'] . ' di bawah, lalu unggah bukti transfer.',
            $paymentMethod === 'transfer' => 'Pesanan & bukti transfer berhasil dikirim! Menunggu verifikasi admin.',
            default => 'Pesanan berhasil dibuat! Silakan pantau status pesanan Anda.',
        };

        return redirect()->to(site_url('user/pesanan/' . $orderId))
            ->with('success', $successMsg);
    }

    public function uploadPaymentProof(int $id)
    {
        $orderModel = new OrderModel();
        $orderModel->ensureTransferColumns();
        $order = $orderModel->find($id);

        if (! $order || (int) $order['user_id'] !== (int) session('user_id')) {
            return redirect()->to(site_url('user/pesanan'))->with('error', 'Pesanan tidak ditemukan.');
        }

        if ($order['payment_method'] !== 'transfer' || $order['status'] === 'cancelled' || ($order['payment_status'] ?? 'unpaid') === 'paid') {
            return redirect()->back()->with('error', 'Pesanan ini tidak memerlukan unggah bukti transfer.');
        }

        $proofRes = $this->saveUploadedPaymentProof(true);
        if (! $proofRes['ok']) {
            return redirect()->back()->with('error', $proofRes['error']);
        }

        $bankInfo = transfer_bank_info($order['transfer_bank'] ?? null);
        $bankName = $bankInfo['name'] ?? 'Bank Tujuan';

        $orderModel->update($id, [
            'payment_proof' => $proofRes['path'],
            'tracking_note' => 'Bukti transfer ke ' . $bankName . ' telah diunggah pelanggan, menunggu verifikasi admin.',
        ]);

        $notif = new \App\Models\NotificationModel();
        $msg   = 'Pelanggan mengunggah bukti transfer ke ' . $bankName . ' untuk faktur ' . $order['invoice_code'] . '.';
        $notif->pushForRole('admin', 'Bukti Transfer Masuk', $msg, 'admin/transaksi/' . $id, 'warning');
        $notif->pushForRole('owner', 'Bukti Transfer Masuk', $msg, 'owner/transaksi/' . $id, 'info');
        $notif->pushForUser((int) session('user_id'), 'Bukti Transfer Terkirim', 'Bukti pembayaran untuk ' . $order['invoice_code'] . ' sedang dicek admin.', 'user/pesanan/' . $id, 'success');

        return redirect()->to(site_url('user/pesanan/' . $id))
            ->with('success', 'Bukti transfer berhasil dikirim! Admin akan segera memverifikasi pembayaran Anda.');
    }

    /**
     * @return array{ok: bool, path: ?string, error: ?string}
     */
    private function saveUploadedPaymentProof(bool $required): array
    {
        $file = $this->request->getFile('payment_proof');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $required
                ? ['ok' => false, 'path' => null, 'error' => 'Pilih file bukti transfer terlebih dahulu (JPG/PNG/WEBP/PDF).']
                : ['ok' => true, 'path' => null, 'error' => null];
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return ['ok' => false, 'path' => null, 'error' => 'Gagal mengunggah file bukti transfer.'];
        }

        $ext = strtolower($file->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Bukti transfer harus berupa gambar JPG/PNG/WEBP atau PDF.'];
        }

        $targetDir = FCPATH . 'uploads/payments';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return ['ok' => true, 'path' => 'uploads/payments/' . $newName, 'error' => null];
    }

    public function orders()
    {
        $userId = (int) session('user_id');
        return view('user/orders', [
            'title'      => 'Pesanan Saya - Seblak Nyemil Nyempil',
            'pageTitle'  => 'Pesanan Saya & Pelacakan Status',
            'orders'     => (new OrderModel())->getCustomerOrders($userId),
            'ratingsMap' => $this->getUserRatingsMap($userId),
        ]);
    }

    public function ordersData()
    {
        $userId = (int) session('user_id');
        $orders = (new OrderModel())->getCustomerOrders($userId);

        return $this->response->setJSON([
            'ok'        => true,
            'count'     => count($orders),
            'rows_html' => view('user/_orders_rows', [
                'orders'     => $orders,
                'ratingsMap' => $this->getUserRatingsMap($userId),
            ]),
        ]);
    }

    private function getUserRatingsMap(int $userId): array
    {
        $ratingModel = new \App\Models\OrderRatingModel();
        $ratingModel->ensureTable();
        $map = [];
        foreach ($ratingModel->where('user_id', $userId)->findAll() as $r) {
            $map[(int) $r['order_id']] = $r;
        }
        return $map;
    }

    public function orderStatusData(int $id)
    {
        $userId = (int) session('user_id');
        $order  = (new OrderModel())->getOrderDetail($id);
        if (! $order || (int) $order['user_id'] !== $userId) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false]);
        }

        $rating = (new \App\Models\OrderRatingModel())->findByOrderId($id);
        $st     = order_status_badge($order['status']);
        $pst    = order_payment_badge($order);

        return $this->response->setJSON([
            'ok'            => true,
            'status'        => $order['status'],
            'status_label'  => $st['label'],
            'status_badge'  => $st['badge'],
            'payment_label' => $pst['label'],
            'payment_badge' => $pst['badge'],
            'tracking_html' => view('user/_order_tracking_panel', ['order' => $order]),
            'admin_reply'   => $rating['admin_reply'] ?? '',
            'replied_role'  => $rating['replied_role'] ?? '',
            'replier_name'  => $rating['replier_name'] ?? '',
        ]);
    }

    public function orderDetail(int $id)
    {
        $order = (new OrderModel())->getOrderDetail($id);
        if (! $order || (int) $order['user_id'] !== (int) session('user_id')) {
            return redirect()->to(site_url('user/pesanan'))->with('error', 'Pesanan tidak ditemukan.');
        }

        return view('user/order_detail', [
            'title'     => 'Lacak Pesanan ' . $order['invoice_code'],
            'pageTitle' => 'Detail & Pelacakan Pesanan',
            'order'     => $order,
            'rating'    => (new \App\Models\OrderRatingModel())->findByOrderId($id),
        ]);
    }

    public function submitRating(int $id)
    {
        $userId = (int) session('user_id');
        $order  = (new OrderModel())->find($id);
        if (! $order || (int) $order['user_id'] !== $userId) {
            return redirect()->to(site_url('user/pesanan'))->with('error', 'Pesanan tidak ditemukan.');
        }

        if ($order['status'] !== 'completed') {
            return redirect()->back()->with('error', 'Rating hanya dapat diberikan setelah pesanan selesai diterima.');
        }

        $ratingModel = new \App\Models\OrderRatingModel();
        if ($ratingModel->findByOrderId($id) !== null) {
            return redirect()->back()->with('info', 'Anda sudah memberikan penilaian untuk pesanan ini.');
        }

        $stars  = (int) $this->request->getPost('rating');
        $review = trim((string) $this->request->getPost('review_text'));
        if ($stars < 1 || $stars > 5) {
            return redirect()->back()->withInput()->with('error', 'Pilih nilai rating antara 1 sampai 5 bintang.');
        }

        $ratingModel->insert([
            'order_id'    => $id,
            'user_id'     => $userId,
            'rating'      => $stars,
            'review_text' => $review !== '' ? $review : null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $notif    = new \App\Models\NotificationModel();
        $custName = session('user_name') ?? 'Pelanggan';
        $msg      = $custName . ' memberi rating ' . $stars . '/5 untuk pesanan ' . $order['invoice_code'] . '.';
        $notif->pushForRole('admin', 'Rating Baru Diterima', $msg, 'admin/transaksi/' . $id, 'success');
        $notif->pushForRole('owner', 'Rating Baru Diterima', $msg, 'owner/transaksi/' . $id, 'success');

        return redirect()->to(site_url('user/pesanan/' . $id))
            ->with('success', 'Terima kasih! Rating ' . $stars . ' bintang Anda berhasil tersimpan.');
    }

    public function confirmReceived(int $id)
    {
        $orderModel = new OrderModel();
        $order      = $orderModel->find($id);

        if (! $order || (int) $order['user_id'] !== (int) session('user_id')) {
            return redirect()->to(site_url('user/pesanan'))->with('error', 'Pesanan tidak ditemukan.');
        }

        if (! in_array($order['status'], ['delivering', 'ready_for_pickup'], true)) {
            return redirect()->back()->with('error', 'Pesanan belum berada pada tahap pengiriman atau siap diambil.');
        }

        $updateData = [
            'status'        => 'completed',
            'received_at'   => date('Y-m-d H:i:s'),
            'tracking_note' => 'Pesanan telah dikonfirmasi diterima oleh pelanggan.',
        ];
        if (($order['payment_status'] ?? 'unpaid') !== 'paid') {
            $updateData['payment_status'] = 'paid';
            $updateData['paid_at']        = date('Y-m-d H:i:s');
        }

        $orderModel->update($id, $updateData);
        (new \App\Libraries\CustomerCrmService())->syncAfterOrderEvent((int) $order['user_id'], true);

        return redirect()->to(site_url('user/pesanan/' . $id))
            ->with('success', 'Terima kasih! Pesanan selesai diterima dan poin loyalitas RFM Anda otomatis terbarui.');
    }

    public function promos()
    {
        $rfm        = (new RfmAnalyticsModel())->getCustomerRfmByUserId((int) session('user_id'));
        $promoModel = new PromotionModel();

        return view('user/promos', [
            'title'          => 'Promo Tersedia - Seblak Nyemil Nyempil',
            'pageTitle'      => 'Promo & Keuntungan Member RFM',
            'rfm'            => $rfm,
            'eligiblePromos' => $promoModel->getEligiblePromosForSegment($rfm['segment_key'], null, (int) $rfm['frequency'] === 0),
            'allPromos'      => $promoModel->getActivePromos(),
            'segmentLabels'  => PromotionModel::SEGMENT_LABELS,
        ]);
    }

    public function profile()
    {
        $userId = (int) session('user_id');

        return view('user/profile', [
            'title'     => 'Profil & Riwayat - Seblak Nyemil Nyempil',
            'pageTitle' => 'Profil Member & Riwayat Belanja',
            'user'      => (new UserModel())->find($userId),
            'rfm'       => (new RfmAnalyticsModel())->getCustomerRfmByUserId($userId),
            'orders'    => (new OrderModel())->getCustomerOrders($userId),
        ]);
    }

    public function saveProfile()
    {
        $userId = (int) session('user_id');
        $res    = (new AccountService())->saveAccount($this->request, $userId, true, true);
        if (! $res['ok']) {
            return redirect()->to(site_url('user/profil'))
                ->withInput()
                ->with('error', implode(' ', $res['errors']));
        }

        return redirect()->to(site_url('user/profil'))
            ->with('success', 'Profil & data login member berhasil diperbarui.');
    }

    public function documentation()
    {
        $store = (new StoreProfileModel())->getProfile();

        return view('user/documentation', [
            'title'     => 'Dokumentasi UMKM - ' . $store['store_name'],
            'pageTitle' => 'Dokumentasi Toko, Owner & Lokasi Outlet',
            'store'     => $store,
            'products'  => (new ProductModel())->where('is_available', 1)->findAll(8),
        ]);
    }

    public function reviews()
    {
        $star        = $this->request->getGet('bintang');
        $starFilter  = ($star !== null && $star !== '') ? (int) $star : null;
        $ratingModel = new \App\Models\OrderRatingModel();

        return view('shared/reviews_index', [
            'title'         => 'Ulasan & Rating Pelanggan - Seblak Nyemil Nyempil',
            'pageTitle'     => 'Rating & Ulasan Pelanggan',
            'baseRoute'     => 'user',
            'listRoute'     => 'user/ulasan',
            'canReply'      => false,
            'starFilter'    => $starFilter,
            'onlyUnreplied' => false,
            'ratingSummary' => $ratingModel->getStoreSummary(),
            'reviews'       => $ratingModel->getReviewsList($starFilter, false),
        ]);
    }

    public function complaints()
    {
        $userId = (int) session('user_id');
        $model  = new ComplaintModel();

        return view('user/complaints', [
            'title'      => 'Pusat Bantuan & Komplain - Seblak Nyemil Nyempil',
            'pageTitle'  => 'Pusat Bantuan & Tiket Komplain',
            'complaints' => $model->getList(['user_id' => $userId], 50),
            'counts'     => $model->countByStatus($userId),
            'orders'     => (new OrderModel())->getCustomerOrders($userId),
            'categories' => ComplaintModel::CATEGORIES,
            'priorities' => ComplaintModel::PRIORITIES,
            'statusMeta' => ComplaintModel::STATUS_META,
        ]);
    }

    public function createComplaint()
    {
        $userId  = (int) session('user_id');
        $service = new ComplaintService();
        $upload  = $service->handleAttachmentUpload($this->request);
        if (! $upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        $res = $service->createTicket([
            'user_id'     => $userId,
            'order_id'    => $this->request->getPost('order_id'),
            'channel'     => 'web',
            'category'    => $this->request->getPost('category') ?: 'Pesanan & Menu',
            'subject'     => $this->request->getPost('subject'),
            'description' => $this->request->getPost('description'),
            'priority'    => $this->request->getPost('priority') ?: 'normal',
        ], $upload['path']);

        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }

        return redirect()->to(site_url('user/komplain/' . $res['complaint_id']))
            ->with('success', $res['message']);
    }

    public function complaintDetail(int $id)
    {
        $data = (new ComplaintService())->getDetailViewData($id);
        if (! $data || (int) $data['ticket']['user_id'] !== (int) session('user_id')) {
            return redirect()->to(site_url('user/komplain'))->with('error', 'Tiket komplain tidak ditemukan.');
        }

        return view('shared/complaint_detail', array_merge($data, [
            'title'     => 'Tiket ' . $data['ticket']['ticket_code'] . ' - Seblak Nyemil Nyempil',
            'pageTitle' => 'Detail Tiket Komplain ' . $data['ticket']['ticket_code'],
            'baseRoute' => 'user',
        ]));
    }

    public function replyComplaint(int $id)
    {
        $ticket = (new ComplaintModel())->find($id);
        if (! $ticket || (int) $ticket['user_id'] !== (int) session('user_id')) {
            return redirect()->to(site_url('user/komplain'))->with('error', 'Tiket komplain tidak ditemukan.');
        }

        $res = (new ComplaintService())->addReply(
            $id,
            (int) session('user_id'),
            'customer',
            (string) $this->request->getPost('message'),
            'web',
            null
        );

        return redirect()->to(site_url('user/komplain/' . $id))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
