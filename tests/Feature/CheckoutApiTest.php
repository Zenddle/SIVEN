<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock, array $attributes = [], ?User $actor = null): Product
    {
        $actor ??= User::factory()->admin()->create();

        return Product::factory()->withStock($stock, $actor)->create($attributes + ['is_active' => true]);
    }

    private function actingAsCashier(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_checkout_decrements_stock_and_records_the_sale(): void
    {
        $cashier = $this->actingAsCashier();
        $water = $this->makeProduct(10, ['name' => 'Air Mineral', 'price' => 4000], $cashier);
        $book = $this->makeProduct(5, ['name' => 'Buku Tulis', 'price' => 6500], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $water->id, 'quantity' => 2],
                ['product_id' => $book->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.channel', 'pos')
            ->assertJsonPath('data.total_amount', '27500.00')
            ->assertJsonCount(2, 'data.items');

        $items = collect($response->json('data.items'))->keyBy('product_id');

        $this->assertSame(2, $items[$water->id]['quantity']);
        $this->assertSame(3, $items[$book->id]['quantity']);
        $this->assertSame('Air Mineral', $items[$water->id]['product']['name']);

        $saleId = $response->json('data.id');
        $this->assertDatabaseHas('sales', [
            'id' => $saleId,
            'user_id' => $cashier->id,
            'channel' => 'pos',
            'total_amount' => '27500.00',
        ]);
        $this->assertDatabaseHas('products', ['id' => $water->id, 'stock' => 8]);
        $this->assertDatabaseHas('products', ['id' => $book->id, 'stock' => 2]);
        $this->assertDatabaseCount('sale_items', 2);
        $this->assertDatabaseCount('stock_movements', 4);

        $this->assertMatchesRegularExpression('/^INV-\d{8}-\d{6}$/', $response->json('data.invoice_no'));
    }

    public function test_total_is_calculated_from_database_prices_not_client_input(): void
    {
        $this->actingAsCashier();
        $product = $this->makeProduct(10, ['price' => 1250.75]);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3, 'price' => 1, 'total' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.total_amount', '3752.25')
            ->assertJsonPath('data.items.0.subtotal', '3752.25');
    }

    public function test_checkout_rolls_back_every_stock_change_when_the_last_item_has_insufficient_stock(): void
    {
        $cashier = $this->actingAsCashier();
        $products = [];

        for ($index = 0; $index < 4; $index++) {
            $products[] = $this->makeProduct(10, ['price' => 1000], $cashier);
        }

        $last = $this->makeProduct(1, ['price' => 1000], $cashier);
        $products[] = $last;

        $response = $this->postJson('/api/v1/sales', [
            'items' => collect($products)->map(fn (Product $product): array => [
                'product_id' => $product->id,
                'quantity' => 2,
            ])->all(),
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'CHECKOUT_REJECTED');

        $details = collect($response->json('error.details'));

        $this->assertTrue(
            $details->contains(fn (array $detail): bool => $detail['product_id'] === $last->id
                && $detail['reason'] === 'INSUFFICIENT_STOCK'),
        );

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);

        foreach ($products as $product) {
            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'stock' => $product->is($last) ? 1 : 10,
            ]);
        }

        $this->assertDatabaseCount('stock_movements', 5);
    }

    public function test_failed_checkout_creates_no_sale_items_or_stock_movements(): void
    {
        $cashier = $this->actingAsCashier();
        $available = $this->makeProduct(10, ['price' => 1000], $cashier);
        $outOfStock = $this->makeProduct(0, ['price' => 1000], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $available->id, 'quantity' => 2],
                ['product_id' => $outOfStock->id, 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'CHECKOUT_REJECTED');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('products', ['id' => $available->id, 'stock' => 10]);
        $this->assertDatabaseHas('products', ['id' => $outOfStock->id, 'stock' => 0]);
    }

    public function test_checkout_rejects_an_empty_cart(): void
    {
        $this->actingAsCashier();

        $response = $this->postJson('/api/v1/sales', ['items' => []]);

        $this->assertValidationError(fn () => $response, 'items');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_checkout_rejects_non_positive_quantity(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, ['price' => 1000], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 0]],
        ]);

        $this->assertValidationError(fn () => $response, 'items.0.quantity');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_checkout_rejects_an_unknown_product(): void
    {
        $this->actingAsCashier();

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => 999999, 'quantity' => 1]],
        ]);

        $this->assertValidationError(fn () => $response, 'items.0.product_id');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_duplicate_product_lines_are_merged_before_stock_is_decremented(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, ['price' => 2000], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.total_amount', '10000.00')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 5);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
        $this->assertDatabaseCount('sale_items', 1);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_created_sale_can_be_retrieved(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, ['name' => 'Buku Tulis', 'price' => 3000], $cashier);

        $checkoutResponse = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $saleId = $checkoutResponse->json('data.id');

        $response = $this->getJson("/api/v1/sales/{$saleId}");

        $response->assertOk()
            ->assertJsonPath('data.id', $saleId)
            ->assertJsonPath('data.total_amount', '6000.00')
            ->assertJsonPath('data.items.0.product.name', 'Buku Tulis');
    }

    public function test_cashier_cannot_see_another_cashiers_sale(): void
    {
        $cashierA = User::factory()->create();
        $cashierB = $this->actingAsCashier();
        $product = $this->makeProduct(10, ['price' => 1000], $cashierB);

        $checkoutResponse = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $saleId = $checkoutResponse->json('data.id');

        Sanctum::actingAs($cashierA);

        $this->getJson("/api/v1/sales/{$saleId}")->assertForbidden();
        $this->getJson('/api/v1/sales')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_sees_all_sales_and_filters_by_channel_and_date(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, ['price' => 1000], $cashier);

        $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/sales')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/sales?channel=pos&date_from=2000-01-01&date_to=2100-01-01')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.channel', 'pos');

        $this->assertValidationError(
            fn () => $this->getJson('/api/v1/sales?date_from=2030-01-01&date_to=2020-01-01'),
            'date_to',
        );
    }

    public function test_online_order_is_admin_only_and_uses_online_channel(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(10, ['price' => 2500], $admin);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/online-orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.channel', 'online')
            ->assertJsonPath('data.total_amount', '5000.00');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 8]);

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/online-orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertForbidden();
    }

    public function test_checkout_rejects_inactive_products(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(5, ['price' => 1000, 'is_active' => false], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'CHECKOUT_REJECTED')
            ->assertJsonPath('error.details.0.reason', 'PRODUCT_INACTIVE');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_checkout_enforces_cart_limits(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(100, ['price' => 1000], $cashier);

        $manyProducts = [];

        for ($index = 0; $index < 50; $index++) {
            $manyProducts[] = Product::factory()->create([
                'name' => "Produk {$index}",
                'is_active' => true,
            ]);
        }

        $items = collect($manyProducts)->push($product)->map(fn (Product $item): array => [
            'product_id' => $item->id,
            'quantity' => 1,
        ])->all();

        $this->assertValidationError(
            fn () => $this->postJson('/api/v1/sales', ['items' => $items]),
            'items',
        );

        foreach ([
            ['quantity' => 10001],
            ['quantity' => 1.5],
            ['quantity' => 'abc'],
            ['quantity' => null],
        ] as $line) {
            $this->assertValidationError(
                fn () => $this->postJson('/api/v1/sales', [
                    'items' => [['product_id' => $product->id] + $line],
                ]),
                'items.0.quantity',
            );
        }

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_invoice_numbers_are_unique(): void
    {
        $cashier = $this->actingAsCashier();
        $first = $this->makeProduct(10, ['price' => 1000], $cashier);
        $second = $this->makeProduct(10, ['price' => 2000], $cashier);

        $firstSale = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $first->id, 'quantity' => 1]],
        ])->assertCreated()->json('data.invoice_no');

        $secondSale = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $second->id, 'quantity' => 1]],
        ])->assertCreated()->json('data.invoice_no');

        $this->assertNotSame($firstSale, $secondSale);
    }
}
