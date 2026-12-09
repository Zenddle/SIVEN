<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/api/dashboard')->assertRedirect('/login');
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke akun Anda');
    }

    public function test_admin_is_redirected_to_the_admin_dashboard_after_login(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@siven.com',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@siven.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_cashier_is_redirected_to_the_pos_after_login(): void
    {
        $cashier = User::factory()->create([
            'email' => 'kasir@siven.com',
        ]);

        $response = $this->post('/login', [
            'email' => 'kasir@siven.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($cashier);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'kasir@siven.com',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'kasir@siven.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cashier_cannot_access_admin_routes(): void
    {
        $cashier = User::factory()->create();

        $this->actingAs($cashier)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($cashier)->getJson('/admin/api/dashboard')->assertForbidden();
        $this->actingAs($cashier)->postJson('/admin/api/products', [
            'name' => 'Produk Terlarang',
            'price' => 1000,
            'stock' => 1,
        ])->assertForbidden();

        $this->assertDatabaseMissing('products', ['name' => 'Produk Terlarang']);
    }

    public function test_admin_can_access_the_admin_dashboard_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin');
    }

    public function test_cashier_can_access_the_pos_page(): void
    {
        $cashier = User::factory()->create();

        $this->actingAs($cashier)
            ->get('/')
            ->assertOk()
            ->assertSee('Kasir Koperasi');
    }

    public function test_admin_is_redirected_from_the_pos_page_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect('/admin/dashboard');
    }
}
