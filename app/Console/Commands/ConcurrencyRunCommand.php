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
        {--both : jalankan final dan naive}';

    protected $description = 'Jalankan harness konkurensi pada database uji dan bandingkan final vs naif.';

    public function handle(): int
    {
        $database = (string) $this->option('database');

        if ($database !== 'koperasi_test') {
            $this->error('Menolak menjalankan di database bukan uji: '.$database);

            return 1;
        }

        $this->useDatabase($database);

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
}
