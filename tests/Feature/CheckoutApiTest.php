<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_decrements_stock_and_records_the_transaction(): void
    {
        $water = Product::factory()->create(['name' => 'Air Mineral', 'price' => 4000, 'stock' => 10]);
        $book = Product::factory()->create(['name' => 'Buku Tulis', 'price' => 6500, 'stock' => 5]);

        $response = $this->postJson('/api/v1/checkout', [
            'items' => [
                ['product_id' => $water->id, 'quantity' => 2],
                ['product_id' => $book->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'SUCCESS')
            ->assertJsonPath('data.total_amount', '27500.00')
            ->assertJsonCount(2, 'data.items');

        $this->assertDatabaseHas('products', ['id' => $water->id, 'stock' => 8]);
        $this->assertDatabaseHas('products', ['id' => $book->id, 'stock' => 2]);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('transaction_items', 2);
    }

    public function test_total_is_calculated_from_database_prices_not_client_input(): void
    {
        $product = Product::factory()->create(['price' => 1250.75, 'stock' => 10]);

        $response = $this->postJson('/api/v1/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3, 'price' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.total_amount', '3752.25');
    }

    public function test_checkout_rolls_back_every_stock_change_when_the_last_item_has_insufficient_stock(): void
    {
        $products = Product::factory()->count(5)->create([
            'price' => 1000,
            'stock' => 10,
        ]);

        $lastProduct = $products->last();
        $lastProduct->update(['stock' => 1]);

        $response = $this->postJson('/api/v1/checkout', [
            'items' => $products->map(fn (Product $product): array => [
                'product_id' => $product->id,
                'quantity' => 2,
            ])->all(),
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('product.id', $lastProduct->id);

        foreach ($products as $product) {
            $expectedStock = $product->is($lastProduct) ? 1 : 10;

            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'stock' => $expectedStock,
            ]);
        }

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'status' => 'ROLLED_BACK',
            'total_amount' => 0,
        ]);
        $this->assertDatabaseCount('transaction_items', 0);
    }

    public function test_failed_checkout_audit_row_never_contains_items_or_amounts(): void
    {
        $availableProduct = Product::factory()->create(['price' => 1000, 'stock' => 10]);
        $outOfStockProduct = Product::factory()->create(['price' => 1000, 'stock' => 0]);

        $this->postJson('/api/v1/checkout', [
            'items' => [
                ['product_id' => $availableProduct->id, 'quantity' => 2],
                ['product_id' => $outOfStockProduct->id, 'quantity' => 1],
            ],
        ])->assertUnprocessable();

        $auditTransaction = Transaction::query()->sole();

        $this->assertSame(TransactionStatus::RolledBack, $auditTransaction->status);
        $this->assertSame('0.00', $auditTransaction->total_amount);
        $this->assertCount(0, $auditTransaction->items);
        $this->assertDatabaseHas('products', ['id' => $availableProduct->id, 'stock' => 10]);
        $this->assertDatabaseHas('products', ['id' => $outOfStockProduct->id, 'stock' => 0]);
    }

    public function test_checkout_rejects_an_empty_cart(): void
    {
        $response = $this->postJson('/api/v1/checkout', ['items' => []]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);
    }

    public function test_checkout_rejects_non_positive_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->postJson('/api/v1/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 0],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity']);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_checkout_rejects_an_unknown_product(): void
    {
        $response = $this->postJson('/api/v1/checkout', [
            'items' => [
                ['product_id' => 999999, 'quantity' => 1],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.product_id']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_duplicate_product_lines_are_merged_before_stock_is_decremented(): void
    {
        $product = Product::factory()->create(['price' => 2000, 'stock' => 10]);

        $response = $this->postJson('/api/v1/checkout', [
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
        $this->assertDatabaseCount('transaction_items', 1);
    }

    public function test_created_transaction_can_be_retrieved(): void
    {
        $product = Product::factory()->create(['price' => 3000, 'stock' => 10]);

        $checkoutResponse = $this->postJson('/api/v1/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $transactionId = $checkoutResponse->json('data.id');

        $response = $this->getJson("/api/v1/transactions/{$transactionId}");

        $response->assertOk()
            ->assertJsonPath('data.id', $transactionId)
            ->assertJsonPath('data.total_amount', '6000.00')
            ->assertJsonPath('data.items.0.product.name', $product->name);
    }
}
