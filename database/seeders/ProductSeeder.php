<?php

namespace Database\Seeders;

use App\Models\Product;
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

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['name' => $product['name']],
                ['price' => $product['price'], 'stock' => $product['stock']],
            );
        }
    }
}
