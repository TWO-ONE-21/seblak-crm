<?php

namespace App\Controllers;

use App\Libraries\AccountService;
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
        $category = (string) ($this->request->getGet('kategori') ?? 'all');
        $keyword  = (string) ($this->request->getGet('q') ?? '');
        $rfm      = (new RfmAnalyticsModel())->getCustomerRfmByUserId((int) session('user_id'));

        return view('user/catalog', [
            'title'      => 'Katalog Menu - Seblak Nyemil Nyempil',
            'pageTitle'  => 'Katalog Menu & Pemesanan Daring',
            'products'   => (new ProductModel())->getCatalog($category, $keyword, true),
            'categories' => ProductModel::CATEGORY_LABELS,
            'category'   => $category,
            'keyword'    => $keyword,
            'rfm'        => $rfm,
            'promos'     => (new PromotionModel())->getEligiblePromosForSegment($rfm['segment_key']),
            'cart'       => session()->get('cart') ?? [],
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
        if (! $product || (int) $product['is_available'] !== 1 || (int) $product['stock'] < $qty) {
            return redirect()->back()->with('error', 'Produk tidak tersedia atau stok tidak mencukupi.');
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

        $cart = session()->get('cart') ?? [];
        $key  = md5($productId . '|' . $finalNote);

        if (isset($cart[$key])) {
            $newQty = $cart[$key]['qty'] + $qty;
            if ($newQty > (int) $product['stock']) {
                return redirect()->back()->with('error', 'Jumlah di keranjang melebihi stok tersedia.');
            }
            $cart[$key]['qty'] = $newQty;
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
        return redirect()->back()->with('success', $product['name'] . ' ditambahkan ke keranjang.');
    }

    public function updateCart()
    {
        $key  = (string) $this->request->getPost('key');
        $qty  = (int) $this->request->getPost('qty');
        $cart = session()->get('cart') ?? [];

        if (! isset($cart[$key])) {
            return redirect()->back();
        }

        if ($qty <= 0) {
            unset($cart[$key]);
        } else {
            $product = (new ProductModel())->find($cart[$key]['product_id']);
            if ($product && $qty <= (int) $product['stock']) {
                $cart[$key]['qty'] = $qty;
            }
        }

        session()->set('cart', $cart);
        return redirect()->back()->with('success', 'Keranjang diperbarui.');
    }

    public function removeCart()
    {
        $key  = (string) $this->request->getPost('key');
        $cart = session()->get('cart') ?? [];
        unset($cart[$key]);
        session()->set('cart', $cart);

        return redirect()->back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function clearCart()
    {
        session()->remove('cart');
        return redirect()->to(site_url('user/katalog'))->with('success', 'Keranjang dikosongkan.');
    }

    public function checkout()
    {
        $cart     = session()->get('cart') ?? [];
        $userId   = (int) session('user_id');
        $rfm      = (new RfmAnalyticsModel())->getCustomerRfmByUserId($userId);
        $subtotal = 0;

        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }

        return view('user/checkout', [
            'title'          => 'Keranjang & Checkout - Seblak Nyemil Nyempil',
            'pageTitle'      => 'Keranjang Belanja & Checkout',
            'cart'           => $cart,
            'subtotal'       => $subtotal,
            'user'           => (new UserModel())->find($userId),
            'rfm'            => $rfm,
            'promos'         => (new PromotionModel())->getEligiblePromosForSegment($rfm['segment_key']),
            'store'          => (new StoreProfileModel())->getProfile(),
            'courierOptions' => self::COURIER_OPTIONS,
        ]);
    }

    public function checkPromo()
    {
        $code     = (string) $this->request->getPost('promo_code');
        $subtotal = (int) $this->request->getPost('subtotal');
        $rfm      = (new RfmAnalyticsModel())->getCustomerRfmByUserId((int) session('user_id'));
        $res      = (new PromotionModel())->validatePromoForCustomer($code, $subtotal, $rfm['segment_key']);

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
            $check = (new PromotionModel())->validatePromoForCustomer($promoCode, $subtotal, $rfm['segment_key']);
            if (! $check['valid']) {
                return redirect()->back()->withInput()->with('error', $check['message']);
            }
            $promotionId = (int) $check['promotion']['id'];
            $discount    = (int) $check['discount'];
        }

        $paymentProof = null;
        if ($paymentMethod === 'transfer') {
            $file = $this->request->getFile('payment_proof');
            if ($file && $file->isValid() && ! $file->hasMoved()) {
                $ext = strtolower($file->getExtension());
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
                    return redirect()->back()->withInput()->with('error', 'Bukti transfer harus berupa gambar JPG/PNG/WEBP atau PDF.');
                }
                $newName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/payments', $newName);
                $paymentProof = 'uploads/payments/' . $newName;
            }
        }

        $orderModel = new OrderModel();
        $itemModel  = new OrderItemModel();

        $orderId = $orderModel->insert([
            'invoice_code'     => $orderModel->generateInvoiceCode(),
            'user_id'          => $userId,
            'customer_name'    => $user['name'] ?? session('user_name'),
            'promotion_id'     => $promotionId,
            'order_channel'    => 'online',
            'fulfillment_type' => $fulfillmentType,
            'courier_service'  => $courierService,
            'shipping_cost'    => $shippingCost,
            'shipping_address' => $fulfillmentType === 'pickup' ? 'Ambil langsung di outlet Hessa Air Genting' : $shippingAddress,
            'tracking_note'    => $paymentMethod === 'qris' ? 'Menunggu pembayaran QRIS oleh pelanggan.' : 'Pesanan daring baru masuk, menunggu konfirmasi admin.',
            'payment_method'   => $paymentMethod,
            'payment_status'   => 'unpaid',
            'payment_token'    => $paymentMethod === 'qris' ? $orderModel->generatePaymentToken() : null,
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

        return redirect()->to(site_url('user/pesanan/' . $orderId))
            ->with('success', $paymentMethod === 'qris'
                ? 'Pesanan berhasil dibuat! Silakan pindai kode QRIS di bawah dan tekan tombol Bayar.'
                : 'Pesanan berhasil dibuat! Silakan pantau status pesanan Anda.');
    }

    public function orders()
    {
        return view('user/orders', [
            'title'     => 'Pesanan Saya - Seblak Nyemil Nyempil',
            'pageTitle' => 'Pesanan Saya & Pelacakan Status',
            'orders'    => (new OrderModel())->getCustomerOrders((int) session('user_id')),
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
        ]);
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
            'eligiblePromos' => $promoModel->getEligiblePromosForSegment($rfm['segment_key']),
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
}
