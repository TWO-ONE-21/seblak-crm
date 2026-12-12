<?= view('shared/promotions_manage', [
    'actionBase'    => 'owner/promo',
    'cardTitle'     => 'Kampanye Promo Tersegmentasi RFM & Non-Member',
    'cardSubtitle'  => 'Evaluasi penggunaan promo dan terbitkan voucher untuk non-member maupun segmen loyalitas',
    'promotions'    => $promotions,
    'segmentLabels' => $segmentLabels,
]) ?>
