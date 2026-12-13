<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc18_update_stock_to_negative_is_rejected(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->withStock(10, $admin)->create();

        try {
            DB::update('UPDATE products SET stock = -1 WHERE id = ?', [$product->id]);

            $this->fail('UPDATE products SET stock = -1 tidak ditolak database.');
        } catch (QueryException $e) {
            $this->assertSame(4025, $e->errorInfo[1]);
            $this->assertStringContainsString('products_stock_non_negative', $e->getMessage());
        }

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_valid_stock_update_is_allowed(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->withStock(10, $admin)->create();

        DB::update('UPDATE products SET stock = 15 WHERE id = ?', [$product->id]);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 15]);
    }
}
