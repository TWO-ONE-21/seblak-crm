<?php

namespace App\Controllers;

use App\Models\NotificationModel;
use App\Models\OrderModel;
use App\Models\StoreProfileModel;

class PaymentController extends BaseController
{
    public function show(string $token)
    {
        $orderModel = new OrderModel();
        $row        = $orderModel->where('payment_token', $token)->first();
        $order      = $row ? $orderModel->getOrderDetail((int) $row['id']) : null;

        return view('payment/qris', [
            'title' => $order ? 'Pembayaran QRIS ' . $order['invoice_code'] : 'Tagihan Tidak Ditemukan',
            'order' => $order,
            'store' => (new StoreProfileModel())->getProfile(),
            'token' => $token,
        ]);
    }

    public function confirm(string $token)
    {
        $orderModel = new OrderModel();
        $order      = $orderModel->where('payment_token', $token)->first();

        if (! $order) {
            return redirect()->to(site_url('bayar/' . $token))
                ->with('error', 'Tagihan QRIS tidak ditemukan atau tautan tidak valid.');
        }

        if ($order['status'] === 'cancelled') {
            return redirect()->to(site_url('bayar/' . $token))
                ->with('error', 'Pesanan ini telah dibatalkan sehingga tidak dapat dibayar.');
        }

        if ($order['payment_status'] === 'paid') {
            return redirect()->to(site_url('bayar/' . $token))
                ->with('success', 'Pembayaran untuk faktur ' . $order['invoice_code'] . ' sudah lunas.');
        }

        $updateData = [
            'payment_status' => 'paid',
            'paid_at'        => date('Y-m-d H:i:s'),
        ];

        if ($order['status'] === 'pending') {
            $updateData['status']        = 'processing';
            $updateData['tracking_note'] = 'Pembayaran QRIS berhasil diterima, pesanan sedang diproses di dapur.';
        }

        $orderModel->update((int) $order['id'], $updateData);
        if (! empty($order['user_id'])) {
            (new \App\Libraries\CustomerCrmService())->syncAfterOrderEvent((int) $order['user_id'], false);
        }

        $notif = new NotificationModel();
        $notif->pushForRole('admin', 'Pembayaran QRIS Lunas', 'Faktur ' . $order['invoice_code'] . ' telah dibayar via QRIS.', 'admin/transaksi/' . $order['id'], 'success');
        $notif->pushForRole('owner', 'Pembayaran QRIS Lunas', 'Faktur ' . $order['invoice_code'] . ' telah dibayar via QRIS.', 'owner/transaksi/' . $order['id'], 'success');
        if (! empty($order['user_id'])) {
            $notif->pushForUser((int) $order['user_id'], 'Pembayaran QRIS Berhasil', 'Pembayaran untuk pesanan ' . $order['invoice_code'] . ' lunas dan sedang diproses.', 'user/pesanan/' . $order['id'], 'success');
        }

        return redirect()->to(site_url('bayar/' . $token))
            ->with('success', 'Pembayaran QRIS berhasil! Pesanan ' . $order['invoice_code'] . ' langsung diproses.');
    }

    public function status(string $token)
    {
        $order = (new OrderModel())->where('payment_token', $token)->first();
        if (! $order) {
            return $this->response->setStatusCode(404)->setJSON(['found' => false]);
        }

        return $this->response->setJSON([
            'found'          => true,
            'payment_status' => $order['payment_status'],
            'status'         => $order['status'],
            'paid_at'        => $order['paid_at'],
        ]);
    }
}
