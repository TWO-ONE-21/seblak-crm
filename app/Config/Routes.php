<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::attemptRegister');
$routes->get('logout', 'AuthController::logout');
$routes->get('dokumentasi', 'UserController::documentation', ['filter' => 'auth']);
$routes->get('akun', 'AuthController::account', ['filter' => 'auth']);
$routes->post('akun/simpan', 'AuthController::saveAccount', ['filter' => 'auth']);
$routes->get('bayar/(:segment)', 'PaymentController::show/$1');
$routes->post('bayar/(:segment)/konfirmasi', 'PaymentController::confirm/$1');
$routes->get('bayar/(:segment)/status', 'PaymentController::status/$1');
$routes->get('kontak', 'OmnichannelController::contact');
$routes->post('kontak/kirim', 'OmnichannelController::submitContact');
$routes->get('live-chat/poll', 'OmnichannelController::liveChatPoll');
$routes->post('live-chat/kirim', 'OmnichannelController::liveChatSend');

$routes->group('notif', ['filter' => 'auth'], static function ($routes) {
    $routes->get('poll', 'NotificationController::poll');
    $routes->post('baca/(:num)', 'NotificationController::markRead/$1');
    $routes->post('baca-semua', 'NotificationController::markAllRead');
});

$routes->group('owner', ['filter' => ['auth', 'role:owner']], static function ($routes) {
    $routes->get('dashboard', 'OwnerController::dashboard');
    $routes->get('rfm', 'OwnerController::rfm');
    $routes->get('pelanggan', 'OwnerController::customers');
    $routes->post('pelanggan/tambah', 'OwnerController::addCustomer');
    $routes->post('pelanggan/update/(:num)', 'OwnerController::updateCustomer/$1');
    $routes->post('pelanggan/hapus/(:num)', 'OwnerController::deleteCustomer/$1');
    $routes->get('pelanggan/(:num)', 'OwnerController::customerDetail/$1');
    $routes->get('interaksi', 'OwnerController::interactions');
    $routes->post('interaksi/simpan', 'OwnerController::addInteraction');
    $routes->post('interaksi/status/(:num)', 'OwnerController::updateInteractionStatus/$1');
    $routes->get('pipeline', 'OwnerController::pipeline');
    $routes->post('pipeline/pindah/(:num)', 'OwnerController::movePipeline/$1');
    $routes->get('keranjang', 'OwnerController::carts');
    $routes->get('keranjang/data', 'OwnerController::cartsData');
    $routes->get('transaksi', 'OwnerController::orders');
    $routes->get('transaksi/data', 'OwnerController::ordersData');
    $routes->get('transaksi/(:num)', 'OwnerController::orderDetail/$1');

    $routes->get('produk', 'OwnerController::products');
    $routes->post('produk/simpan', 'OwnerController::saveProduct');
    $routes->post('produk/update/(:num)', 'OwnerController::updateProduct/$1');
    $routes->post('produk/hapus/(:num)', 'OwnerController::deleteProduct/$1');

    $routes->get('promo', 'OwnerController::promotions');
    $routes->post('promo/simpan', 'OwnerController::savePromo');
    $routes->post('promo/update/(:num)', 'OwnerController::updatePromo/$1');
    $routes->post('promo/toggle/(:num)', 'OwnerController::togglePromo/$1');
    $routes->post('promo/hapus/(:num)', 'OwnerController::deletePromo/$1');
    $routes->get('ulasan', 'OwnerController::reviews');
    $routes->post('ulasan/balas/(:num)', 'OwnerController::replyReview/$1');

    $routes->get('profil', 'OwnerController::storeProfile');
    $routes->post('profil/simpan', 'OwnerController::saveStoreProfile');
    $routes->post('target/simpan', 'OwnerController::saveTarget');
    $routes->post('rfm-config/simpan', 'OwnerController::saveRfmConfig');
    $routes->get('backup-db', 'OwnerController::backupDb');

    $routes->get('laporan', 'ReportController::index');
    $routes->get('laporan/cetak', 'ReportController::printSales');

    $routes->get('komplain', 'OwnerController::complaints');
    $routes->post('komplain/tambah', 'OwnerController::addComplaint');
    $routes->get('komplain/(:num)', 'OwnerController::complaintDetail/$1');
    $routes->post('komplain/balas/(:num)', 'OwnerController::replyComplaint/$1');
    $routes->post('komplain/status/(:num)', 'OwnerController::updateComplaintStatus/$1');
    $routes->post('komplain/gabung/(:num)', 'OwnerController::mergeComplaint/$1');
    $routes->get('inbox', 'OwnerController::inbox');
    $routes->post('inbox/simpan', 'OwnerController::inboxSave');
    $routes->post('inbox/tiket/(:num)', 'OwnerController::inboxConvert/$1');
    $routes->get('otomatisasi', 'OwnerController::automation');
    $routes->post('otomatisasi/jalankan', 'OwnerController::runAutomation');
    $routes->post('otomatisasi/konfigurasi', 'OwnerController::saveAutomationConfig');
    $routes->post('otomatisasi/test-email', 'OwnerController::testEmailAutomation');
    $routes->post('otomatisasi/winback/(:num)', 'OwnerController::quickWinBack/$1');

    $routes->get('staff', 'OwnerController::staff');
    $routes->post('staff/simpan', 'OwnerController::saveStaff');
    $routes->post('staff/update/(:num)', 'OwnerController::updateStaff/$1');
    $routes->post('staff/toggle/(:num)', 'OwnerController::toggleStaffStatus/$1');
    $routes->get('log-aktivitas', 'OwnerController::activityLogs');
});

