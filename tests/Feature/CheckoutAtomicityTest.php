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
use Illuminate\Support\Facades\DB;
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

    private function makeProduct(int $stock, User $actor, string $name, bool $active = true): Product
    {
        $product = Product::factory()->withStock($stock, $actor)->create([
            'name' => $name,
            'price' => 1000,
            'is_active' => $active,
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

    public function test_tc07_reports_all_problem_items_and_checks_invariants(): void
    {
        $cashier = $this->actingAsCashier();
        $low1 = $this->makeProduct(2, $cashier, 'Low 1');
        $low2 = $this->makeProduct(1, $cashier, 'Low 2');
        $inactive = $this->makeProduct(10, $cashier, 'Inactive', false);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $low1->id, 'quantity' => 3],
                ['product_id' => $inactive->id, 'quantity' => 1],
                ['product_id' => $low2->id, 'quantity' => 2],
            ],
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'CHECKOUT_REJECTED');

        $details = collect($response->json('error.details'));
        $this->assertSame(3, $details->count());
        $this->assertTrue($details->contains(fn (array $detail): bool => $detail['product_id'] === $low1->id && $detail['reason'] === 'INSUFFICIENT_STOCK'));
        $this->assertTrue($details->contains(fn (array $detail): bool => $detail['product_id'] === $low2->id && $detail['reason'] === 'INSUFFICIENT_STOCK'));
        $this->assertTrue($details->contains(fn (array $detail): bool => $detail['product_id'] === $inactive->id && $detail['reason'] === 'PRODUCT_INACTIVE'));

        $this->assertDatabaseHas('products', ['id' => $low1->id, 'stock' => 2]);
        $this->assertDatabaseHas('products', ['id' => $low2->id, 'stock' => 1]);
        $this->assertDatabaseHas('products', ['id' => $inactive->id, 'stock' => 10]);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);

        $good1 = $this->makeProduct(10, $cashier, 'Good 1');
        $good2 = $this->makeProduct(10, $cashier, 'Good 2');

        $first = $this->postJson('/api/v1/sales', ['items' => [['product_id' => $good1->id, 'quantity' => 2]]])->assertCreated();
        $second = $this->postJson('/api/v1/sales', ['items' => [['product_id' => $good2->id, 'quantity' => 1]]])->assertCreated();

        $this->assertNotSame($first->json('data.invoice_no'), $second->json('data.invoice_no'));

        $this->assertSame([], DB::select('SELECT id, stock FROM products WHERE stock < 0'));
        $this->assertSame([], DB::select(
            'SELECT p.id, p.stock, COALESCE(SUM(m.quantity_change), 0) AS ledger
             FROM products p
             LEFT JOIN stock_movements m ON m.product_id = p.id
             GROUP BY p.id, p.stock
             HAVING p.stock <> ledger'
        ));
        $this->assertSame([], DB::select(
            'SELECT s.id, s.total_amount, COALESCE(SUM(i.subtotal), 0) AS items_total
             FROM sales s
             LEFT JOIN sale_items i ON i.sale_id = s.id
             GROUP BY s.id, s.total_amount
             HAVING items_total <> s.total_amount'
        ));
        $this->assertSame([], DB::select(
            "SELECT i.id
             FROM sale_items i
             LEFT JOIN stock_movements m
               ON m.sale_id = i.sale_id AND m.product_id = i.product_id AND m.type = 'sale'
             WHERE m.id IS NULL OR m.quantity_change <> -i.quantity"
        ));
        $this->assertSame([], DB::select(
            'SELECT s.id
             FROM sales s
             LEFT JOIN sale_items i ON i.sale_id = s.id
             WHERE i.id IS NULL'
        ));
    }
}
