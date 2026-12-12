<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock, array $attributes = [], ?User $actor = null): Product
    {
        $actor ??= User::factory()->admin()->create();

        return Product::factory()->withStock($stock, $actor)->create($attributes + ['is_active' => true]);
    }

    public function test_cashier_sees_only_active_products(): void
    {
        $cashier = User::factory()->create();
        $this->makeProduct(10, ['name' => 'Air Mineral', 'is_active' => true], $cashier);
        $this->makeProduct(5, ['name' => 'Produk Nonaktif', 'is_active' => false], $cashier);

        Sanctum::actingAs($cashier);

        $response = $this->getJson('/api/v1/products');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Air Mineral')
            ->assertJsonPath('data.0.is_active', true);
    }

    public function test_admin_sees_all_products(): void
    {
        $admin = User::factory()->admin()->create();
        $this->makeProduct(10, ['is_active' => true], $admin);
        $this->makeProduct(5, ['is_active' => false], $admin);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/products');

        $response->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_products_can_be_searched_by_name_prefix_and_sku(): void
    {
        $admin = User::factory()->admin()->create();
        $this->makeProduct(10, ['name' => 'Apel Manis', 'sku' => 'APEL-001'], $admin);
        $this->makeProduct(10, ['name' => 'Buku Tulis', 'sku' => 'BUKU-002'], $admin);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/products?search=Apel')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Apel Manis');

        $this->getJson('/api/v1/products?search=BUKU-')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'BUKU-002');

        $this->getJson('/api/v1/products?search=tidak-ada')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_products_pagination_is_bounded(): void
    {
        $admin = User::factory()->admin()->create();
        Product::factory()->count(3)->create(['is_active' => true]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/products?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3);

        $this->assertValidationError(
            fn () => $this->getJson('/api/v1/products?per_page=101'),
            'per_page',
        );

        $this->assertValidationError(
            fn () => $this->getJson('/api/v1/products?page=0'),
            'page',
        );
    }

    public function test_product_can_be_created_by_admin(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/products', [
            'sku' => 'SKU-100',
            'name' => 'Kopi Sachet',
            'price' => 2000,
            'initial_stock' => 50,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'SKU-100')
            ->assertJsonPath('data.name', 'Kopi Sachet')
            ->assertJsonPath('data.price', '2000.00')
            ->assertJsonPath('data.stock', 50);

        $product = Product::query()->where('sku', 'SKU-100')->firstOrFail();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 50,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'initial',
            'quantity_change' => 50,
            'stock_after' => 50,
            'created_by' => $admin->id,
        ]);
    }

    public function test_product_creation_rejects_invalid_input(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/products', [
            'name' => '',
            'sku' => '',
            'price' => -1,
            'initial_stock' => -1,
        ]);

        $this->assertValidationError(
            fn () => $response,
            'name',
            'sku',
            'price',
            'initial_stock',
        );
    }

    public function test_product_creation_rejects_duplicate_sku(): void
    {
        $admin = User::factory()->admin()->create();
        $this->makeProduct(10, ['sku' => 'DUP-001'], $admin);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/products', [
            'sku' => 'DUP-001',
            'name' => 'Produk Lain',
            'price' => 1000,
        ]);

        $this->assertValidationError(fn () => $response, 'sku');
    }

    public function test_cashier_cannot_create_product(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/products', [
            'sku' => 'SKU-200',
            'name' => 'Produk Kasir',
            'price' => 1000,
        ])->assertForbidden();
    }

    public function test_product_can_be_shown(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(7, ['is_active' => true], $admin);

        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.stock', 7);
    }

    public function test_cashier_gets_not_found_for_inactive_product(): void
    {
        $cashier = User::factory()->create();
        $product = $this->makeProduct(5, ['is_active' => false], $cashier);

        Sanctum::actingAs($cashier);

        $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();
    }

    public function test_product_update_rejects_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(5, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/v1/products/{$product->id}", ['stock' => 25]);

        $this->assertValidationError(fn () => $response, 'stock');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 5,
        ]);
    }

    public function test_product_update_changes_name_price_and_sku(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(5, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Nama Baru',
            'price' => 3000,
            'sku' => 'SKU-UPD-01',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.price', '3000.00')
            ->assertJsonPath('data.sku', 'SKU-UPD-01')
            ->assertJsonPath('data.stock', 5);
    }

    public function test_product_update_rejects_duplicate_sku(): void
    {
        $admin = User::factory()->admin()->create();
        $this->makeProduct(10, ['sku' => 'AKU-001'], $admin);
        $product = $this->makeProduct(10, ['sku' => 'BUKU-002'], $admin);
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/v1/products/{$product->id}", ['sku' => 'AKU-001']);

        $this->assertValidationError(fn () => $response, 'sku');
    }

    public function test_cashier_cannot_update_product(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(5);

        $this->putJson("/api/v1/products/{$product->id}", ['name' => 'Ubah'])
            ->assertForbidden();
    }

    public function test_admin_can_activate_and_deactivate_product(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(5, ['is_active' => false], $admin);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/products/{$product->id}/activate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.stock', 5);

        $this->patchJson("/api/v1/products/{$product->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.stock', 5);
    }

    public function test_cashier_cannot_change_product_status(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(5, ['is_active' => false]);

        $this->patchJson("/api/v1/products/{$product->id}/activate")->assertForbidden();
        $this->patchJson("/api/v1/products/{$product->id}/deactivate")->assertForbidden();
    }

    public function test_stock_in_adds_stock_and_records_movement(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(10, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock-in", [
            'quantity' => 5,
            'note' => 'Pengiriman baru',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock', 15);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'restock',
            'quantity_change' => 5,
            'stock_after' => 15,
            'note' => 'Pengiriman baru',
        ]);
    }

    public function test_cashier_cannot_add_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(10);

        $this->postJson("/api/v1/products/{$product->id}/stock-in", ['quantity' => 5])
            ->assertForbidden();
    }

    public function test_stock_in_validates_quantity_and_limit(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(10, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $this->assertValidationError(
            fn () => $this->postJson("/api/v1/products/{$product->id}/stock-in", ['quantity' => 0]),
            'quantity',
        );

        $this->assertValidationError(
            fn () => $this->postJson("/api/v1/products/{$product->id}/stock-in", ['quantity' => 1000001]),
            'quantity',
        );

        config(['koperasi.max_stock' => 25]);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock-in", ['quantity' => 20]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'STOCK_LIMIT_EXCEEDED');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_stock_adjustment_updates_stock_and_records_movement(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(10, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/v1/products/{$product->id}/stock-adjustments", [
            'delta' => -3,
            'note' => 'Retur barang',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock', 7);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity_change' => -3,
            'stock_after' => 7,
            'note' => 'Retur barang',
        ]);
    }

    public function test_stock_adjustment_rejects_invalid_input_and_negative_result(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(10, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $this->assertValidationError(
            fn () => $this->postJson("/api/v1/products/{$product->id}/stock-adjustments", [
                'delta' => 0,
                'note' => 'Retur barang',
            ]),
            'delta',
        );

        $this->assertValidationError(
            fn () => $this->postJson("/api/v1/products/{$product->id}/stock-adjustments", [
                'delta' => -1,
                'note' => 'abc',
            ]),
            'note',
        );

        $response = $this->postJson("/api/v1/products/{$product->id}/stock-adjustments", [
            'delta' => -100,
            'note' => 'Kurang stok',
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'STOCK_WOULD_BE_NEGATIVE');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_cashier_cannot_adjust_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(10);

        $this->postJson("/api/v1/products/{$product->id}/stock-adjustments", [
            'delta' => 1,
            'note' => 'Tambah stok',
        ])->assertForbidden();
    }

    public function test_stock_movements_are_listed_for_admin_only(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(10, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/products/{$product->id}/stock-adjustments", [
            'delta' => 4,
            'note' => 'Stok opname',
        ])->assertOk();

        $response = $this->getJson("/api/v1/products/{$product->id}/stock-movements");

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/products/{$product->id}/stock-movements")
            ->assertForbidden();
    }

    public function test_unknown_product_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/products/999999')->assertNotFound();
    }

    public function test_product_delete_is_not_supported(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makeProduct(5, ['is_active' => true], $admin);
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/products/{$product->id}")
            ->assertStatus(405)
            ->assertJsonPath('error.code', 'METHOD_NOT_ALLOWED');
    }
}
