<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Buat user test
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
        ]);
    }

    public function test_login_dengan_kredensial_benar_menghasilkan_token(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role'],
            ]);

        $this->assertNotEmpty($response->json('token'));
        $this->assertEquals('test@example.com', $response->json('user.email'));

        // Pastikan password tidak bocor
        $this->assertArrayNotHasKey('password', $response->json('user'));
    }

    public function test_login_dengan_email_salah_menghasilkan_401_generik(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'wrong@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'errors' => [
                    'email' => ['Email atau password tidak sesuai.'],
                ],
            ]);
    }

    public function test_login_dengan_password_salah_menghasilkan_401_generik(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'errors' => [
                    'email' => ['Email atau password tidak sesuai.'],
                ],
            ]);
    }

    public function test_pesan_error_sama_untuk_email_dan_password_salah(): void
    {
        $responseEmailSalah = $this->postJson('/api/v1/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]);

        $responsePasswordSalah = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $this->assertEquals(
            $responseEmailSalah->json('errors.email.0'),
            $responsePasswordSalah->json('errors.email.0')
        );
    }

    public function test_me_endpoint_mengembalikan_user_data(): void
    {
        $user = User::where('email', 'test@example.com')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJson([
                'id' => $user->id,
                'email' => 'test@example.com',
            ]);

        // Pastikan password tidak bocor
        $this->assertArrayNotHasKey('password', $response->json());
    }

    public function test_me_endpoint_tanpa_token_menghasilkan_401(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401);
    }

    public function test_logout_menghasilkan_200(): void
    {
        $user = User::where('email', 'test@example.com')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson(['message' => 'Logout berhasil.']);
    }

    public function test_rate_limiting_setelah_5_percobaan_gagal(): void
    {
        RateLimiter::clear('test-rate@127.0.0.1');

        // 5 percobaan pertama: 422
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->postJson('/api/v1/login', [
                'email' => 'test-rate@example.com',
                'password' => 'wrongpassword',
            ]);

            $response->assertStatus(422);
        }

        // Percobaan ke-6: 422 dengan pesan rate limit
        $response = $this->postJson('/api/v1/login', [
            'email' => 'test-rate@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.email.0', function ($message) {
                return str_contains($message, 'Terlalu banyak percobaan');
            });
    }

    public function test_respons_tidak_mengandung_hash_password(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $json = $response->json();

        // Cek tidak ada field password di semua level
        $this->assertArrayNotHasKey('password', $json);
        $this->assertArrayNotHasKey('password', $json['user'] ?? []);

        // Cek tidak ada hash bcrypt dalam response body
        $responseString = json_encode($json);
        $this->assertStringNotContainsString('$2y$', $responseString);
    }
}
