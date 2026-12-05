<?php

use App\Models\OrderModel;

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $value): string
    {
        return 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    }
}

if (! function_exists('indo_date')) {
    function indo_date(?string $datetime, bool $withTime = false): string
    {
        if (empty($datetime)) {
            return '-';
        }
        $ts = strtotime($datetime);
        if ($ts === false) {
            return '-';
        }
        $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];
        $date = date('d', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        return $withTime ? $date . ' ' . date('H:i', $ts) : $date;
    }
}

if (! function_exists('role_home_url')) {
    function role_home_url(?string $role): string
    {
        return match ($role) {
            'owner' => site_url('owner/dashboard'),
            'admin' => site_url('admin/dashboard'),
            default => site_url('user/katalog'),
        };
    }
}

if (! function_exists('order_status_badge')) {
    function order_status_badge(string $status): array
    {
        return OrderModel::STATUS_META[$status] ?? ['label' => ucfirst($status), 'badge' => 'secondary'];
    }
}

if (! function_exists('payment_status_badge')) {
    function payment_status_badge(?string $paymentStatus): array
    {
        $key = $paymentStatus ?: 'unpaid';
        return OrderModel::PAYMENT_STATUS_META[$key] ?? ['label' => 'Belum Lunas', 'badge' => 'warning'];
    }
}

if (! function_exists('payment_method_label')) {
    function payment_method_label(?string $method): string
    {
        return match ($method) {
            'qris'     => 'QRIS',
            'transfer' => 'Transfer Bank',
            default    => 'Tunai / COD',
        };
    }
}
