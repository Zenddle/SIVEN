<?php

namespace App\Services;

use App\Exceptions\StockLimitExceededException;
use App\Exceptions\StockWouldBeNegativeException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    public function stockIn(Product $product, int $quantity, User $actor, ?string $note = null): Product
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        return DB::transaction(function () use ($product, $quantity, $actor, $note): Product {
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $stockAfter = (int) $locked->stock + $quantity;

            if ($stockAfter > (int) config('koperasi.max_stock')) {
                throw new StockLimitExceededException(
                    (int) $locked->id,
                    $stockAfter,
                    (int) config('koperasi.max_stock'),
                    (int) $locked->stock,
                    $quantity,
                );
            }

            $locked->forceFill(['stock' => $stockAfter])->save();

            $this->recordMovement($locked, $quantity, $stockAfter, null, 'restock', $actor, $note);

            return $locked->refresh();
        });
    }

    public function adjust(Product $product, int $delta, User $actor, string $note): Product
    {
        if ($delta === 0) {
            throw new InvalidArgumentException('Delta cannot be zero.');
        }

        return DB::transaction(function () use ($product, $delta, $actor, $note): Product {
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $stockAfter = (int) $locked->stock + $delta;

            if ($stockAfter < 0) {
                throw new StockWouldBeNegativeException($locked->id, $delta, (int) $locked->stock);
            }

            if ($stockAfter > (int) config('koperasi.max_stock')) {
                throw new StockLimitExceededException(
                    (int) $locked->id,
                    $stockAfter,
                    (int) config('koperasi.max_stock'),
                    (int) $locked->stock,
                    $delta,
                );
            }

            $locked->forceFill(['stock' => $stockAfter])->save();

            $this->recordMovement($locked, $delta, $stockAfter, null, 'adjustment', $actor, $note);

            return $locked->refresh();
        });
    }

    public function recordInitial(Product $product, int $quantity, User $actor, string $note = 'Stok awal'): void
    {
        if ($quantity <= 0) {
            return;
        }

        DB::transaction(function () use ($product, $quantity, $actor, $note): void {
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $stockAfter = (int) $locked->stock + $quantity;

            if ($stockAfter > (int) config('koperasi.max_stock')) {
                throw new StockLimitExceededException(
                    (int) $locked->id,
                    $stockAfter,
                    (int) config('koperasi.max_stock'),
                    (int) $locked->stock,
                    $quantity,
                );
            }

            $locked->forceFill(['stock' => $stockAfter])->save();

            $this->recordMovement($locked, $quantity, $stockAfter, null, 'initial', $actor, $note);
        });
    }

    public function recordSaleMovement(
        Product $product,
        int $quantity,
        int $stockAfter,
        int $saleId,
        User $actor,
    ): void {
        StockMovement::create([
            'product_id' => $product->id,
            'sale_id' => $saleId,
            'type' => 'sale',
            'quantity_change' => -$quantity,
            'stock_after' => $stockAfter,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * @param  'initial'|'restock'|'adjustment'  $type
     */
    private function recordMovement(
        Product $product,
        int $quantityChange,
        int $stockAfter,
        ?int $saleId,
        string $type,
        User $actor,
        ?string $note,
    ): void {
        StockMovement::create([
            'product_id' => $product->id,
            'sale_id' => $saleId,
            'type' => $type,
            'quantity_change' => $quantityChange,
            'stock_after' => $stockAfter,
            'note' => $note,
            'created_by' => $actor->id,
        ]);
    }
}
