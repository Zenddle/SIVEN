<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\ChecksInvariants;
use Tests\TestCase;

class InvariantCheckerTest extends TestCase
{
    use ChecksInvariants;
    use RefreshDatabase;

    public function test_checker_detects_manual_stock_corruption_and_recovers(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->withStock(10, $admin)->create();

        $this->assertInvariantsClean();

        DB::update('UPDATE products SET stock = 7 WHERE id = ?', [$product->id]);

        $violations = $this->runInvariants();

        $this->assertArrayHasKey('stock_ledger', $violations);
        $this->assertSame($product->id, $violations['stock_ledger'][0]->id);
        $this->assertSame(7, (int) $violations['stock_ledger'][0]->stock);
        $this->assertSame(10, (int) $violations['stock_ledger'][0]->ledger);

        DB::update('UPDATE products SET stock = 10 WHERE id = ?', [$product->id]);

        $this->assertInvariantsClean();
    }
}
