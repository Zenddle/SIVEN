<?php

namespace App\Console\Commands;

use Database\Seeders\LargeDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PerfSeedCommand extends Command
{
    protected $signature = 'perf:seed
        {--database=koperasi_perf : database perf (harus berakhiran _perf)}';

    protected $description = 'Isi database uji performa dengan seeder besar (>=10.000 baris).';

    public function handle(): int
    {
        $database = (string) $this->option('database');

        if (! str_ends_with($database, '_perf')) {
            $this->error('Database perf harus berakhiran _perf: '.$database);

            return 1;
        }

        $current = (string) config('database.connections.mysql.database');

        if ($current !== $database) {
            DB::statement('CREATE DATABASE IF NOT EXISTS `'.$database.'`');
            config(['database.connections.mysql.database' => $database]);
            DB::purge('mysql');
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--class' => LargeDataSeeder::class, '--force' => true]);

        $this->line('products: '.DB::table('products')->count());
        $this->line('sales: '.DB::table('sales')->count());
        $this->line('sale_items: '.DB::table('sale_items')->count());
        $this->line('stock_movements: '.DB::table('stock_movements')->count());

        DB::statement('ANALYZE TABLE products, sales, sale_items, stock_movements');

        return 0;
    }
}