$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function ($routes) {
    $routes->get('dashboard', 'AdminController::dashboard');
    $routes->get('dashboard/data', 'AdminController::dashboardData');
    $routes->get('transaksi', 'AdminController::orders');
    $routes->get('transaksi/data', 'AdminController::ordersData');
    $routes->get('transaksi/(:num)', 'AdminController::orderDetail/$1');
    $routes->post('transaksi/status/(:num)', 'AdminController::updateOrderStatus/$1');
    $routes->get('transaksi/struk/(:num)', 'ReportController::printInvoice/$1');
    $routes->get('kasir', 'AdminController::pos');
    $routes->post('kasir/proses', 'AdminController::processPos');
    $routes->get('laporan/cetak', 'ReportController::printSales');

    $routes->get('produk', 'AdminController::products');
    $routes->post('produk/simpan', 'AdminController::saveProduct');
    $routes->post('produk/update/(:num)', 'AdminController::updateProduct/$1');
    $routes->post('produk/hapus/(:num)', 'AdminController::deleteProduct/$1');

    $routes->get('pelanggan', 'AdminController::customers');
    $routes->get('pelanggan/(:num)', 'AdminController::customerDetail/$1');
    $routes->post('pelanggan/tambah', 'AdminController::addCustomer');
    $routes->post('pelanggan/update/(:num)', 'AdminController::updateCustomer/$1');
    $routes->post('pelanggan/hapus/(:num)', 'AdminController::deleteCustomer/$1');
    $routes->get('interaksi', 'AdminController::interactions');
    $routes->post('interaksi/simpan', 'AdminController::addInteraction');
    $routes->post('interaksi/status/(:num)', 'AdminController::updateInteractionStatus/$1');
    $routes->get('pipeline', 'AdminController::pipeline');
    $routes->post('pipeline/pindah/(:num)', 'AdminController::movePipeline/$1');
    $routes->get('keranjang', 'AdminController::carts');
    $routes->get('keranjang/data', 'AdminController::cartsData');
    $routes->get('promo', 'AdminController::promotions');
    $routes->post('promo/simpan', 'AdminController::savePromo');
    $routes->post('promo/update/(:num)', 'AdminController::updatePromo/$1');
    $routes->post('promo/toggle/(:num)', 'AdminController::togglePromo/$1');
    $routes->post('promo/hapus/(:num)', 'AdminController::deletePromo/$1');
    $routes->get('ulasan', 'AdminController::reviews');
    $routes->post('ulasan/balas/(:num)', 'AdminController::replyReview/$1');
    $routes->get('komplain', 'AdminController::complaints');
    $routes->post('komplain/tambah', 'AdminController::addComplaint');
    $routes->get('komplain/(:num)', 'AdminController::complaintDetail/$1');
    $routes->post('komplain/balas/(:num)', 'AdminController::replyComplaint/$1');
    $routes->post('komplain/status/(:num)', 'AdminController::updateComplaintStatus/$1');
    $routes->post('komplain/gabung/(:num)', 'AdminController::mergeComplaint/$1');
    $routes->get('inbox', 'AdminController::inbox');
    $routes->post('inbox/simpan', 'AdminController::inboxSave');
    $routes->post('inbox/tiket/(:num)', 'AdminController::inboxConvert/$1');
    $routes->get('log-aktivitas', 'AdminController::activityLogs');
});

