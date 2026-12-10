<?php

namespace App\Services;

use App\Exceptions\ProductInUseException;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductService
{
    /**
     * Search products with filters and pagination.
     *
     * @param  array{search?: string, only_active?: bool, low_stock?: bool, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function searchProducts(array $filters = [])
    {
        $query = Product::query();

        // Only active products filter
        if ($filters['only_active'] ?? false) {
            $query->active();
        }

        // Search by name or SKU prefix
        if (! empty($filters['search'])) {
            $query->search($filters['search']);
        }

        // Low stock filter
        if ($filters['low_stock'] ?? false) {
            $query->lowStock(10);
        }

        // Order by name
        $query->orderBy('name');

        // Paginate (max 100)
        $perPage = min($filters['per_page'] ?? 20, 100);

        return $query->paginate($perPage);
    }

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
     * @param  array{name: string, price: numeric-string|float|int, sku?: string|null, stock?: int|null, initial_stock?: int|null}  $attributes
     */
    public function createProduct(array $attributes): Product
    {
        try {
            $stock = (int) ($attributes['stock'] ?? $attributes['initial_stock'] ?? 0);
            $sku = isset($attributes['sku']) && $attributes['sku'] !== ''
                ? $attributes['sku']
                : $this->nextSku();

            $product = Product::query()->create([
                'sku' => $sku,
                'name' => $attributes['name'],
                'price' => $attributes['price'],
                'is_active' => $attributes['is_active'] ?? true,
            ]);

            $product->forceFill(['stock' => $stock])->save();

            return $product;
        } catch (Throwable $exception) {
            Log::error('Failed to create product.', ['exception' => $exception]);

            throw $exception;
        }
    }

    /**
     * Generate a unique SKU in the SKU-000001 format.
     */
    private function nextSku(): string
    {
        $next = (int) Product::max('id');

        do {
            $next++;
            $sku = 'SKU-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        } while (Product::where('sku', $sku)->exists());

        return $sku;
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
