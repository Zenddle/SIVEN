<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LargeDataSeeder extends Seeder
{
    private const PRODUCT_COUNT = 10000;

    private const SALE_COUNT = 10000;

    public function run(): void
    {
        $this->truncateTables();

        DB::transaction(function (): void {
            $admin = User::factory()->admin()->create([
                'name' => 'Admin Perf',
                'email' => 'admin@perf.test',
                'password' => bcrypt('password'),
            ]);

            $cashier = User::factory()->create([
                'name' => 'Kasir Perf',
                'email' => 'kasir@perf.test',
                'password' => bcrypt('password'),
            ]);

            $this->createProducts($admin->id);
            $this->createSales($admin->id, $cashier->id);
        });
    }

    private function truncateTables(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        foreach (['sale_items', 'sales', 'stock_movements', 'products', 'users'] as $table) {
            DB::statement("TRUNCATE TABLE {$table}");
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function createProducts(int $adminId): void
    {
        $now = now();
        $productRows = [];
        $movementRows = [];

        for ($i = 1; $i <= self::PRODUCT_COUNT; $i++) {
            $productRows[] = [
                'sku' => 'PERF-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'name' => 'Produk #'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'price' => $this->priceFor($i),
                'stock' => 100,
                'is_active' => $i % 20 === 0 ? 0 : 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $movementRows[] = [
                'product_id' => $i,
                'sale_id' => null,
                'type' => 'initial',
                'quantity_change' => 100,
                'stock_after' => 100,
                'note' => 'Stok awal perf',
                'created_by' => $adminId,
                'created_at' => $now,
            ];

            if (count($productRows) === 1000) {
                DB::table('products')->insert($productRows);
                DB::table('stock_movements')->insert($movementRows);

                $productRows = [];
                $movementRows = [];
            }
        }

        if ($productRows !== []) {
            DB::table('products')->insert($productRows);
            DB::table('stock_movements')->insert($movementRows);
        }
    }

    private function createSales(int $adminId, int $cashierId): void
    {
        for ($i = 1; $i <= self::SALE_COUNT; $i++) {
            $productId = (($i * 7919) % self::PRODUCT_COUNT) + 1;
            $price = $this->priceFor($productId);
            $userId = $i % 2 === 0 ? $cashierId : $adminId;
            $channel = $i % 3 === 0 ? 'online' : 'pos';
            $createdAt = Carbon::now()->subDays($i % 90)->setTime(8 + ($i % 12), 0, 0);

            $saleId = DB::table('sales')->insertGetId([
                'user_id' => $userId,
                'channel' => $channel,
                'total_amount' => $price,
                'invoice_no' => 'INV-PERF-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            DB::table('sale_items')->insert([
                'sale_id' => $saleId,
                'product_id' => $productId,
                'unit_price' => $price,
                'quantity' => 1,
                'subtotal' => $price,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            DB::table('products')->where('id', $productId)->decrement('stock', 1);

            $stockAfter = (int) DB::table('products')->where('id', $productId)->value('stock');

            DB::table('stock_movements')->insert([
                'product_id' => $productId,
                'sale_id' => $saleId,
                'type' => 'sale',
                'quantity_change' => -1,
                'stock_after' => $stockAfter,
                'note' => 'Penjualan perf',
                'created_by' => $userId,
                'created_at' => $createdAt,
            ]);
        }
    }

    private function priceFor(int $id): int
    {
        return 1000 + (($id * 37) % 49000);
    }
}
