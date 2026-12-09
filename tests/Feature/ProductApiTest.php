<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_can_be_listed(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/products');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_product_can_be_created(): void
    {
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Kopi Sachet',
            'price' => 2000,
            'stock' => 50,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Kopi Sachet')
            ->assertJsonPath('data.price', '2000.00')
            ->assertJsonPath('data.stock', 50);

        $this->assertDatabaseHas('products', [
            'name' => 'Kopi Sachet',
            'price' => 2000,
            'stock' => 50,
        ]);
    }

    public function test_product_creation_rejects_invalid_input(): void
    {
        $response = $this->postJson('/api/v1/products', [
            'name' => '',
            'price' => -1,
            'stock' => -5,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'stock']);
    }

    public function test_product_can_be_shown(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $product->id);
    }

    public function test_product_stock_can_be_updated(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->patchJson("/api/v1/products/{$product->id}", [
            'stock' => 25,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock', 25);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 25,
        ]);
    }

    public function test_product_update_rejects_negative_stock(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->patchJson("/api/v1/products/{$product->id}", [
            'stock' => -1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['stock']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 10,
        ]);
    }

    public function test_product_can_be_deleted(): void
    {
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/v1/products/{$product->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_used_by_a_transaction_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        $transaction = Transaction::factory()->create();

        TransactionItem::factory()
            ->for($transaction)
            ->for($product)
            ->create();

        $response = $this->deleteJson("/api/v1/products/{$product->id}");

        $response->assertStatus(409);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_unknown_product_returns_not_found(): void
    {
        $response = $this->getJson('/api/v1/products/999999');

        $response->assertNotFound();
    }
}
