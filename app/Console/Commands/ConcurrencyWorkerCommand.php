<?php

namespace App\Console\Commands;

use App\Exceptions\CheckoutRejectedException;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\NaiveCheckoutService;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ConcurrencyWorkerCommand extends Command
{
    protected $signature = 'concurrency:worker
        {--database=koperasi_test : database uji}
        {--implementation=final : final|naive}
        {--items=[] : JSON array of {product_id,quantity}}
        {--cashier-email=kasir@siven.com : kasir yang melakukan checkout}
        {--channel=pos : pos|online}
        {--user-email= : email user (default: kasir email)}
        {--operation=checkout : checkout|stock-in}
        {--adjust=0 : kuantitas untuk stock-in}';

    protected $description = 'Proses satu checkout untuk harness konkurensi.';

    public function handle(): int
    {
        $database = (string) $this->option('database');
        $implementation = (string) $this->option('implementation');
        $items = json_decode((string) $this->option('items'), true);
        $channel = (string) $this->option('channel');
        $operation = (string) $this->option('operation');

        if (! is_array($items) || $items === []) {
            $this->line('RESULT 500');

            return 2;
        }

        config(['database.connections.mysql.database' => $database]);
        DB::purge('mysql');

        $userEmail = (string) $this->option('user-email');
        $user = User::where('email', $userEmail !== '' ? $userEmail : (string) $this->option('cashier-email'))->firstOrFail();

        if ($operation === 'stock-in') {
            $productId = (int) $items[0]['product_id'];
            $quantity = (int) $this->option('adjust');

            try {
                app(StockService::class)->stockIn(
                    Product::findOrFail($productId),
                    $quantity,
                    $user,
                    'stok masuk',
                );

                $this->line('RESULT 200');

                return 0;
            } catch (Throwable $e) {
                $this->line('RESULT 500: '.strtok($e->getMessage(), "\n"));

                return 2;
            }
        }

        if ($operation !== 'checkout' || ! in_array($channel, ['pos', 'online'], true)) {
            $this->line('RESULT 500: operasi/channel tidak valid');

            return 2;
        }

        $service = $implementation === 'naive'
            ? app(NaiveCheckoutService::class)
            : app(CheckoutService::class);

        try {
            $service->checkout($items, $user, $channel);

            $this->line('RESULT 201');

            return 0;
        } catch (CheckoutRejectedException) {
            $this->line('RESULT 409');

            return 0;
        } catch (Throwable $e) {
            $this->line('RESULT 500: '.strtok($e->getMessage(), "\n"));

            return 2;
        }
    }
}
