<?= view('shared/customer_detail', [
    'baseRoute' => 'admin',
    'customer'  => $customer,
    'rfm'       => $rfm,
    'orders'    => $orders,
]) ?>
