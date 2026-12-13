<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Console\Command;

class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset
        {--stock=1 : stok absolut untuk produk demo SKU-004 (Pensil 2B)}';

    protected $description = 'Reset database demo (migrate:fresh --seed) dan set stok SKU-004 untuk skenario demo.';

    public function handle(): int
    {
        $database = (string) config('database.connections.mysql.database');

        if ($database === 'koperasi_test') {
            $this->error('Command ini tidak boleh memakai database koperasi_test.');

            return 1;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);

        $admin = User::where('email', 'admin@siven.com')->firstOrFail();
        $product = Product::where('sku', 'SKU-004')->firstOrFail();
        $target = max(0, (int) $this->option('stock'));
        $delta = $target - (int) $product->stock;

        if ($delta !== 0) {
            app(StockService::class)->adjust($product, $delta, $admin, 'Reset demo');
        }

        $this->line("Database '{$database}' siap untuk demo.");
        $this->line("SKU-004 ({$product->name}) stok: ".Product::where('sku', 'SKU-004')->value('stock'));

        return 0;
    }
}
