<?= view('shared/customer_detail', [
    'baseRoute' => 'owner',
    'customer'  => $customer,
    'rfm'       => $rfm,
    'orders'    => $orders,
]) ?>
