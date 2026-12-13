<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\ChecksInvariants;
use Tests\TestCase;

class OnlineOrderContentionTest extends TestCase
{
    use ChecksInvariants;

    /**
     * @var list<array{product_id: int, quantity: int}>
     */
    private const POS_ITEMS = [
        ['product_id' => 1, 'quantity' => 1],
        ['product_id' => 2, 'quantity' => 1],
        ['product_id' => 3, 'quantity' => 1],
        ['product_id' => 4, 'quantity' => 1],
        ['product_id' => 5, 'quantity' => 1],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDatabaseName() !== 'koperasi_test') {
            $this->markTestSkipped('Tes ini hanya berjalan pada database koperasi_test.');
        }

        $this->artisan('migrate:fresh', ['--seed' => true, '--force' => true])->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        if (DB::connection()->getDatabaseName() === 'koperasi_test') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            foreach (['sale_items', 'sales', 'stock_movements', 'products', 'users'] as $table) {
                DB::statement("TRUNCATE TABLE {$table}");
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        parent::tearDown();
    }

    public function test_pos_five_items_and_online_single_item_win_exactly_one_and_keep_ledger_clean(): void
    {
        for ($iteration = 1; $iteration <= 5; $iteration++) {
            $this->resetScenario();

            $outputs = $this->runWorkers([
                $this->workerCommand(self::POS_ITEMS, 'pos', 'kasir@siven.com'),
                $this->workerCommand([['product_id' => 4, 'quantity' => 1]], 'online', 'admin@siven.com'),
            ]);

            $codes = array_map(fn (string $output): int => $this->resultCode($output), $outputs);

            $this->assertSame(1, count(array_keys($codes, 201)), "Iterasi {$iteration}: tepat satu checkout harus 201.");
            $this->assertSame(1, count(array_keys($codes, 409)), "Iterasi {$iteration}: tepat satu checkout harus 409.");
            $this->assertSame(0, count(array_keys($codes, 500)), "Iterasi {$iteration}: tidak boleh ada 500.");
            $this->assertSame(0, (int) Product::find(4)->stock, "Iterasi {$iteration}: stok P4 harus 0.");

            if ($codes[1] === 201) {
                $this->assertSame(409, $codes[0], "Iterasi {$iteration}: POS harus gagal total bila online menang.");
                $this->assertSame(0, Sale::where('channel', 'pos')->count(), "Iterasi {$iteration}: tidak boleh ada sale POS parsial.");
                $this->assertSame(1, Sale::where('channel', 'online')->count(), "Iterasi {$iteration}: online harus menang.");

                foreach ([1, 2, 3, 5] as $productId) {
                    $this->assertSame(10, (int) Product::find($productId)->stock, "Iterasi {$iteration}: P{$productId} harus utuh.");
                }
            } else {
                $this->assertSame(201, $codes[0], "Iterasi {$iteration}: POS harus menang.");
                $this->assertSame(409, $codes[1], "Iterasi {$iteration}: online harus 409.");
                $this->assertSame(1, Sale::where('channel', 'pos')->count(), "Iterasi {$iteration}: sale POS harus ada.");
                $this->assertSame(0, Sale::where('channel', 'online')->count(), "Iterasi {$iteration}: sale online tidak boleh ada.");

                foreach ([1, 2, 3, 5] as $productId) {
                    $this->assertSame(9, (int) Product::find($productId)->stock, "Iterasi {$iteration}: P{$productId} harus berkurang 1.");
                }
            }

            $this->assertInvariantsClean();
        }
    }

    public function test_stock_in_and_checkout_on_same_product_never_negative_and_ledger_clean(): void
    {
        for ($iteration = 1; $iteration <= 5; $iteration++) {
            $this->resetScenario();

            $outputs = $this->runWorkers([
                $this->workerCommand([['product_id' => 4, 'quantity' => 1]], 'pos', 'kasir@siven.com'),
                $this->workerCommand(
                    [['product_id' => 4, 'quantity' => 1]],
                    'pos',
                    'admin@siven.com',
                    'stock-in',
                    5,
                ),
            ]);

            $codes = array_map(fn (string $output): int => $this->resultCode($output), $outputs);

            $this->assertSame(201, $codes[0], "Iterasi {$iteration}: checkout harus sukses.");
            $this->assertSame(200, $codes[1], "Iterasi {$iteration}: stock-in harus sukses.");
            $this->assertSame(5, (int) Product::find(4)->stock, "Iterasi {$iteration}: stok akhir P4 harus 5.");
            $this->assertSame(1, Sale::where('channel', 'pos')->count(), "Iterasi {$iteration}: checkout harus membuat satu sale.");
            $this->assertSame(1, DB::table('stock_movements')
                ->where('product_id', 4)
                ->where('type', 'restock')
                ->where('quantity_change', 5)
                ->count(), "Iterasi {$iteration}: mutasi stok masuk +5 harus ada.");
            $this->assertSame(1, DB::table('stock_movements')
                ->where('product_id', 4)
                ->where('type', 'sale')
                ->where('quantity_change', -1)
                ->count(), "Iterasi {$iteration}: mutasi penjualan -1 harus ada.");

            $this->assertInvariantsClean();
        }
    }

    public function test_cashier_cannot_create_online_order(): void
    {
        $cashier = User::factory()->create();
        $product = Product::factory()->withStock(5, $cashier)->create(['is_active' => true]);

        Sanctum::actingAs($cashier);

        $this->postJson('/api/v1/online-orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertForbidden();

        $this->assertDatabaseCount('sales', 0);
    }

    private function resetScenario(): void
    {
        $this->artisan('migrate:fresh', ['--seed' => true, '--force' => true])->assertExitCode(0);
        $this->resetStocks();
    }

    private function resetStocks(): void
    {
        $admin = User::where('email', 'admin@siven.com')->firstOrFail();

        foreach (range(1, 5) as $productId) {
            $product = Product::findOrFail($productId);
            $target = $productId === 4 ? 1 : 10;

            if ((int) $product->stock !== $target) {
                app(StockService::class)->adjust(
                    $product,
                    $target - (int) $product->stock,
                    $admin,
                    'T-24 reset',
                );
            }
        }
    }

    /**
     * @param  list<array{product_id: int, quantity: int}>  $items
     * @return list<string>
     */
    private function workerCommand(
        array $items,
        string $channel,
        string $email,
        string $operation = 'checkout',
        int $adjust = 0,
    ): array {
        return [
            PHP_BINARY,
            base_path('artisan'),
            'concurrency:worker',
            '--database=koperasi_test',
            '--implementation=final',
            '--items='.json_encode($items),
            '--channel='.$channel,
            '--user-email='.$email,
            '--operation='.$operation,
            '--adjust='.$adjust,
        ];
    }

    /**
     * @param  list<list<string>>  $commands
     * @return list<string>
     */
    private function runWorkers(array $commands): array
    {
        $results = Process::pool(function ($pool) use ($commands): void {
            foreach ($commands as $command) {
                $pool->command($command);
            }
        })->run();

        $outputs = [];

        foreach ($results as $process) {
            $outputs[] = $process->output();
        }

        return $outputs;
    }

    private function resultCode(string $output): int
    {
        $this->assertMatchesRegularExpression(
            '/RESULT (\d{3})/',
            $output,
            'Output worker tidak valid: '.$output,
        );

        return (int) preg_match('/RESULT (\d{3})/', $output, $matches) === 1
            ? (int) $matches[1]
            : 0;
    }
}
