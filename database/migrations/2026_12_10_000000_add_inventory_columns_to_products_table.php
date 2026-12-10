<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku', 50)->nullable()->after('id');
            }
            if (! Schema::hasColumn('products', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('stock');
            }
        });

        $this->backfillSkus();

        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 50)->nullable(false)->change();
            $table->unique('sku');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'name'], 'idx_products_active_name');
        });

        // Add price check constraint
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_price CHECK (price >= 0)');
        }
    }

    /**
     * Fill SKU for rows that existed before the column was introduced.
     */
    private function backfillSkus(): void
    {
        DB::table('products')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    if ($row->sku !== null && $row->sku !== '') {
                        continue;
                    }

                    $sku = 'SKU-'.str_pad((string) $row->id, 6, '0', STR_PAD_LEFT);

                    DB::table('products')->where('id', $row->id)->update(['sku' => $sku]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE products DROP CONSTRAINT chk_products_price');
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_active_name');

            if (Schema::hasColumn('products', 'is_active')) {
                $table->dropColumn('is_active');
            }
            if (Schema::hasColumn('products', 'sku')) {
                $table->dropUnique(['sku']);
                $table->dropColumn('sku');
            }
        });
    }
};
