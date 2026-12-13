<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\Feature\Concerns\ChecksInvariants;
use Tests\TestCase;

class ConcurrencyDeadlockTest extends TestCase
{
    use ChecksInvariants;

    public function test_200_pairs_opposite_orders_have_no_500_and_clean_invariants(): void
    {
        try {
            DB::statement('CREATE DATABASE IF NOT EXISTS koperasi_test');
        } catch (\Throwable $e) {
            $this->markTestSkipped('Database koperasi_test tidak dapat dibuat: '.$e->getMessage());
        }

        $process = Process::timeout(300)->run([
            PHP_BINARY,
            'artisan',
            'concurrency:run',
            '--deadlock',
            '--iterations=200',
        ]);

        $this->assertSame(0, $process->exitCode(), $process->errorOutput().$process->output());

        $output = $process->output();

        foreach (['pairs=200', 'ok=400', 'rejected=0', '500=0', 'new_zero=400', 'invariants=0', 'sales=400', 'items=800'] as $needle) {
            $this->assertStringContainsString($needle, $output);
        }

        $this->assertSame(400, Sale::count());
        $this->assertSame(800, SaleItem::count());
        $this->assertInvariantsClean();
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
}
