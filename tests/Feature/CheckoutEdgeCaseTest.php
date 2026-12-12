<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutEdgeCaseTest extends TestCase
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

    public function test_duplicate_lines_over_stock_reject_whole_cart(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(5, ['price' => 2000], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertStatus(409)->assertJsonPath('error.code', 'CHECKOUT_REJECTED');

        $details = collect($response->json('error.details'));
        $this->assertTrue($details->contains(fn (array $detail): bool => $detail['product_id'] === $product->id
            && $detail['reason'] === 'INSUFFICIENT_STOCK'
            && $detail['requested'] === 6
            && $detail['available'] === 5));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_price_change_between_checkouts_uses_current_database_price(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, ['price' => 1000], $cashier);

        $first = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('data.total_amount', '1000.00');

        $product->update(['price' => 2500]);

        $second = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('data.total_amount', '5000.00');

        $this->assertSame('1000.00', $first->json('data.items.0.unit_price'));
        $this->assertSame('2500.00', $second->json('data.items.0.unit_price'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 7]);
    }

    public function test_negative_quantity_and_unknown_product_in_mixed_cart_reject_without_changes(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, ['price' => 1000], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => -1],
                ['product_id' => 999999, 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_duplicate_request_after_success_does_not_create_partial_second_sale(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(2, ['price' => 1000], $cashier);

        $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $response->assertStatus(409)->assertJsonPath('error.code', 'CHECKOUT_REJECTED');

        $details = collect($response->json('error.details'));
        $this->assertTrue($details->contains(fn (array $detail): bool => $detail['product_id'] === $product->id
            && $detail['reason'] === 'INSUFFICIENT_STOCK'
            && $detail['requested'] === 2
            && $detail['available'] === 0));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 0]);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_items', 1);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_max_quantity_boundary_is_accepted(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10000, ['price' => 2500], $cashier);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 10000]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.total_amount', '25000000.00')
            ->assertJsonPath('data.items.0.quantity', 10000);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 0]);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_items', 1);
        $this->assertDatabaseCount('stock_movements', 2);
    }
}
