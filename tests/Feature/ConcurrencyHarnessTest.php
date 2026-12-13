<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\ChecksInvariants;
use Tests\TestCase;

class ConcurrencyHarnessTest extends TestCase
{
    use ChecksInvariants;

    public function test_harness_accepts_final_and_rejects_naive(): void
    {
        try {
            DB::statement('CREATE DATABASE IF NOT EXISTS koperasi_test');
        } catch (\Throwable $e) {
            $this->markTestSkipped('Database koperasi_test tidak dapat dibuat: '.$e->getMessage());
        }

        $this->artisan('concurrency:run', ['--both' => true])->assertExitCode(0);

        // Jalankan final terakhir: state yang diperiksa harus dari implementasi final,
        // bukan sisa demo naif yang memang tidak all-or-nothing.
        $this->artisan('concurrency:run', ['--implementation' => 'final'])->assertExitCode(0);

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
