<?php

namespace App\Libraries;

use App\Models\ProductModel;
use CodeIgniter\HTTP\IncomingRequest;

class ProductCrudService
{
    public function saveProduct(IncomingRequest $request, ?int $productId = null): array
    {
        $rules = [
            'name'     => 'required|min_length[2]|max_length[150]',
            'category' => 'required|in_list[seblak,paket,menu_matang,camilan,topping]',
            'price'    => 'required|integer|greater_than_equal_to[500]',
            'stock'    => 'required|integer|greater_than_equal_to[0]',
        ];

        $validation = service('validation');
        $validation->setRules($rules);
        if (! $validation->withRequest($request)->run()) {
            return ['ok' => false, 'message' => implode(' ', $validation->getErrors())];
        }

        $model   = new ProductModel();
        $current = $productId ? $model->find($productId) : null;
        if ($productId && ! $current) {
            return ['ok' => false, 'message' => 'Produk tidak ditemukan.'];
        }

        $imagePath = $current['image_path'] ?? 'assets/images/docs/outlet-spanduk.jpg';
        $file      = $request->getFile('image');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $ext = strtolower($file->getExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return ['ok' => false, 'message' => 'Format foto produk harus JPG, PNG, atau WEBP.'];
            }
            $newName = $file->getRandomName();
            $file->move(FCPATH . 'uploads/products', $newName);
            $imagePath = 'uploads/products/' . $newName;
        }

        $payload = [
            'name'                => trim((string) $request->getPost('name')),
            'category'            => (string) $request->getPost('category'),
            'description'         => trim((string) $request->getPost('description')),
            'price'               => (int) $request->getPost('price'),
            'stock'               => (int) $request->getPost('stock'),
            'image_path'          => $imagePath,
            'allow_custom_seblak' => $request->getPost('allow_custom_seblak') ? 1 : 0,
            'is_available'        => $request->getPost('is_available') ? 1 : 0,
        ];

        if ($productId) {
            $model->update($productId, $payload);
            return ['ok' => true, 'message' => 'Data produk berhasil diperbarui.'];
        }

        $model->insert($payload);
        return ['ok' => true, 'message' => 'Produk baru berhasil ditambahkan ke katalog.'];
    }

    public function deleteProduct(int $productId): array
    {
        $model = new ProductModel();
        $item  = $model->find($productId);
        if (! $item) {
            return ['ok' => false, 'message' => 'Produk tidak ditemukan.'];
        }

        $used = db_connect()->table('order_items')->where('product_id', $productId)->countAllResults();
        if ($used > 0) {
            $model->update($productId, ['is_available' => 0]);
            return ['ok' => true, 'message' => 'Produk memiliki riwayat transaksi sehingga dinonaktifkan dari katalog publik.'];
        }

        $model->delete($productId);
        return ['ok' => true, 'message' => 'Produk berhasil dihapus.'];
    }
}
