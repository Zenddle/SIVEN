<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $kasir1;

    protected User $kasir2;

    protected Product $product;

    protected Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->kasir1 = User::factory()->create(['role' => UserRole::Kasir]);
        $this->kasir2 = User::factory()->create(['role' => UserRole::Kasir]);
        $this->product = Product::factory()->create();
        $this->sale = Sale::factory()->create(['user_id' => $this->kasir1->id]);
    }

    // ==================== Auth Endpoints ====================

    public function test_login_tanpa_autentikasi_berhasil(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => $this->admin->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_logout_tanpa_token_401(): void
    {
        $response = $this->postJson('/api/v1/logout');

        $response->assertStatus(401);
    }

    public function test_logout_dengan_token_200(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/logout');

        $response->assertStatus(200);
    }

    public function test_me_tanpa_token_401(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401);
    }

    public function test_me_dengan_token_200(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJsonPath('email', $this->admin->email);
    }

    // ==================== Products Read ====================

    public function test_get_products_tanpa_token_401(): void
    {
        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(401);
    }

    public function test_get_products_kasir_200(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/products');

        $response->assertStatus(200);
    }

    public function test_get_products_admin_200(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/products');

        $response->assertStatus(200);
    }

    public function test_get_product_detail_kasir_200(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/products/{$this->product->id}");

        $response->assertStatus(200);
    }

    // ==================== Products Write (Admin Only) ====================

    public function test_post_products_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/products', [
                'name' => 'Produk Baru',
                'sku' => 'SKU001',
                'price' => 50000,
            ]);

        $response->assertStatus(403);
    }

    public function test_post_products_admin_201(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/products', [
                'name' => 'Produk Baru',
                'sku' => 'SKU'.uniqid(),
                'price' => 50000,
            ]);

        $response->assertStatus(201);
    }

    public function test_put_products_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/products/{$this->product->id}", [
                'name' => 'Nama Baru',
            ]);

        $response->assertStatus(403);
    }

    public function test_patch_activate_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/products/{$this->product->id}/activate");

        $response->assertStatus(403);
    }

    public function test_patch_deactivate_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/products/{$this->product->id}/deactivate");

        $response->assertStatus(403);
    }

    public function test_stock_in_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/products/{$this->product->id}/stock-in", [
                'quantity' => 10,
            ]);

        $response->assertStatus(403);
    }

    public function test_stock_adjustments_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/products/{$this->product->id}/stock-adjustments", [
                'quantity' => 5,
                'reason' => 'Penyesuaian test',
            ]);

        $response->assertStatus(403);
    }

    public function test_stock_movements_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/products/{$this->product->id}/stock-movements");

        $response->assertStatus(403);
    }

    // ==================== Sales ====================

    public function test_post_sales_kasir_501(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/sales', [
                'items' => [
                    ['product_id' => $this->product->id, 'quantity' => 1],
                ],
            ]);

        $response->assertStatus(501);
    }

    public function test_post_sales_admin_501(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/sales', [
                'items' => [
                    ['product_id' => $this->product->id, 'quantity' => 1],
                ],
            ]);

        $response->assertStatus(501);
    }

    public function test_post_online_orders_kasir_403(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/online-orders', [
                'items' => [
                    ['product_id' => $this->product->id, 'quantity' => 1],
                ],
            ]);

        $response->assertStatus(403);
    }

    public function test_post_online_orders_admin_501(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/online-orders', [
                'items' => [
                    ['product_id' => $this->product->id, 'quantity' => 1],
                ],
            ]);

        $response->assertStatus(501);
    }

    // ==================== Sales History & IDOR ====================

    public function test_get_sales_tanpa_token_401(): void
    {
        $response = $this->getJson('/api/v1/sales');

        $response->assertStatus(401);
    }

    public function test_get_sales_kasir_hanya_miliknya(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/sales');

        $response->assertStatus(200);

        // Verifikasi hanya penjualan kasir1 yang ditampilkan
        $sales = $response->json('data') ?? [];
        foreach ($sales as $sale) {
            $this->assertEquals($this->kasir1->id, $sale['user_id']);
        }
    }

    public function test_get_sales_admin_melihat_semua(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/sales');

        $response->assertStatus(200);
    }

    public function test_get_sales_detail_kasir_milik_200(): void
    {
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/sales/{$this->sale->id}");

        $response->assertStatus(200);
    }

    public function test_get_sales_detail_kasir_bukan_milik_403(): void
    {
        $token = $this->kasir2->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/sales/{$this->sale->id}");

        $response->assertStatus(403);
    }

    public function test_get_sales_detail_admin_semua_200(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/sales/{$this->sale->id}");

        $response->assertStatus(200);
    }

    public function test_idor_kasir_tidak_dapat_akses_penjualan_kasir_lain(): void
    {
        $otherSale = Sale::factory()->create(['user_id' => $this->kasir2->id]);
        $token = $this->kasir1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/sales/{$otherSale->id}");

        $response->assertStatus(403);
    }
}
