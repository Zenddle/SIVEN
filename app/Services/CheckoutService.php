<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckoutService
{
    /**
     * Process a multi-item checkout as one all-or-nothing database transaction.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     *
     * @throws InsufficientStockException
     * @throws ModelNotFoundException
     */
    public function checkout(array $items): Transaction
    {
        try {
            return DB::transaction(function () use ($items): Transaction {
                $quantities = $this->normalizeQuantities($items);

                $products = Product::query()
                    ->whereIn('id', array_keys($quantities))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $this->assertStockIsAvailable($quantities, $products);

                $totalCents = 0;
                $lineItems = [];

                foreach ($quantities as $productId => $quantity) {
                    $product = $products->get($productId);

                    $affectedRows = Product::query()
                        ->whereKey($productId)
                        ->where('stock', '>=', $quantity)
                        ->decrement('stock', $quantity);

                    if ($affectedRows !== 1) {
                        throw new InsufficientStockException(
                            productId: $product->id,
                            productName: $product->name,
                            requestedQuantity: $quantity,
                            availableStock: (int) $product->stock,
                        );
                    }

                    $subtotalCents = $this->priceToCents($product->price) * $quantity;
                    $totalCents += $subtotalCents;

                    $lineItems[] = [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'subtotal' => $this->centsToAmount($subtotalCents),
                    ];
                }

                $transaction = Transaction::query()->create([
                    'total_amount' => $this->centsToAmount($totalCents),
                    'status' => TransactionStatus::Success,
                ]);

                $transaction->items()->createMany($lineItems);

                return $transaction->load('items.product');
            }, attempts: 3);
        } catch (InsufficientStockException|ModelNotFoundException $exception) {
            $this->recordAuditTransaction(TransactionStatus::RolledBack);

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Checkout failed; every stock mutation was rolled back.', [
                'items' => $items,
                'exception' => $exception,
            ]);

            $this->recordAuditTransaction(TransactionStatus::Failed);

            throw $exception;
        }
    }

    /**
     * Merge duplicate product lines and sort them by product id.
     *
     * Sorting keeps the lock acquisition order consistent across concurrent
     * checkouts, which prevents deadlocks on databases with row-level locks.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     * @return array<int, int>
     */
    private function normalizeQuantities(array $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];

            $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
        }

        ksort($quantities);

        return $quantities;
    }

    /**
     * Validate every requested line before mutating any stock.
     *
     * @param  array<int, int>  $quantities
     * @param  Collection<int, Product>  $products
     *
     * @throws ModelNotFoundException
     * @throws InsufficientStockException
     */
    private function assertStockIsAvailable(array $quantities, Collection $products): void
    {
        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product === null) {
                throw (new ModelNotFoundException)->setModel(Product::class, [$productId]);
            }

            if ($product->stock < $quantity) {
                throw new InsufficientStockException(
                    productId: $product->id,
                    productName: $product->name,
                    requestedQuantity: $quantity,
                    availableStock: (int) $product->stock,
                );
            }
        }
    }

    /**
     * Persist a header-only audit row after a checkout has been rolled back.
     *
     * No items or stock mutations are stored; the row exists only so the
     * dashboard can surface all-or-nothing outcomes.
     */
    private function recordAuditTransaction(TransactionStatus $status): void
    {
        try {
            Transaction::query()->create([
                'total_amount' => '0.00',
                'status' => $status,
            ]);
        } catch (Throwable $exception) {
            Log::error('Failed to persist a checkout audit transaction.', [
                'status' => $status->value,
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Convert a decimal price string into integer cents.
     */
    private function priceToCents(string $price): int
    {
        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    /**
     * Convert integer cents back into a two-decimal amount string.
     */
    private function centsToAmount(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
