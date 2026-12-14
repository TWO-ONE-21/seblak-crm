<?php

use App\Models\OrderModel;
use App\Models\StoreProfileModel;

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
            'cs'    => site_url('cs/dashboard'),
            default => site_url('user/katalog'),
        };
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'owner'    => 'OWNER',
            'admin'    => 'ADMIN',
            'cs'       => 'CS / SALES',
            'customer' => 'MEMBER',
            default    => 'TAMU',
        };
    }
}

if (! function_exists('customer_category_badge')) {
    function customer_category_badge(?string $category): array
    {
        return match ($category) {
            'VIP'   => ['label' => 'VIP', 'badge' => 'warning'],
            'Loyal' => ['label' => 'Loyal', 'badge' => 'primary'],
            default => ['label' => 'Baru', 'badge' => 'info'],
        };
    }
}

if (! function_exists('pipeline_stage_meta')) {
    function pipeline_stage_meta(?string $stage): array
    {
        return match ($stage) {
            'negosiasi' => ['key' => 'negosiasi', 'label' => 'Negosiasi', 'badge' => 'warning', 'desc' => 'Sudah tanya menu / minta penawaran'],
            'deal'      => ['key' => 'deal', 'label' => 'Deal', 'badge' => 'info', 'desc' => 'Sudah menyetujui & melakukan order'],
            'loyal'     => ['key' => 'loyal', 'label' => 'Loyal', 'badge' => 'success', 'desc' => 'Repeat order aktif / member tetap'],
            default     => ['key' => 'prospek', 'label' => 'Prospek', 'badge' => 'secondary', 'desc' => 'Lead / member baru terdaftar'],
        };
    }
}

if (! function_exists('store_profile_cached')) {
    function store_profile_cached(): array
    {
        static $cached = null;
        if ($cached === null) {
            $cached = (new StoreProfileModel())->getProfile();
        }
        return $cached;
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $phone, string $message = ''): string
    {
        $digits = preg_replace('/\D+/', '', (string) ($phone ?? ''));
        if ($digits === '') {
            return '#';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }
        $url = 'https://wa.me/' . $digits;
        if ($message !== '') {
            $url .= '?text=' . rawurlencode($message);
        }
        return $url;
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

if (! function_exists('transfer_bank_info')) {
    function transfer_bank_info(?string $bankKey): ?array
    {
        if (! $bankKey) {
            return null;
        }
        return OrderModel::BANK_OPTIONS[$bankKey] ?? null;
    }
}

if (! function_exists('order_payment_badge')) {
    /**
     * Kembalikan status badge pembayaran terpadu untuk QRIS dan Transfer Bank.
     *
     * @return array{label: string, badge: string}
     */
    function order_payment_badge(array $order): array
    {
        $method = (string) ($order['payment_method'] ?? 'cod');
        $status = (string) ($order['payment_status'] ?? 'unpaid');
        $hasProof = ! empty($order['payment_proof']);

        if ($status === 'paid') {
            return ['label' => $method === 'qris' ? 'QRIS Lunas' : 'Lunas', 'badge' => 'success'];
        }
        if ($method === 'transfer') {
            return $hasProof
                ? ['label' => 'Sudah Transfer (Cek Bukti)', 'badge' => 'info']
                : ['label' => 'Belum Transfer', 'badge' => 'warning'];
        }
        return payment_status_badge($status);
    }
}

if (! function_exists('cart_summary')) {
    /**
     * Ringkas isi keranjang session menjadi item terformat, total qty, dan subtotal.
     *
     * @return array{items: list<array<string, mixed>>, count: int, subtotal: int}
     */
    function cart_summary(?array $cart = null): array
    {
        $cart ??= (session('cart') ?? []);
        $items    = [];
        $count    = 0;
        $subtotal = 0;

        foreach ($cart as $key => $item) {
            $qty   = max(0, (int) ($item['qty'] ?? 0));
            $price = max(0, (int) ($item['price'] ?? 0));
            if ($qty <= 0) {
                continue;
            }
            $lineSubtotal = $price * $qty;
            $count       += $qty;
            $subtotal    += $lineSubtotal;
            $items[]      = [
                'key'           => (string) ($item['key'] ?? $key),
                'product_id'    => (int) ($item['product_id'] ?? 0),
                'name'          => (string) ($item['name'] ?? ''),
                'price'         => $price,
                'image_path'    => (string) ($item['image_path'] ?? ''),
                'image_url'     => base_url(($item['image_path'] ?? '') ?: 'assets/images/docs/outlet-spanduk.jpg'),
                'qty'           => $qty,
                'notes'         => (string) ($item['notes'] ?? ''),
                'line_subtotal' => $lineSubtotal,
            ];
        }

        return [
            'items'    => $items,
            'count'    => $count,
            'subtotal' => $subtotal,
        ];
    }
}

if (! function_exists('asset_url')) {
    /**
     * Kembalikan base_url aset publik beserta query versi filemtime agar browser selalu memuat revisi terbaru.
     */
    function asset_url(string $relativePath): string
    {
        $clean   = ltrim($relativePath, '/');
        $full    = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $clean;
        $version = is_file($full) ? (string) filemtime($full) : '1';
        return base_url($clean . '?v=' . $version);
    }
}
