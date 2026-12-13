<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class ConcurrencyDeadlockTest extends TestCase
{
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
        $this->assertSame(0, $this->invariantsClean());
    }

    private function invariantsClean(): int
    {
        $queries = [
            'SELECT id, stock FROM products WHERE stock < 0',
            'SELECT p.id, p.stock, COALESCE(SUM(m.quantity_change), 0) AS ledger FROM products p LEFT JOIN stock_movements m ON m.product_id = p.id GROUP BY p.id, p.stock HAVING p.stock <> ledger',
            'SELECT s.id, s.total_amount, COALESCE(SUM(i.subtotal), 0) AS items_total FROM sales s LEFT JOIN sale_items i ON i.sale_id = s.id GROUP BY s.id, s.total_amount HAVING items_total <> s.total_amount',
            "SELECT i.id FROM sale_items i LEFT JOIN stock_movements m ON m.sale_id = i.sale_id AND m.product_id = i.product_id AND m.type = 'sale' WHERE m.id IS NULL OR m.quantity_change <> -i.quantity",
            'SELECT s.id FROM sales s LEFT JOIN sale_items i ON i.sale_id = s.id WHERE i.id IS NULL',
        ];

        $violations = 0;

        foreach ($queries as $sql) {
            $violations += count(DB::select($sql));
        }

        return $violations;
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
