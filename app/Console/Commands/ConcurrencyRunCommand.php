<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

class ConcurrencyRunCommand extends Command
{
    protected $signature = 'concurrency:run
        {--implementation=final : final|naive}
        {--requests=20 : jumlah request paralel}
        {--stock=5 : stok produk untuk skenario kontensi}
        {--database=koperasi_test : database uji (harus berakhiran _test)}
        {--both : jalankan final dan naif}
        {--deadlock : jalankan uji deadlock 200 pasangan}
        {--iterations=200 : jumlah pasangan untuk mode deadlock}';

    protected $description = 'Jalankan harness konkurensi pada database uji dan bandingkan final vs naif.';

    public function handle(): int
    {
        $database = (string) $this->option('database');

        if ($database !== 'koperasi_test') {
            $this->error('Menolak menjalankan di database bukan uji: '.$database);

            return 1;
        }

        $this->useDatabase($database);

        if ($this->option('deadlock')) {
            $iterations = (int) $this->option('iterations');
            $this->resetDatabase();
            $result = $this->runDeadlock($iterations);
            $this->reportDeadlock($result, $iterations);

            return $this->deadlockMatches($result, $iterations) ? 0 : 1;
        }

        $implementations = $this->option('both')
            ? ['final', 'naive']
            : [(string) $this->option('implementation')];

        $summary = [];

        foreach ($implementations as $implementation) {
            $this->line('');
            $this->line("=== {$implementation} ===");

            $this->resetDatabase();

            $contention = $this->runContention($implementation);
            $this->reportContention($contention);

            $this->resetDatabase();

            $atomicity = $this->runAtomicity($implementation);
            $this->reportAtomicity($atomicity);

            $summary[$implementation] = [
                'contention' => $contention,
                'atomicity' => $atomicity,
            ];
        }

        $this->line('');
        $this->line('=== Ringkasan ===');

        foreach ($summary as $implementation => $result) {
            $this->line(
                "{$implementation}: contention 201={$result['contention']['ok']} "
                ."409={$result['contention']['rejected']} 500={$result['contention']['error']} "
                ."stock={$result['contention']['stock']} sales={$result['contention']['sales']} "
                ."items={$result['contention']['items']} | "
                ."atomicity 409={$result['atomicity']['rejected']} stock={$result['atomicity']['stock_p1']} "
                ."sales={$result['atomicity']['sales']} items={$result['atomicity']['items']}"
            );
        }

        $final = $summary['final'] ?? null;
        $naive = $summary['naive'] ?? null;

        if ($final === null || $naive === null) {
            $this->line('Jalankan dengan --both untuk bukti final vs naif.');

            return 0;
        }

        $finalOk = $this->contentionMatches($final['contention'], (int) $this->option('requests'), (int) $this->option('stock'))
            && $this->atomicityFinalMatches($final['atomicity']);

        $naiveWrong = ! $this->atomicityFinalMatches($naive['atomicity']);

        if ($finalOk && $naiveWrong) {
            $this->info('HARNESS VALID: final benar dan naif gagal all-or-nothing.');

            return 0;
        }

        $this->error('HARNESS TIDAK VALID: final harus benar dan naif harus gagal all-or-nothing.');

        return 1;
    }

    private function useDatabase(string $database): void
    {
        config(['database.connections.mysql.database' => $database]);
        DB::purge('mysql');
    }

    private function resetDatabase(): void
    {
        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    }

    /**
     * @return array{ok:int, rejected:int, error:int, stock:int, sales:int, items:int}
     */
    private function runContention(string $implementation): array
    {
        $admin = User::where('email', 'admin@siven.com')->firstOrFail();
        $product = Product::findOrFail(1);
        $target = (int) $this->option('stock');

        if ((int) $product->stock !== $target) {
            app(StockService::class)->adjust(
                $product,
                $target - (int) $product->stock,
                $admin,
                'concurrency harness reset',
            );
        }

        $counts = [201 => 0, 409 => 0, 500 => 0];

        $results = Process::pool(function (Pool $pool) use ($implementation): void {
            for ($index = 0; $index < (int) $this->option('requests'); $index++) {
                $pool->command([
                    PHP_BINARY,
                    base_path('artisan'),
                    'concurrency:worker',
                    '--database=koperasi_test',
                    '--implementation='.$implementation,
                    '--items='.json_encode([['product_id' => 1, 'quantity' => 1]]),
                    '--cashier-email=kasir@siven.com',
                ]);
            }
        })->run();

        foreach ($results as $process) {
            $output = $process->output();

            if (preg_match('/RESULT (\d{3})/', $output, $matches) === 1) {
                $code = (int) $matches[1];
                $counts[$code] = ($counts[$code] ?? 0) + 1;

                continue;
            }

            $counts[500]++;
        }

        return [
            'ok' => $counts[201] ?? 0,
            'rejected' => $counts[409] ?? 0,
            'error' => $counts[500] ?? 0,
            'stock' => (int) Product::find(1)->stock,
            'sales' => Sale::count(),
            'items' => SaleItem::count(),
        ];
    }

