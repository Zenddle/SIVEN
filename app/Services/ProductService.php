<?php

namespace App\Services;

use App\Exceptions\ProductInUseException;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductService
{
    /**
     * Retrieve every product in a deterministic order.
     *
     * @return Collection<int, Product>
     */
    public function getAllProducts(): Collection
    {
        try {
            return Product::query()
                ->orderBy('name')
                ->orderBy('id')
                ->get();
        } catch (Throwable $exception) {
            Log::error('Failed to retrieve products.', ['exception' => $exception]);

            throw $exception;
        }
    }

    /**
     * Create a new product.
     *
     * @param  array{name: string, price: numeric-string|float|int, stock: int}  $attributes
     */
    public function createProduct(array $attributes): Product
    {
        try {
            return Product::query()->create($attributes);
        } catch (Throwable $exception) {
            Log::error('Failed to create product.', ['exception' => $exception]);

            throw $exception;
        }
    }

    /**
     * Update an existing product and its stock level.
     *
     * @param  array{name?: string, price?: numeric-string|float|int, stock?: int}  $attributes
     */
    public function updateProduct(Product $product, array $attributes): Product
    {
        try {
            $product->update($attributes);

            return $product->refresh();
        } catch (Throwable $exception) {
            Log::error('Failed to update product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            throw $exception;
        }
    }

    /**
     * Delete a product that has never been used in a transaction.
     */
    public function deleteProduct(Product $product): void
    {
        try {
            if ($product->transactionItems()->exists()) {
                throw new ProductInUseException($product->id);
            }

            $product->delete();
        } catch (ProductInUseException $exception) {
            throw $exception;
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000') {
                throw new ProductInUseException($product->id);
            }

            Log::error('Failed to delete product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Failed to delete product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            throw $exception;
        }
    }

    /**
     * Add stock to an existing product.
     */
    public function restockProduct(Product $product, int $quantity): Product
    {
        try {
            if ($quantity < 1) {
                throw new \InvalidArgumentException('Restock quantity must be at least 1.');
            }

            $product->increment('stock', $quantity);

            return $product->refresh();
        } catch (Throwable $exception) {
            Log::error('Failed to restock product.', [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'exception' => $exception,
            ]);

            throw $exception;
        }
    }
}