$routes->group('cs', ['filter' => ['auth', 'role:cs']], static function ($routes) {
    $routes->get('dashboard', 'CsController::dashboard');
    $routes->get('pelanggan', 'CsController::customers');
    $routes->get('pelanggan/(:num)', 'CsController::customerDetail/$1');
    $routes->post('pelanggan/tambah', 'CsController::addCustomer');
    $routes->post('pelanggan/update/(:num)', 'CsController::updateCustomer/$1');
    $routes->post('pelanggan/hapus/(:num)', 'CsController::deleteCustomer/$1');
    $routes->get('interaksi', 'CsController::interactions');
    $routes->post('interaksi/simpan', 'CsController::addInteraction');
    $routes->post('interaksi/status/(:num)', 'CsController::updateInteractionStatus/$1');
    $routes->get('pipeline', 'CsController::pipeline');
    $routes->post('pipeline/pindah/(:num)', 'CsController::movePipeline/$1');
    $routes->get('komplain', 'CsController::complaints');
    $routes->post('komplain/tambah', 'CsController::addComplaint');
    $routes->get('komplain/(:num)', 'CsController::complaintDetail/$1');
    $routes->post('komplain/balas/(:num)', 'CsController::replyComplaint/$1');
    $routes->post('komplain/status/(:num)', 'CsController::updateComplaintStatus/$1');
    $routes->post('komplain/gabung/(:num)', 'CsController::mergeComplaint/$1');
    $routes->get('inbox', 'CsController::inbox');
    $routes->post('inbox/simpan', 'CsController::inboxSave');
    $routes->post('inbox/tiket/(:num)', 'CsController::inboxConvert/$1');
    $routes->get('log-aktivitas', 'CsController::activityLogs');
});

$routes->group('user', ['filter' => 'guest_or_customer'], static function ($routes) {
    $routes->get('katalog', 'UserController::catalog');
    $routes->post('keranjang/tambah', 'UserController::addToCart');
    $routes->post('keranjang/update', 'UserController::updateCart');
    $routes->post('keranjang/hapus', 'UserController::removeCart');
    $routes->post('keranjang/kosongkan', 'UserController::clearCart');
    $routes->get('ulasan', 'UserController::reviews');
    $routes->get('dokumentasi', 'UserController::documentation');
});

$routes->group('user', ['filter' => ['auth', 'role:customer']], static function ($routes) {
    $routes->get('checkout', 'UserController::checkout');
    $routes->post('checkout/cek-promo', 'UserController::checkPromo');
    $routes->post('checkout/proses', 'UserController::processCheckout');

    $routes->get('pesanan', 'UserController::orders');
    $routes->get('pesanan/data', 'UserController::ordersData');
    $routes->get('pesanan/status/(:num)', 'UserController::orderStatusData/$1');
    $routes->get('pesanan/(:num)', 'UserController::orderDetail/$1');
    $routes->post('pesanan/bukti/(:num)', 'UserController::uploadPaymentProof/$1');
    $routes->post('pesanan/terima/(:num)', 'UserController::confirmReceived/$1');
    $routes->post('pesanan/rating/(:num)', 'UserController::submitRating/$1');
    $routes->get('pesanan/struk/(:num)', 'ReportController::printInvoice/$1');

    $routes->get('promo', 'UserController::promos');
    $routes->get('profil', 'UserController::profile');
    $routes->post('profil/simpan', 'UserController::saveProfile');
    $routes->get('komplain', 'UserController::complaints');
    $routes->post('komplain/kirim', 'UserController::createComplaint');
    $routes->get('komplain/(:num)', 'UserController::complaintDetail/$1');
    $routes->post('komplain/balas/(:num)', 'UserController::replyComplaint/$1');
});
