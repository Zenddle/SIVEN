<?php

namespace App\Console\Commands;

use App\Exceptions\CheckoutRejectedException;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\NaiveCheckoutService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ConcurrencyWorkerCommand extends Command
{
    protected $signature = 'concurrency:worker
        {--database=koperasi_test : database uji}
        {--implementation=final : final|naive}
        {--items=[] : JSON array of {product_id,quantity}}
        {--cashier-email=kasir@siven.com : kasir yang melakukan checkout}';

    protected $description = 'Proses satu checkout untuk harness konkurensi.';

    public function handle(): int
    {
        $database = (string) $this->option('database');
        $implementation = (string) $this->option('implementation');
        $items = json_decode((string) $this->option('items'), true);

        if (! is_array($items)) {
            $this->line('RESULT 500');

            return 2;
        }

        config(['database.connections.mysql.database' => $database]);
        DB::purge('mysql');

        $cashier = User::where('email', (string) $this->option('cashier-email'))->firstOrFail();

        $service = $implementation === 'naive'
            ? app(NaiveCheckoutService::class)
            : app(CheckoutService::class);

        try {
            $service->checkout($items, $cashier, 'pos');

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
