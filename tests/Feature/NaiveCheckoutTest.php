<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NaiveCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsCashier(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeProduct(int $stock, string $name, User $actor): Product
    {
        return Product::factory()->withStock($stock, $actor)->create([
            'name' => $name,
            'is_active' => true,
        ]);
    }

    public function test_naive_checkout_creates_sale_and_decrements_stock(): void
    {
        $cashier = $this->actingAsCashier();
        $water = $this->makeProduct(10, 'Air Mineral', $cashier);
        $book = $this->makeProduct(5, 'Buku Tulis', $cashier);
        $water->update(['price' => 4000]);
        $book->update(['price' => 6500]);

        $response = $this->postJson('/api/v1/naive/sales', [
            'items' => [
                ['product_id' => $water->id, 'quantity' => 2],
                ['product_id' => $book->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.channel', 'pos')
            ->assertJsonPath('data.total_amount', '27500.00')
            ->assertJsonCount(2, 'data.items');

        $this->assertDatabaseHas('products', ['id' => $water->id, 'stock' => 8]);
        $this->assertDatabaseHas('products', ['id' => $book->id, 'stock' => 2]);
        $this->assertDatabaseCount('sale_items', 2);
        $this->assertDatabaseCount('stock_movements', 4);
    }

    public function test_naive_checkout_is_not_atomic_when_the_second_item_fails(): void
    {
        $cashier = $this->actingAsCashier();
        $available = $this->makeProduct(10, 'Air Mineral', $cashier);
        $outOfStock = $this->makeProduct(0, 'Pensil', $cashier);

        $response = $this->postJson('/api/v1/naive/sales', [
            'items' => [
                ['product_id' => $available->id, 'quantity' => 1],
                ['product_id' => $outOfStock->id, 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'CHECKOUT_REJECTED');

        // The naive implementation has already committed the first item.
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_items', 1);
        $this->assertDatabaseHas('products', ['id' => $available->id, 'stock' => 9]);
        $this->assertDatabaseHas('products', ['id' => $outOfStock->id, 'stock' => 0]);
    }
}