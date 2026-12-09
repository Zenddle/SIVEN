<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        return $admin;
    }

    public function test_dashboard_data_returns_stats_products_and_transaction_log(): void
    {
        $this->actingAsAdmin();

        $lowStockProduct = Product::factory()->create([
            'name' => 'Stok Menipis',
            'price' => 1000,
            'stock' => 5,
        ]);
        Product::factory()->create([
            'name' => 'Stok Aman',
            'price' => 2000,
            'stock' => 50,
        ]);

        $successfulTransaction = Transaction::factory()->create([
            'total_amount' => 15000,
            'status' => TransactionStatus::Success,
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $successfulTransaction->id,
            'product_id' => $lowStockProduct->id,
            'quantity' => 2,
            'subtotal' => 2000,
        ]);
        Transaction::factory()->create([
            'total_amount' => 0,
            'status' => TransactionStatus::RolledBack,
        ]);

        $response = $this->getJson('/admin/api/dashboard');

        $response->assertOk()
            ->assertJsonPath('stats.total_revenue', '15000.00')
            ->assertJsonPath('stats.successful_transactions', 1)
            ->assertJsonPath('stats.low_stock_products', 1)
            ->assertJsonCount(2, 'products')
            ->assertJsonCount(2, 'transactions')
            ->assertJsonPath('transactions.0.status', 'ROLLED_BACK')
            ->assertJsonPath('transactions.0.items', [])
            ->assertJsonPath('transactions.1.status', 'SUCCESS')
            ->assertJsonPath('transactions.1.items.0.product.name', 'Stok Menipis');
    }

    public function test_admin_can_create_a_product(): void
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/admin/api/products', [
            'name' => 'Teh Botol',
            'price' => 5000,
            'stock' => 12,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Teh Botol')
            ->assertJsonPath('data.price', '5000.00')
            ->assertJsonPath('data.stock', 12);

        $this->assertDatabaseHas('products', [
            'name' => 'Teh Botol',
            'stock' => 12,
        ]);
    }

    public function test_product_stock_cannot_be_negative(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/admin/api/products', [
            'name' => 'Produk Tidak Valid',
            'price' => 5000,
            'stock' => -1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('stock');

        $this->assertDatabaseMissing('products', ['name' => 'Produk Tidak Valid']);
    }

    public function test_admin_can_update_a_product_name_and_price(): void
    {
        $this->actingAsAdmin();

        $product = Product::factory()->create([
            'name' => 'Nama Lama',
            'price' => 1000,
            'stock' => 5,
        ]);

        $response = $this->putJson("/admin/api/products/{$product->id}", [
            'name' => 'Nama Baru',
            'price' => 2500,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.price', '2500.00')
            ->assertJsonPath('data.stock', 5);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Nama Baru',
            'stock' => 5,
        ]);
    }

    public function test_admin_can_restock_a_product(): void
    {
        $this->actingAsAdmin();

        $product = Product::factory()->create(['stock' => 5]);

        $response = $this->postJson("/admin/api/products/{$product->id}/restock", [
            'quantity' => 7,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.stock', 12);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 12]);
    }

    public function test_restock_quantity_must_be_positive(): void
    {
        $this->actingAsAdmin();

        $product = Product::factory()->create(['stock' => 5]);

        $this->postJson("/admin/api/products/{$product->id}/restock", [
            'quantity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
    }

    public function test_admin_can_delete_a_product_that_has_no_transactions(): void
    {
        $this->actingAsAdmin();

        $product = Product::factory()->create();

        $this->deleteJson("/admin/api/products/{$product->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_used_by_a_transaction_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();

        $product = Product::factory()->create();
        TransactionItem::factory()->create(['product_id' => $product->id]);

        $this->deleteJson("/admin/api/products/{$product->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
