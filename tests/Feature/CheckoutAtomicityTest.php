<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutAtomicityTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsCashier(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeProduct(int $stock, User $actor, string $name): Product
    {
        $product = Product::factory()->withStock($stock, $actor)->create([
            'name' => $name,
            'price' => 1000,
            'is_active' => true,
        ]);

        return $product->refresh();
    }

    public function test_tc02_multi_item_failure_leaves_no_partial_state(): void
    {
        $cashier = $this->actingAsCashier();
        $products = collect(range(1, 4))->map(fn (int $index): Product => $this->makeProduct(10, $cashier, "Produk {$index}"));
        $last = $this->makeProduct(0, $cashier, 'Produk Habis');

        $before = $products->mapWithKeys(fn (Product $product): array => [$product->id => (int) $product->stock])->all();
        $before[$last->id] = 0;

        $salesBefore = Sale::count();
        $itemsBefore = SaleItem::count();
        $movementsBefore = StockMovement::count();

        $response = $this->postJson('/api/v1/sales', [
            'items' => $products->push($last)->map(fn (Product $product): array => [
                'product_id' => $product->id,
                'quantity' => 1,
            ])->all(),
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'CHECKOUT_REJECTED');

        foreach ($before as $productId => $stock) {
            $this->assertDatabaseHas('products', ['id' => $productId, 'stock' => $stock]);
        }

        $this->assertSame($salesBefore, Sale::count());
        $this->assertSame($itemsBefore, SaleItem::count());
        $this->assertSame($movementsBefore, StockMovement::count());
    }

    public function test_tc05_fault_after_third_line_rolls_back_everything(): void
    {
        $cashier = $this->actingAsCashier();
        $products = collect(range(1, 4))->map(fn (int $index): Product => $this->makeProduct(10, $cashier, "Produk {$index}"));

        $before = $products->mapWithKeys(fn (Product $product): array => [$product->id => (int) $product->stock])->all();
        $salesBefore = Sale::count();
        $itemsBefore = SaleItem::count();
        $movementsBefore = StockMovement::count();

        $service = new class(app(StockService::class)) extends CheckoutService
        {
            public int $lines = 0;

            protected function afterSaleLine(Sale $sale, Product $product, int $quantity): void
            {
                if (++$this->lines >= 3) {
                    throw new \RuntimeException('fault after item 3');
                }
            }
        };

        try {
            $service->checkout(
                $products->map(fn (Product $product): array => [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ])->all(),
                $cashier,
                'pos',
            );

            $this->fail('Fault injection tidak melempar exception.');
        } catch (\RuntimeException $e) {
            $this->assertSame('fault after item 3', $e->getMessage());
        }

        foreach ($before as $productId => $stock) {
            $this->assertDatabaseHas('products', ['id' => $productId, 'stock' => $stock]);
        }

        $this->assertSame($salesBefore, Sale::count());
        $this->assertSame($itemsBefore, SaleItem::count());
        $this->assertSame($movementsBefore, StockMovement::count());
    }
}
