<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rename the legacy transaction tables to the sales domain and add the
     * stock ledger required by BR-06 and ARCHITECTURE §4.3.
     */
    public function up(): void
    {
        if (Schema::hasTable('transactions') && ! Schema::hasTable('sales')) {
            Schema::rename('transactions', 'sales');
        }

        if (Schema::hasTable('transaction_items') && ! Schema::hasTable('sale_items')) {
            Schema::rename('transaction_items', 'sale_items');
        }

        if (Schema::hasColumn('sales', 'status')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (! $this->indexExists('sales', 'idx_sales_created')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->index('created_at', 'idx_sales_created');
            });
        }

        if (Schema::hasColumn('sale_items', 'transaction_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->renameColumn('transaction_id', 'sale_id');
            });
        }

        if (! Schema::hasColumn('sale_items', 'unit_price')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->decimal('unit_price', 18, 2)->after('product_id')->nullable();
            });
        }

        DB::table('sale_items')
            ->whereNull('unit_price')
            ->update(['unit_price' => DB::raw('ROUND(subtotal / NULLIF(quantity, 0), 2)')]);

        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('unit_price', 18, 2)->nullable(false)->change();
            $table->index('product_id', 'idx_sale_items_product');
        });

        $subtotalViolations = DB::table('sale_items')
            ->whereRaw('subtotal <> ROUND(quantity * unit_price, 2)')
            ->exists();

        if (! $subtotalViolations) {
            DB::statement('ALTER TABLE sale_items ADD CONSTRAINT chk_si_subtotal CHECK (subtotal = quantity * unit_price)');
        }

        DB::statement('ALTER TABLE sale_items ADD CONSTRAINT chk_si_qty CHECK (quantity > 0)');

        if (! $this->constraintExists('sales', 'chk_sales_total')) {
            DB::statement('ALTER TABLE sales ADD CONSTRAINT chk_sales_total CHECK (total_amount >= 0)');
        }

        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->restrictOnDelete();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->restrictOnDelete();
                $table->enum('type', ['initial', 'restock', 'sale', 'adjustment']);
                $table->integer('quantity_change');
                $table->integer('stock_after');
                $table->string('note', 255)->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamp('created_at')->nullable();

                $table->index(['product_id', 'created_at', 'id'], 'idx_sm_product_created');
                $table->index('sale_id', 'idx_sm_sale');
            });
        }

        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT chk_sm_change CHECK (quantity_change <> 0)');
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT chk_sm_after CHECK (stock_after >= 0)');
        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT chk_sm_sale_ref CHECK ((type = 'sale' AND sale_id IS NOT NULL) OR (type <> 'sale' AND sale_id IS NULL))");
        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT chk_sm_sign CHECK ((type = 'sale' AND quantity_change < 0) OR (type IN ('initial', 'restock') AND quantity_change > 0) OR type = 'adjustment')");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE stock_movements DROP CHECK chk_sm_sign');
        DB::statement('ALTER TABLE stock_movements DROP CHECK chk_sm_sale_ref');
        DB::statement('ALTER TABLE stock_movements DROP CHECK chk_sm_after');
        DB::statement('ALTER TABLE stock_movements DROP CHECK chk_sm_change');
        Schema::dropIfExists('stock_movements');

        DB::statement('ALTER TABLE sale_items DROP CHECK chk_si_subtotal');
        DB::statement('ALTER TABLE sale_items DROP CHECK chk_si_qty');

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex('idx_sale_items_product');
            $table->dropColumn('unit_price');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->renameColumn('sale_id', 'transaction_id');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_created');
            $table->enum('status', ['SUCCESS', 'FAILED', 'ROLLED_BACK'])->default('SUCCESS');
        });

        if (Schema::hasTable('sale_items') && Schema::hasTable('sales')) {
            Schema::rename('sale_items', 'transaction_items');
            Schema::rename('sales', 'transactions');
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $rows = DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = '.$this->quote($index));

        return $rows !== [];
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        $rows = DB::select('SHOW CREATE TABLE '.$table);
        $sql = (string) ($rows[0]->Create_table ?? '');

        return str_contains($sql, $constraint);
    }

    private function quote(string $value): string
    {
        return "'".str_replace("'", "''", $value)."'";
    }
};
