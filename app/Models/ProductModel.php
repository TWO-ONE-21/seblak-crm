<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'name', 'category', 'description', 'price', 'stock', 'image_path', 'allow_custom_seblak', 'is_available',
    ];

    public const CATEGORY_LABELS = [
        'seblak'      => 'Seblak Spesial',
        'paket'       => 'Paket Bundling',
        'menu_matang' => 'Menu Mercon & Mie',
        'camilan'     => 'Chicken Roll & Camilan',
        'topping'     => 'Topping Prasmanan',
    ];

    public function getCatalog(?string $category = null, ?string $keyword = null, bool $onlyAvailable = true): array
    {
        $builder = $this->builder();
        if ($onlyAvailable) {
            $builder->where('is_available', 1);
        }
        if ($category && $category !== 'all' && isset(self::CATEGORY_LABELS[$category])) {
            $builder->where('category', $category);
        }
        if ($keyword !== null && trim($keyword) !== '') {
            $kw = trim($keyword);
            $builder->groupStart()
                ->like('name', $kw)
                ->orLike('description', $kw)
                ->groupEnd();
        }

        return $builder->orderBy("FIELD(category, 'seblak', 'paket', 'menu_matang', 'camilan', 'topping')", '', false)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function adjustStock(int $productId, int $delta): bool
    {
        $product = $this->find($productId);
        if (! $product) {
            return false;
        }
        $newStock = max(0, (int) $product['stock'] + $delta);
        return (bool) $this->update($productId, ['stock' => $newStock]);
    }
}