    /**
     * @return array{rejected:int, stock_p1:int, sales:int, items:int}
     */
    private function runAtomicity(string $implementation): array
    {
        $admin = User::where('email', 'admin@siven.com')->firstOrFail();
        $productOne = Product::findOrFail(1);
        $productTwo = Product::findOrFail(2);

        foreach ([1 => 10, 2 => 0] as $id => $target) {
            $product = Product::findOrFail($id);

            if ((int) $product->stock !== $target) {
                app(StockService::class)->adjust(
                    $product,
                    $target - (int) $product->stock,
                    $admin,
                    'concurrency harness reset',
                );
            }
        }

        $payload = json_encode([
            ['product_id' => 1, 'quantity' => 1],
            ['product_id' => 2, 'quantity' => 1],
        ]);

        $results = Process::pool(function (Pool $pool) use ($implementation, $payload): void {
            $pool->command([
                PHP_BINARY,
                base_path('artisan'),
                'concurrency:worker',
                '--database=koperasi_test',
                '--implementation='.$implementation,
                '--items='.$payload,
                '--cashier-email=kasir@siven.com',
            ]);
        })->run();

        $process = $results->collect()->first();
        $output = $process?->output() ?? '';
        $rejected = 0;

        if (preg_match('/RESULT (\d{3})/', $output, $matches) === 1) {
            $rejected = (int) $matches[1] === 409 ? 1 : 0;
        } else {
            $this->error('Worker tidak menghasilkan RESULT: '.$output);
        }

        return [
            'rejected' => $rejected,
            'stock_p1' => (int) Product::find(1)->stock,
            'sales' => Sale::count(),
            'items' => SaleItem::count(),
        ];
    }

    private function reportContention(array $result): void
    {
        $this->line(sprintf(
            'contention: 201=%d 409=%d 500=%d stock=%d sales=%d items=%d',
            $result['ok'],
            $result['rejected'],
            $result['error'],
            $result['stock'],
            $result['sales'],
            $result['items'],
        ));
    }

    private function reportAtomicity(array $result): void
    {
        $this->line(sprintf(
            'atomicity: 409=%d stock_p1=%d sales=%d items=%d',
            $result['rejected'],
            $result['stock_p1'],
            $result['sales'],
            $result['items'],
        ));
    }

    private function contentionMatches(array $result, int $requests, int $stock): bool
    {
        $expectedOk = min($requests, $stock);

        return $result['ok'] === $expectedOk
            && $result['rejected'] === $requests - $expectedOk
            && $result['error'] === 0
            && $result['stock'] === 0
            && $result['sales'] === $expectedOk
            && $result['items'] === $expectedOk;
    }

    private function atomicityFinalMatches(array $result): bool
    {
        return $result['rejected'] === 1
            && $result['stock_p1'] === 10
            && $result['sales'] === 0
            && $result['items'] === 0;
    }

    /**
     * @return array{ok:int, rejected:int, error:int, stock1:int, stock2:int, sales:int, items:int, new_zero:int, invariants:int}
     */
    private function runDeadlock(int $iterations): array
    {
        $admin = User::where('email', 'admin@siven.com')->firstOrFail();
        $firstProductId = (int) Product::max('id') + 1;

        foreach (range(1, 400) as $index) {
            Product::factory()->withStock(2, $admin)->create(['is_active' => true]);
        }

        $pairs = [];

        for ($index = 0; $index < $iterations; $index++) {
            $first = $firstProductId + ($index * 2);
            $second = $first + 1;
            $pairs[] = [
                $this->workerCommand([
                    ['product_id' => $first, 'quantity' => 1],
                    ['product_id' => $second, 'quantity' => 1],
                ]),
                $this->workerCommand([
                    ['product_id' => $second, 'quantity' => 1],
                    ['product_id' => $first, 'quantity' => 1],
                ]),
            ];
        }

        $results = collect();

        foreach (array_chunk($pairs, 50) as $batchPairs) {
            $batchResults = Process::pool(function (Pool $pool) use ($batchPairs): void {
                foreach ($batchPairs as $pair) {
                    $pool->command($pair[0]);
                    $pool->command($pair[1]);
                }
            })->run();

            $results = $results->merge($batchResults);
        }

        $counts = [201 => 0, 409 => 0, 500 => 0];

        foreach ($results as $process) {
            if (preg_match('/RESULT (\d{3})/', $process->output(), $matches) === 1) {
                $code = (int) $matches[1];
                $counts[$code] = ($counts[$code] ?? 0) + 1;

                continue;
            }

            $counts[500]++;
        }

        return [
            'ok' => $counts[201] ?? 0,
            'rejected' => $counts[409] ?? 0,
            'error' => $counts[500] ?? 0,
            'stock1' => (int) Product::find(1)->stock,
            'stock2' => (int) Product::find(2)->stock,
            'sales' => Sale::count(),
            'items' => SaleItem::count(),
            'new_zero' => Product::whereBetween('id', [$firstProductId, $firstProductId + 399])->where('stock', 0)->count(),
            'invariants' => $this->invariantsClean(),
        ];
    }

    private function workerCommand(array $items): array
    {
        return [
            PHP_BINARY,
            base_path('artisan'),
            'concurrency:worker',
            '--database=koperasi_test',
            '--implementation=final',
            '--items='.json_encode($items),
            '--cashier-email=kasir@siven.com',
        ];
    }

    private function reportDeadlock(array $result, int $iterations): void
    {
        $this->line(sprintf(
            'deadlock: pairs=%d ok=%d rejected=%d 500=%d stock1=%d stock2=%d sales=%d items=%d new_zero=%d invariants=%d',
            $iterations,
            $result['ok'],
            $result['rejected'],
            $result['error'],
            $result['stock1'],
            $result['stock2'],
            $result['sales'],
            $result['items'],
            $result['new_zero'],
            $result['invariants'],
        ));
    }

    private function deadlockMatches(array $result, int $iterations): bool
    {
        return $result['ok'] === $iterations * 2
            && $result['rejected'] === 0
            && $result['error'] === 0
            && $result['invariants'] === 0
            && $result['new_zero'] === $iterations * 2
            && $result['stock1'] > 0
            && $result['stock2'] > 0;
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
}
