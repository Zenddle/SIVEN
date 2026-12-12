<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the cooperative product catalogue.
     */
    public function run(): void
    {
        $products = [
            ['name' => 'Air Mineral 600 ml', 'price' => 4000, 'stock' => 120],
            ['name' => 'Buku Tulis 58 Lembar', 'price' => 6500, 'stock' => 80],
            ['name' => 'Pulpen Gel Hitam', 'price' => 3500, 'stock' => 150],
            ['name' => 'Pensil 2B', 'price' => 3000, 'stock' => 100],
            ['name' => 'Penghapus Karet', 'price' => 2500, 'stock' => 90],
            ['name' => 'Penggaris 30 cm', 'price' => 5000, 'stock' => 60],
            ['name' => 'Roti Gandum', 'price' => 12000, 'stock' => 40],
            ['name' => 'Susu UHT 250 ml', 'price' => 7500, 'stock' => 75],
            ['name' => 'Kopi Sachet', 'price' => 2000, 'stock' => 200],
            ['name' => 'Masker Medis 3 Ply', 'price' => 1500, 'stock' => 300],
        ];

        $admin = User::query()
            ->where('role', UserRole::Admin)
            ->first()
            ?? User::factory()->admin()->create();

        foreach (array_values($products) as $index => $product) {
            $sku = 'SKU-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);

            $model = Product::query()->firstOrCreate(
                ['name' => $product['name']],
                [
                    'sku' => $sku,
                    'price' => $product['price'],
                    'is_active' => true,
                ],
            );

            $model->fill([
                'price' => $product['price'],
                'is_active' => true,
            ])->save();

            if (! $model->stockMovements()->exists()) {
                app(StockService::class)->recordInitial(
                    $model,
                    $product['stock'],
                    $admin,
                    'Stok awal seeder',
                );
            }
        }
    }
}
