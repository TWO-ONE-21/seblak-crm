<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SeblakCrmSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;
        $db->disableForeignKeyChecks();
        $db->table('order_items')->truncate();
        $db->table('orders')->truncate();
        $db->table('promotions')->truncate();
        $db->table('sales_targets')->truncate();
        $db->table('products')->truncate();
        $db->table('store_profiles')->truncate();
        $db->table('users')->truncate();
        $db->enableForeignKeyChecks();

        $now       = time();
        $todayDate = date('Y-m-d', $now);
        $nowStr    = date('Y-m-d H:i:s', $now);

        $rfmConfig = [
            'recency'   => ['s5' => 7, 's4' => 14, 's3' => 30, 's2' => 60],
            'frequency' => ['s5' => 10, 's4' => 6, 's3' => 3, 's2' => 2],
            'monetary'  => ['s5' => 250000, 's4' => 150000, 's3' => 75000, 's2' => 30000],
        ];

        $db->table('store_profiles')->insert([
            'id'                 => 1,
            'store_name'         => 'Seblak Nyemil Nyempil',
            'owner_name'         => 'Novia Ariyandini',
            'address'            => 'Jalan Hessa Air Genting, Kebun Kelapa Dusun IV, Kab. Asahan, Sumatera Utara',
            'maps_url'           => 'https://maps.app.goo.gl/ZfvpycjW3b6kH9Tf8',
            'operating_hours'    => 'Setiap Hari, 11.00 - 21.00 WIB',
            'contact_whatsapp'   => '0896-7785-9011',
            'contact_whatsapp_2' => '0895-2143-8944',
            'bank_account_info'  => 'SeaBank 9012-3456-7890 / BRI 1234-01-005678-53-1 a.n. Novia Ariyandini',
            'rfm_config_json'    => json_encode($rfmConfig, JSON_UNESCAPED_SLASHES),
            'updated_at'         => $nowStr,
        ]);

        $ownerPass = password_hash('owner123', PASSWORD_DEFAULT);
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $userPass  = password_hash('user123', PASSWORD_DEFAULT);

        $users = [
            [
                'id'            => 1,
                'username'      => 'owner',
                'name'          => 'Novia Ariyandini',
                'email'         => 'owner@seblaknyemil.com',
                'phone'         => '089677859011',
                'address'       => 'Jalan Hessa Air Genting, Kebun Kelapa Dusun IV',
                'password_hash' => $ownerPass,
                'role'          => 'owner',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-180 days', $now)),
                'updated_at'    => $nowStr,
            ],
            [
                'id'            => 2,
                'username'      => 'admin',
                'name'          => 'Admin Kasir Seblak',
                'email'         => 'admin@seblaknyemil.com',
                'phone'         => '089521438944',
                'address'       => 'Jalan Hessa Air Genting, Kebun Kelapa Dusun IV',
                'password_hash' => $adminPass,
                'role'          => 'admin',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-180 days', $now)),
                'updated_at'    => $nowStr,
            ],
        ];

        $customersMeta = [
            ['id' => 3,  'username' => 'gitsa',  'name' => 'Gitsa Laras Tika',   'phone' => '081367910254', 'address' => 'Kisaran Timur, Asahan'],
            ['id' => 4,  'username' => 'rina',   'name' => 'Rina Amelia',        'phone' => '081264001122', 'address' => 'Hessa Air Genting Dusun II'],
            ['id' => 5,  'username' => 'dinda',  'name' => 'Dinda Pratiwi',      'phone' => '085277889900', 'address' => 'Kebun Kelapa Dusun IV'],
            ['id' => 6,  'username' => 'rafi',   'name' => 'Rafi Hidayat',       'phone' => '082166778899', 'address' => 'Air Batu, Asahan'],
            ['id' => 7,  'username' => 'putri',  'name' => 'Putri Ayu Lestari',  'phone' => '081377881122', 'address' => 'Hessa Perlompongan'],
            ['id' => 8,  'username' => 'budi',   'name' => 'Budi Santoso',       'phone' => '085360112233', 'address' => 'Simpang Empat, Asahan'],
            ['id' => 9,  'username' => 'sari',   'name' => 'Sari Dewi',          'phone' => '082277445566', 'address' => 'Sei Dadap, Asahan'],
            ['id' => 10, 'username' => 'fajar',  'name' => 'Fajar Pratama',      'phone' => '081275889911', 'address' => 'Kisaran Barat, Asahan'],
            ['id' => 11, 'username' => 'nadia',  'name' => 'Nadia Khairani',     'phone' => '085261223344', 'address' => 'Pulau Rakyat, Asahan'],
            ['id' => 12, 'username' => 'dimas',  'name' => 'Dimas Saputra',      'phone' => '081396554433', 'address' => 'Tanjung Balai Selatan'],
            ['id' => 13, 'username' => 'wulan',  'name' => 'Wulan Safitri',      'phone' => '082163445511', 'address' => 'Meranti, Asahan'],
            ['id' => 14, 'username' => 'hendri', 'name' => 'Hendri Gunawan',     'phone' => '085270998877', 'address' => 'Rawang Panca Arga'],
        ];

        foreach ($customersMeta as $c) {
            $users[] = [
                'id'            => $c['id'],
                'username'      => $c['username'],
                'name'          => $c['name'],
                'email'         => $c['username'] . '@gmail.com',
                'phone'         => $c['phone'],
                'address'       => $c['address'],
                'password_hash' => $userPass,
                'role'          => 'customer',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-165 days', $now)),
                'updated_at'    => $nowStr,
            ];
        }
        $db->table('users')->insertBatch($users);

        $products = [
            [
                'id'                  => 1,
                'name'                => 'Seblak Prasmanan Kuah / Nyemek',
                'category'            => 'seblak',
                'description'         => 'Racikan seblak bumbu kencur khas (kerupuk, makaroni, sayur, telur). Pilih level pedas 1-5, kuah/nyemek, lalu tambah topping favoritmu.',
                'price'               => 8000,
                'stock'               => 120,
                'image_path'          => 'assets/images/docs/outlet-spanduk.jpg',
                'allow_custom_seblak' => 1,
                'is_available'        => 1,
            ],
            [
                'id'                  => 2,
                'name'                => 'Seblak Original Komplit',
                'category'            => 'seblak',
                'description'         => 'Porsi komplit siap santap berisi kerupuk seblak, makaroni, bakso, sosis, siomay, dan telur dengan racikan level pedas 1-5.',
                'price'               => 15000,
                'stock'               => 80,
                'image_path'          => 'assets/images/docs/outlet-spanduk.jpg',
                'allow_custom_seblak' => 1,
                'is_available'        => 1,
            ],
            [
                'id'                  => 3,
                'name'                => 'Paket Bundling Seblak + Ceker Mercon',
                'category'            => 'paket',
                'description'         => 'Paket hemat Seblak Original Komplit dipadukan dengan Ceker Mercon daun jeruk yang pedas gurih.',
                'price'               => 22000,
                'stock'               => 50,
                'image_path'          => 'assets/images/products/ceker-mercon.jpg',
                'allow_custom_seblak' => 1,
                'is_available'        => 1,
            ],
            [
                'id'                  => 4,
                'name'                => 'Chicken Roll Crispy',
                'category'            => 'camilan',
                'description'         => 'Camilan chicken roll gurih renyah disajikan hangat dengan cocolan saus sambal pedas manis.',
                'price'               => 12000,
                'stock'               => 60,
                'image_path'          => 'assets/images/products/bakso-mix-mercon.jpg',
                'allow_custom_seblak' => 0,
                'is_available'        => 1,
            ],
            [
                'id'                  => 5,
                'name'                => 'Ceker Mercon',
                'category'            => 'menu_matang',
                'description'         => 'Ceker empuk dimasak sambal mercon daun jeruk yang nendang dan pedas nikmat.',
                'price'               => 10000,
                'stock'               => 45,
                'image_path'          => 'assets/images/products/ceker-mercon.jpg',
                'allow_custom_seblak' => 1,
                'is_available'        => 1,
            ],
            [
                'id'                  => 6,
                'name'                => 'Bakso Mix Mercon',
                'category'            => 'menu_matang',
                'description'         => 'Aneka bakso dan olahan seafood berbalut sambal mercon cabai rawit dan daun jeruk segar.',
                'price'               => 10000,
                'stock'               => 45,
                'image_path'          => 'assets/images/products/bakso-mix-mercon.jpg',
                'allow_custom_seblak' => 1,
                'is_available'        => 1,
            ],
            [
                'id'                  => 7,
                'name'                => 'Mie Hot',
                'category'            => 'menu_matang',
                'description'         => 'Mie pedas gurih dengan taburan ayam suwir, daun bawang, sambal merah, dan pangsit goreng renyah.',
                'price'               => 10000,
                'stock'               => 50,
                'image_path'          => 'assets/images/products/mie-hot.jpg',
                'allow_custom_seblak' => 1,
                'is_available'        => 1,
            ],
            ['id' => 8,  'name' => 'Sosis',              'category' => 'topping', 'description' => 'Topping sosis ayam gurih untuk seblak prasmanan.',                  'price' => 2000, 'stock' => 150, 'image_path' => 'assets/images/products/sosis.jpg',              'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 9,  'name' => 'Dumpling Keju',      'category' => 'topping', 'description' => 'Dumpling isi keju lumer favorit pelanggan seblak.',                'price' => 2500, 'stock' => 140, 'image_path' => 'assets/images/products/dumpling-keju.jpg',      'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 10, 'name' => 'Sosis Besar',        'category' => 'topping', 'description' => 'Sosis ukuran jumbo kenyal dan gurih.',                             'price' => 3000, 'stock' => 100, 'image_path' => 'assets/images/products/sosis-besar.jpg',        'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 11, 'name' => 'Crab Stick',         'category' => 'topping', 'description' => 'Olahan daging kepiting lembut manis gurih.',                       'price' => 2000, 'stock' => 130, 'image_path' => 'assets/images/products/crab-stick.jpg',         'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 12, 'name' => 'Dumpling Ayam',      'category' => 'topping', 'description' => 'Dumpling isi daging ayam cincang berbumbu.',                       'price' => 2500, 'stock' => 140, 'image_path' => 'assets/images/products/dumpling-ayam.jpg',      'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 13, 'name' => 'Baso',               'category' => 'topping', 'description' => 'Bakso sapi dan ikan kenyal cocok untuk kuah pedas.',               'price' => 2000, 'stock' => 160, 'image_path' => 'assets/images/products/baso.jpg',               'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 14, 'name' => 'Otak-otak',          'category' => 'topping', 'description' => 'Otak-otak ikan lembut beraroma daun bawang.',                      'price' => 2500, 'stock' => 120, 'image_path' => 'assets/images/products/otak-otak.jpg',          'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 15, 'name' => 'Baso Udang',         'category' => 'topping', 'description' => 'Bakso olahan udang dan wortel bertekstur kenyal.',                 'price' => 2500, 'stock' => 120, 'image_path' => 'assets/images/products/baso-udang.jpg',         'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 16, 'name' => 'Chikuwa',            'category' => 'topping', 'description' => 'Chikuwa ikan panggang khas Jepang untuk kuah seblak.',             'price' => 1500, 'stock' => 150, 'image_path' => 'assets/images/products/chikuwa.jpg',            'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 17, 'name' => 'Pangsit Isi Ayam',   'category' => 'topping', 'description' => 'Pangsit rebus kulit lembut dengan isian ayam gurih.',              'price' => 1000, 'stock' => 180, 'image_path' => 'assets/images/products/pangsit-ayam.jpg',       'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 18, 'name' => 'Batagor',            'category' => 'topping', 'description' => 'Tahu batagor kering yang meresap kuah bumbu kencur.',              'price' => 1000, 'stock' => 180, 'image_path' => 'assets/images/products/batagor.jpg',            'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 19, 'name' => 'Siomay',             'category' => 'topping', 'description' => 'Siomay kukus lembut pelengkap wajib seblak.',                      'price' => 1000, 'stock' => 180, 'image_path' => 'assets/images/products/siomay.jpg',             'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 20, 'name' => 'Fish Roll Twister',  'category' => 'topping', 'description' => 'Fish roll motif spiral merah putih kenyal dan gurih.',             'price' => 2500, 'stock' => 110, 'image_path' => 'assets/images/products/fish-roll-twister.jpg',  'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 21, 'name' => 'Jamur Enoki',        'category' => 'topping', 'description' => 'Jamur enoki segar renyah menyerap kuah seblak.',                   'price' => 1500, 'stock' => 140, 'image_path' => 'assets/images/products/enoki.jpg',              'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 22, 'name' => 'Mie Tiaw (Kwetiau)', 'category' => 'topping', 'description' => 'Kwetiau kenyal mengenyangkan untuk campuran seblak.',              'price' => 1000, 'stock' => 160, 'image_path' => 'assets/images/products/mie-tiaw.jpg',           'allow_custom_seblak' => 0, 'is_available' => 1],
            ['id' => 23, 'name' => 'Sawi Hijau',         'category' => 'topping', 'description' => 'Sayuran sawi segar penyeimbang rasa pedas gurih.',                  'price' => 1000, 'stock' => 160, 'image_path' => 'assets/images/products/sawi.jpg',               'allow_custom_seblak' => 0, 'is_available' => 1],
        ];

        foreach ($products as &$p) {
            $p['created_at'] = date('Y-m-d H:i:s', strtotime('-150 days', $now));
            $p['updated_at'] = $nowStr;
        }
        unset($p);
        $db->table('products')->insertBatch($products);

        $priceMap = [];
        foreach ($products as $p) {
            $priceMap[$p['id']] = $p['price'];
        }

        $promotions = [
            [
                'id'             => 1,
                'code'           => 'CHAMP20',
                'title'          => 'Diskon Eksklusif Champions 20%',
                'description'    => 'Apresiasi khusus pelanggan segmen Champions yang paling aktif berbelanja.',
                'discount_type'  => 'percent',
                'discount_value' => 20,
                'min_purchase'   => 20000,
                'target_segment' => 'champions',
                'start_date'     => date('Y-m-d', strtotime('-60 days', $now)),
                'end_date'       => date('Y-m-d', strtotime('+60 days', $now)),
                'is_active'      => 1,
                'created_at'     => $nowStr,
                'updated_at'     => $nowStr,
            ],
            [
                'id'             => 2,
                'code'           => 'LOYAL10',
                'title'          => 'Voucher Pelanggan Setia 10%',
                'description'    => 'Potongan 10% untuk segmen Loyal Customers setiap pemesanan bundling & seblak.',
                'discount_type'  => 'percent',
                'discount_value' => 10,
                'min_purchase'   => 15000,
                'target_segment' => 'loyal',
                'start_date'     => date('Y-m-d', strtotime('-60 days', $now)),
                'end_date'       => date('Y-m-d', strtotime('+60 days', $now)),
                'is_active'      => 1,
                'created_at'     => $nowStr,
                'updated_at'     => $nowStr,
            ],
            [
                'id'             => 3,
                'code'           => 'POTEN5K',
                'title'          => 'Hemat Rp 5.000 Pesan Ulang',
                'description'    => 'Voucher dorongan repeat order khusus pelanggan segmen Potential Loyalist.',
                'discount_type'  => 'fixed',
                'discount_value' => 5000,
                'min_purchase'   => 20000,
                'target_segment' => 'potential',
                'start_date'     => date('Y-m-d', strtotime('-60 days', $now)),
                'end_date'       => date('Y-m-d', strtotime('+60 days', $now)),
                'is_active'      => 1,
                'created_at'     => $nowStr,
                'updated_at'     => $nowStr,
            ],
            [
                'id'             => 4,
                'code'           => 'WINBACK15',
                'title'          => 'Promo Kangen Win-Back 15%',
                'description'    => 'Diskon spesial penarikan kembali untuk pelanggan segmen At Risk.',
                'discount_type'  => 'percent',
                'discount_value' => 15,
                'min_purchase'   => 15000,
                'target_segment' => 'at_risk',
                'start_date'     => date('Y-m-d', strtotime('-30 days', $now)),
                'end_date'       => date('Y-m-d', strtotime('+45 days', $now)),
                'is_active'      => 1,
                'created_at'     => $nowStr,
                'updated_at'     => $nowStr,
            ],
            [
                'id'             => 5,
                'code'           => 'HEMATUMUM',
                'title'          => 'Potongan Rp 3.000 Semua Member',
                'description'    => 'Promo umum untuk seluruh pelanggan terdaftar Seblak Nyemil Nyempil.',
                'discount_type'  => 'fixed',
                'discount_value' => 3000,
                'min_purchase'   => 15000,
                'target_segment' => 'all',
                'start_date'     => date('Y-m-d', strtotime('-60 days', $now)),
                'end_date'       => date('Y-m-d', strtotime('+60 days', $now)),
                'is_active'      => 1,
                'created_at'     => $nowStr,
                'updated_at'     => $nowStr,
            ],
        ];
        $db->table('promotions')->insertBatch($promotions);

        $plans = [
            ['user_id' => 3,  'days' => [145, 130, 112, 95, 78, 60, 44, 28, 16, 8, 2],  'combo' => 'champ'],
            ['user_id' => 4,  'days' => [140, 122, 104, 88, 70, 52, 36, 21, 11, 4],     'combo' => 'champ'],
            ['user_id' => 5,  'days' => [138, 119, 98, 82, 65, 49, 32, 19, 9, 5],       'combo' => 'champ'],
            ['user_id' => 6,  'days' => [132, 105, 80, 55, 30, 10],                     'combo' => 'loyal'],
            ['user_id' => 7,  'days' => [142, 118, 92, 68, 42, 22, 9],                  'combo' => 'loyal'],
            ['user_id' => 8,  'days' => [128, 99, 74, 48, 26, 12],                      'combo' => 'loyal'],
            ['user_id' => 9,  'days' => [85, 45, 18],                                   'combo' => 'poten'],
            ['user_id' => 10, 'days' => [102, 68, 39, 20],                              'combo' => 'poten'],
            ['user_id' => 11, 'days' => [96, 42],                                       'combo' => 'risk'],
            ['user_id' => 12, 'days' => [108, 48],                                      'combo' => 'risk'],
            ['user_id' => 13, 'days' => [75],                                           'combo' => 'lost'],
            ['user_id' => 14, 'days' => [88],                                           'combo' => 'lost'],
        ];

        $comboItems = [
            'champ' => [
                [3, 1, 'Level 4 | Berkuah'],
                [9, 2, 'Tambahan topping'],
                [10, 1, 'Tambahan topping'],
                [16, 2, 'Tambahan topping'],
            ],
            'loyal' => [
                [2, 1, 'Level 3 | Nyemek'],
                [5, 1, 'Level 3 | Pedas sedang'],
                [12, 2, 'Tambahan topping'],
            ],
            'poten' => [
                [2, 1, 'Level 2 | Berkuah'],
                [4, 1, 'Saus sambal'],
                [18, 2, 'Tambahan topping'],
            ],
            'risk' => [
                [2, 1, 'Level 3 | Berkuah'],
                [9, 2, 'Tambahan topping'],
                [20, 1, 'Tambahan topping'],
            ],
            'lost' => [
                [1, 1, 'Level 2 | Nyemek'],
                [8, 2, 'Tambahan topping'],
                [19, 2, 'Tambahan topping'],
                [21, 2, 'Tambahan topping'],
            ],
        ];

        $ordersData     = [];
        $orderItemsData = [];
        $orderId        = 1;
        $monthlyActuals = [];

        foreach ($plans as $plan) {
            $userRow = null;
            foreach ($users as $u) {
                if ($u['id'] === $plan['user_id']) {
                    $userRow = $u;
                    break;
                }
            }

            foreach ($plan['days'] as $idx => $daysAgo) {
                $dt      = strtotime("-{$daysAgo} days", $now);
                $created = date('Y-m-d', $dt) . ' ' . sprintf('%02d:%02d:00', 12 + ($orderId % 8), ($orderId * 7) % 60);
                $invDate = date('Ymd', $dt);

                $isWalkIn = ($orderId % 5 === 0);
                $channel  = $isWalkIn ? 'walk_in' : 'online';
                $fulfill  = $isWalkIn ? 'pickup' : (($orderId % 3 === 0) ? 'pickup' : 'delivery');
                $shipCost = ($fulfill === 'delivery') ? 5000 : 0;
                $courier  = ($fulfill === 'delivery') ? 'Kurir Hemat Hessa' : null;
                $pay      = ($orderId % 2 === 0) ? 'cod' : 'transfer';

                $items    = $comboItems[$plan['combo']];
                $subtotal = 0;
                foreach ($items as [$prodId, $qty, $note]) {
                    $unitPrice = $priceMap[$prodId];
                    $itemSub   = $unitPrice * $qty;
                    $subtotal += $itemSub;
                    $orderItemsData[] = [
                        'order_id'      => $orderId,
                        'product_id'    => $prodId,
                        'quantity'      => $qty,
                        'unit_price'    => $unitPrice,
                        'item_subtotal' => $itemSub,
                        'notes'         => $note,
                    ];
                }

                $promoId  = null;
                $discount = 0;
                if ($plan['combo'] === 'champ' && $idx >= 7) {
                    $promoId  = 1;
                    $discount = (int) round($subtotal * 0.20);
                } elseif ($plan['combo'] === 'loyal' && $idx >= 4) {
                    $promoId  = 2;
                    $discount = (int) round($subtotal * 0.10);
                } elseif ($idx === 1 && $subtotal >= 15000) {
                    $promoId  = 5;
                    $discount = 3000;
                }

                $totalAmount = max(0, $subtotal - $discount) + $shipCost;
                $ymKey       = date('Y-m', $dt);
                $monthlyActuals[$ymKey] = ($monthlyActuals[$ymKey] ?? 0) + $totalAmount;

                $ordersData[] = [
                    'id'               => $orderId,
                    'invoice_code'     => sprintf('INV-%s-%04d', $invDate, $orderId),
                    'user_id'          => $plan['user_id'],
                    'customer_name'    => $userRow['name'],
                    'promotion_id'     => $promoId,
                    'order_channel'    => $channel,
                    'fulfillment_type' => $fulfill,
                    'courier_service'  => $courier,
                    'shipping_cost'    => $shipCost,
                    'shipping_address' => $userRow['address'],
                    'tracking_note'    => ($fulfill === 'delivery') ? 'Diterima oleh pelanggan (Driver Andi)' : 'Diambil langsung di outlet',
                    'payment_method'   => $pay,
                    'payment_status'   => 'paid',
                    'payment_token'    => null,
                    'payment_proof'    => null,
                    'subtotal'         => $subtotal,
                    'discount_amount'  => $discount,
                    'total_amount'     => $totalAmount,
                    'status'           => 'completed',
                    'paid_at'          => $created,
                    'received_at'      => date('Y-m-d H:i:s', strtotime('+45 minutes', strtotime($created))),
                    'created_at'       => $created,
                    'updated_at'       => $created,
                ];
                $orderId++;
            }
        }

        $walkInDays = [150, 125, 100, 75, 58, 40, 24, 14, 4, 4, 3, 3, 2, 2, 1, 1, 1, 0, 0];
        foreach ($walkInDays as $i => $dAgo) {
            $dt       = strtotime("-{$dAgo} days", $now);
            $created  = date('Y-m-d', $dt) . ' ' . sprintf('%02d:15:00', 14 + ($i % 5));
            $invDate  = date('Ymd', $dt);
            $subtotal = $priceMap[3] + $priceMap[7];
            $ymKey    = date('Y-m', $dt);
            $monthlyActuals[$ymKey] = ($monthlyActuals[$ymKey] ?? 0) + $subtotal;

            $ordersData[] = [
                'id'               => $orderId,
                'invoice_code'     => sprintf('INV-%s-%04d', $invDate, $orderId),
                'user_id'          => null,
                'customer_name'    => 'Pembeli Langsung #' . ($i + 1),
                'promotion_id'     => null,
                'order_channel'    => 'walk_in',
                'fulfillment_type' => 'pickup',
                'courier_service'  => null,
                'shipping_cost'    => 0,
                'shipping_address' => 'Outlet Hessa Air Genting',
                'tracking_note'    => 'Transaksi kasir langsung',
                'payment_method'   => 'cod',
                'payment_status'   => 'paid',
                'payment_token'    => null,
                'payment_proof'    => null,
                'subtotal'         => $subtotal,
                'discount_amount'  => 0,
                'total_amount'     => $subtotal,
                'status'           => 'completed',
                'paid_at'          => $created,
                'received_at'      => $created,
                'created_at'       => $created,
                'updated_at'       => $created,
            ];
            $orderItemsData[] = [
                'order_id'      => $orderId,
                'product_id'    => 3,
                'quantity'      => 1,
                'unit_price'    => $priceMap[3],
                'item_subtotal' => $priceMap[3],
                'notes'         => 'Level 3 | Berkuah',
            ];
            $orderItemsData[] = [
                'order_id'      => $orderId,
                'product_id'    => 7,
                'quantity'      => 1,
                'unit_price'    => $priceMap[7],
                'item_subtotal' => $priceMap[7],
                'notes'         => 'Level 4 | Pedas mantap',
            ];
            $orderId++;
        }

        $activeSpecs = [
            ['user_id' => 3, 'name' => 'Gitsa Laras Tika',  'addr' => 'Kisaran Timur, Asahan',     'status' => 'delivering',       'fulfill' => 'delivery', 'courier' => 'Kurir Lokal Express', 'ship' => 8000, 'note' => 'Driver Bang Riko sedang menuju alamat tujuan'],
            ['user_id' => 4, 'name' => 'Rina Amelia',       'addr' => 'Hessa Air Genting Dusun II', 'status' => 'ready_for_pickup', 'fulfill' => 'pickup',   'courier' => null,                  'ship' => 0,    'note' => 'Pesanan matang dan siap diambil di outlet'],
            ['user_id' => 6, 'name' => 'Rafi Hidayat',      'addr' => 'Air Batu, Asahan',          'status' => 'processing',       'fulfill' => 'delivery', 'courier' => 'Kurir Hemat Hessa',   'ship' => 5000, 'note' => 'Sedang dimasak di dapur'],
            ['user_id' => 9, 'name' => 'Sari Dewi',         'addr' => 'Sei Dadap, Asahan',         'status' => 'pending',          'fulfill' => 'delivery', 'courier' => 'Kurir Hemat Hessa',   'ship' => 5000, 'note' => 'Menunggu verifikasi admin'],
        ];

        foreach ($activeSpecs as $idx => $act) {
            $sub = $priceMap[2] + ($priceMap[9] * 2);
            $ordersData[] = [
                'id'               => $orderId,
                'invoice_code'     => sprintf('INV-%s-%04d', date('Ymd', $now), $orderId),
                'user_id'          => $act['user_id'],
                'customer_name'    => $act['name'],
                'promotion_id'     => null,
                'order_channel'    => 'online',
                'fulfillment_type' => $act['fulfill'],
                'courier_service'  => $act['courier'],
                'shipping_cost'    => $act['ship'],
                'shipping_address' => $act['addr'],
                'tracking_note'    => $act['note'],
                'payment_method'   => 'cod',
                'payment_status'   => 'unpaid',
                'payment_token'    => null,
                'payment_proof'    => null,
                'subtotal'         => $sub,
                'discount_amount'  => 0,
                'total_amount'     => $sub + $act['ship'],
                'status'           => $act['status'],
                'paid_at'          => null,
                'received_at'      => null,
                'created_at'       => date('Y-m-d H:i:s', strtotime('-' . (3 - $idx) . ' hours', $now)),
                'updated_at'       => $nowStr,
            ];
            $orderItemsData[] = [
                'order_id'      => $orderId,
                'product_id'    => 2,
                'quantity'      => 1,
                'unit_price'    => $priceMap[2],
                'item_subtotal' => $priceMap[2],
                'notes'         => 'Level 4 | Nyemek',
            ];
            $orderItemsData[] = [
                'order_id'      => $orderId,
                'product_id'    => 9,
                'quantity'      => 2,
                'unit_price'    => $priceMap[9],
                'item_subtotal' => $priceMap[9] * 2,
                'notes'         => 'Topping tambahan',
            ];
            $orderId++;
        }

        $db->table('orders')->insertBatch($ordersData);
        $db->table('order_items')->insertBatch($orderItemsData);

        $targets = [];
        for ($m = 5; $m >= 0; $m--) {
            $ts     = strtotime(date('Y-m-01', $now) . " -{$m} months");
            $year   = (int) date('Y', $ts);
            $month  = (int) date('n', $ts);
            $ym     = date('Y-m', $ts);
            $actual = $monthlyActuals[$ym] ?? 0;
            $baseTarget = 220000 + ((5 - $m) * 45000);
            $targetAmt  = max($baseTarget, (int) (round($actual * 0.92 / 10000) * 10000));
            $targets[] = [
                'period_year'   => $year,
                'period_month'  => $month,
                'target_amount' => $targetAmt,
                'updated_by'    => 1,
                'updated_at'    => $nowStr,
            ];
        }
        $db->table('sales_targets')->insertBatch($targets);
    }
}
