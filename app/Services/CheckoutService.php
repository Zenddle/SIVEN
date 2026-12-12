<?php

namespace App\Services;

use App\Exceptions\CheckoutRejectedException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * Check out a cart atomically, decrement stock, and write the sale and
     * its ledger movements. All failures throw before any commit.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     *
     * @throws CheckoutRejectedException When one or more items cannot be fulfilled
     */
    public function checkout(array $items, User $actor, string $channel): Sale
    {
        DB::statement('SET SESSION innodb_lock_wait_timeout = '.(int) config('koperasi.lock_wait_timeout', 5));
        $lines = $this->normalize($items);

        return DB::transaction(function () use ($lines, $actor, $channel): Sale {
            $products = Product::query()
                ->whereIn('id', array_keys($lines))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $problems = [];

            foreach ($lines as $productId => $quantity) {
                $product = $products->get($productId);

                if ($product === null) {
                    $problems[] = $this->problem($productId, '', $quantity, 0, 'PRODUCT_NOT_FOUND');

                    continue;
                }

                if (! $product->is_active) {
                    $problems[] = $this->problem($productId, $product->name, $quantity, (int) $product->stock, 'PRODUCT_INACTIVE');

                    continue;
                }

                if ((int) $product->stock < $quantity) {
                    $problems[] = $this->problem($productId, $product->name, $quantity, (int) $product->stock, 'INSUFFICIENT_STOCK');
                }
            }

            if ($problems !== []) {
                throw new CheckoutRejectedException($problems);
            }

            $total = '0.00';

            foreach ($lines as $productId => $quantity) {
                $product = $products->get($productId);
                $total = Money::add($total, Money::mul($product->price, (string) $quantity));
            }

            $sale = Sale::create([
                'user_id' => $actor->id,
                'channel' => $channel,
                'total_amount' => $total,
                'invoice_no' => null,
            ]);

            $sale->invoice_no = 'INV-'.now()->format('Ymd').'-'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT);
            $sale->save();

            foreach ($lines as $productId => $quantity) {
                $product = $products->get($productId);

                $affected = Product::query()
                    ->whereKey($productId)
                    ->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity);

                if ($affected !== 1) {
                    throw new CheckoutRejectedException([
                        $this->problem($productId, $product->name, $quantity, (int) $product->stock, 'INSUFFICIENT_STOCK'),
                    ]);
                }

                $stockAfter = (int) $product->stock - $quantity;

                $sale->items()->create([
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'subtotal' => Money::mul($product->price, (string) $quantity),
                ]);

                $this->stockService->recordSaleMovement($product, $quantity, $stockAfter, $sale->id, $actor);

                $this->afterSaleLine($sale, $product, $quantity);
            }

            return $sale->load('items.product');
        }, config('koperasi.deadlock_retries', 3));
    }

    /**
     * Extension point for fault-injection tests (TC-05). The default is a no-op;
     * a test subclass can throw after a given number of persisted lines, which
     * proves the surrounding DB transaction rolls everything back.
     */
    protected function afterSaleLine(Sale $sale, Product $product, int $quantity): void
    {
        //
    }

    /**
     * Merge duplicate lines and lock/update in product-id order.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     * @return array<int, int>
     */
    private function normalize(array $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];

            $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
        }

        ksort($quantities);

        if ($quantities === []) {
            throw ValidationException::withMessages(['items' => 'Keranjang tidak boleh kosong.']);
        }

        foreach ($quantities as $quantity) {
            if ($quantity > (int) config('koperasi.max_qty_per_line')) {
                throw ValidationException::withMessages([
                    'items' => 'Total kuantitas per produk melebihi batas.',
                ]);
            }
        }

        return $quantities;
    }

    /**
     * @return array{product_id: int, name: string, reason: string, requested: int, available: int}
     */
    private function problem(int $productId, string $name, int $requested, int $available, string $reason): array
    {
        return [
            'product_id' => $productId,
            'name' => $name,
            'reason' => $reason,
            'requested' => $requested,
            'available' => $available,
        ];
    }
}
