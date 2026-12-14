<?php

namespace App\Models;

use CodeIgniter\Model;

class StoreProfileModel extends Model
{
    protected $table            = 'store_profiles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'store_name', 'owner_name', 'address', 'maps_url', 'operating_hours',
        'contact_whatsapp', 'contact_whatsapp_2', 'contact_email', 'contact_instagram',
        'bank_account_info', 'rfm_config_json', 'automation_config_json', 'updated_at',
    ];

    public static function defaultRfmConfig(): array
    {
        return [
            'recency'   => ['s5' => 7, 's4' => 14, 's3' => 30, 's2' => 60],
            'frequency' => ['s5' => 10, 's4' => 6, 's3' => 3, 's2' => 2],
            'monetary'  => ['s5' => 250000, 's4' => 150000, 's3' => 75000, 's2' => 30000],
        ];
    }

    public static function defaultAutomationConfig(): array
    {
        return [
            'enabled'                => true,
            'birthday_enabled'       => true,
            'winback_enabled'        => true,
            'winback_days'           => 30,
            'payment_reminder_hours' => 24,
            'smtp_enabled'           => false,
            'smtp_host'              => '',
            'smtp_port'              => 587,
            'smtp_crypto'            => 'tls',
            'smtp_user'              => '',
            'smtp_pass'              => '',
            'from_email'             => 'halo@seblaknyempil.id',
            'from_name'              => 'Seblak Nyemil Nyempil',
            'last_daily_run'         => null,
        ];
    }

    public function getProfile(): array
    {
        $row = $this->first();
        if (! $row) {
            return [
                'id'                     => 1,
                'store_name'             => 'Seblak Nyemil Nyempil',
                'owner_name'             => 'Novia Ariyandini',
                'address'                => 'Jalan Hessa Air Genting, Kebun Kelapa Dusun IV, Kab. Asahan, Sumatera Utara',
                'maps_url'               => 'https://maps.app.goo.gl/ZfvpycjW3b6kH9Tf8',
                'operating_hours'        => 'Setiap Hari, 11.00 - 21.00 WIB',
                'contact_whatsapp'       => '0896-7785-9011',
                'contact_whatsapp_2'     => '0895-2143-8944',
                'contact_email'          => 'halo@seblaknyempil.id',
                'contact_instagram'      => '@seblak.nyemilnyempil',
                'bank_account_info'      => 'SeaBank 9012-3456-7890 a.n. Novia Ariyandini',
                'rfm_config_json'        => json_encode(self::defaultRfmConfig()),
                'automation_config_json' => json_encode(self::defaultAutomationConfig()),
            ];
        }

        $row['contact_email']     = $row['contact_email'] ?? 'halo@seblaknyempil.id';
        $row['contact_instagram'] = $row['contact_instagram'] ?? '@seblak.nyemilnyempil';
        return $row;
    }

    public function getAutomationConfig(): array
    {
        $profile = $this->getProfile();
        $decoded = json_decode((string) ($profile['automation_config_json'] ?? ''), true);
        return array_merge(self::defaultAutomationConfig(), is_array($decoded) ? $decoded : []);
    }

    public function getRfmConfig(): array
    {
        $profile = $this->getProfile();
        $decoded = json_decode($profile['rfm_config_json'] ?? '', true);
        if (! is_array($decoded) || empty($decoded['recency']) || empty($decoded['frequency']) || empty($decoded['monetary'])) {
            return self::defaultRfmConfig();
        }
        return $decoded;
    }
}
