<?= view('shared/promotions_manage', [
    'actionBase'    => 'admin/promo',
    'cardTitle'     => 'Manajemen Voucher & Promo Operasional',
    'cardSubtitle'  => 'Buat dan kelola kode voucher potongan harga termasuk untuk non-member dan pembeli baru',
    'promotions'    => $promotions,
    'segmentLabels' => $segmentLabels,
]) ?>
