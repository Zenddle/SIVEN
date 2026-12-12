<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use PDOException;
use Tests\TestCase;

class CheckoutErrorMappingTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsCashier(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeProduct(int $stock, User $actor, string $name): Product
    {
        $product = Product::factory()->withStock($stock, $actor)->create([
            'name' => $name,
            'price' => 1000,
            'is_active' => true,
        ]);

        return $product->refresh();
    }

    private function queryException(int $driverCode, string $message): QueryException
    {
        $pdo = new PDOException($message, $driverCode);
        $property = new \ReflectionProperty(PDOException::class, 'errorInfo');
        $property->setAccessible(true);
        $property->setValue($pdo, [null, $driverCode, $message]);

        return new QueryException('mysql', 'SELECT 1', [], $pdo);
    }

    /**
     * @return array{0: callable, 1: \ArrayObject}
     */
    private function throwOnQuery(int $driverCode, string $message, bool $always = false): array
    {
        $state = new \ArrayObject(['called' => false, 'stop' => false]);

        $listener = function ($query) use ($state, $driverCode, $message, $always): void {
            if ($state['stop']) {
                return;
            }

            if (str_starts_with(strtoupper(ltrim($query->sql)), 'SET SESSION')) {
                return;
            }

            if (! $always && $state['called']) {
                return;
            }

            $state['called'] = true;

            throw $this->queryException($driverCode, $message);
        };

        return [$listener, $state];
    }

    public function test_lock_wait_timeout_maps_to_503_try_again(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, $cashier, 'Buku');
        [$listener, $state] = $this->throwOnQuery(1205, 'Lock wait timeout exceeded');
        DB::listen($listener);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $state['stop'] = true;
        $response->assertStatus(503)->assertJsonPath('error.code', 'TRY_AGAIN');
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_connection_lost_maps_to_503_try_again(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, $cashier, 'Pena');
        [$listener, $state] = $this->throwOnQuery(2006, 'MySQL server has gone away');
        DB::listen($listener);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $state['stop'] = true;
        $response->assertStatus(503)->assertJsonPath('error.code', 'TRY_AGAIN');
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_deadlock_after_retries_returns_503_try_again(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, $cashier, 'Pulpen');
        [$listener, $state] = $this->throwOnQuery(1213, 'Deadlock found when trying to get lock', always: true);
        DB::listen($listener);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $state['stop'] = true;
        $response->assertStatus(503)->assertJsonPath('error.code', 'TRY_AGAIN');
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_deadlock_retry_limit_is_three_attempts(): void
    {
        config(['database.connections.retry' => config('database.connections.mysql')]);
        DB::purge('retry');
        $attempts = 0;
        $exception = $this->queryException(1213, 'Deadlock found when trying to get lock');

        try {
            DB::connection('retry')->transaction(function () use (&$attempts, $exception): void {
                $attempts++;

                throw $exception;
            }, config('koperasi.deadlock_retries', 3));

            $this->fail('Deadlock tidak dibatasi.');
        } catch (\Throwable $e) {
            $this->assertSame(3, $attempts);
        }

        $this->assertSame(3, $attempts);
    }

    public function test_stock_check_constraint_violation_maps_to_409_and_logs(): void
    {
        Log::spy();
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, $cashier, 'Tas');
        [$listener, $state] = $this->throwOnQuery(3819, "Check constraint 'products_stock_non_negative' is violated.");
        DB::listen($listener);

        $response = $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $state['stop'] = true;
        $response->assertStatus(409)->assertJsonPath('error.code', 'CHECKOUT_REJECTED');
        Log::shouldHaveReceived('warning')->once();
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_checkout_sets_innodb_lock_wait_timeout_to_five(): void
    {
        $cashier = $this->actingAsCashier();
        $product = $this->makeProduct(10, $cashier, 'Buku Tulis');

        $this->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $timeout = (int) DB::selectOne('SELECT @@session.innodb_lock_wait_timeout AS timeout')->timeout;

        $this->assertSame(5, $timeout);
    }
}
