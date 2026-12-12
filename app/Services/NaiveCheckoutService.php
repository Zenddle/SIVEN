<?php

namespace App\Services;

use App\Exceptions\CheckoutRejectedException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\Money;

/**
 * Deliberately fragile checkout used only for the v0-naive demonstration.
 *
 * This class must never be used by the final application: it has no transaction,
 * no row locks, no conditional update, and commits item by item. A later item
 * failing therefore leaves earlier stock decrements, sale items, and a sale row
 * behind (see T-15/T-18).
 */
class NaiveCheckoutService
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function checkout(array $items, User $actor, string $channel): Sale
    {
        $sale = Sale::create([
            'user_id' => $actor->id,
            'channel' => $channel,
            'total_amount' => '0.00',
            'invoice_no' => null,
        ]);

        $sale->invoice_no = 'INV-'.now()->format('Ymd').'-'.str_pad((string) $sale->id, 6, STR_PAD_LEFT);
        $sale->save();

        $total = '0.00';

        foreach ($items as $item) {
            $product = Product::find($item['product_id']);
            $quantity = (int) $item['quantity'];

            if ($product === null || ! $product->is_active || (int) $product->stock < $quantity) {
                throw new CheckoutRejectedException([
                    $this->problem(
                        (int) $item['product_id'],
                        $product?->name ?? '',
                        $quantity,
                        (int) ($product?->stock ?? 0),
                        $product === null ? 'PRODUCT_NOT_FOUND' : 'INSUFFICIENT_STOCK',
                    ),
                ]);
            }

            // Deliberate window between the stock check and the write.
            usleep(50000);

            $product->decrement('stock', $quantity);
            $product->refresh();

            $sale->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->price,
                'subtotal' => Money::mul($product->price, (string) $quantity),
            ]);

            $this->stockService->recordSaleMovement(
                $product,
                $quantity,
                (int) $product->stock,
                $sale->id,
                $actor,
            );

            $total = Money::add($total, Money::mul($product->price, (string) $quantity));
        }

        $sale->total_amount = $total;
        $sale->save();

        return $sale->load('items.product');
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