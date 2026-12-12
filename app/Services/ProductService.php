<?php

namespace App\Services;

use App\Exceptions\ProductInUseException;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * Search products with filters and pagination.
     *
     * @param  array{search?: string, only_active?: bool, low_stock?: bool, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function searchProducts(array $filters = [])
    {
        $query = Product::query();

        if ($filters['only_active'] ?? false) {
            $query->active();
        }

        if (! empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if ($filters['low_stock'] ?? false) {
            $query->lowStock((int) config('koperasi.low_stock_threshold', 10));
        }

        $query->orderBy('name')->orderBy('id');

        $perPage = min((int) ($filters['per_page'] ?? 20), (int) config('koperasi.max_page_size', 100));

        return $query->paginate($perPage);
    }

    /**
     * Create a product and, when initial stock is supplied, its ledger entry.
     */
    public function createProduct(array $attributes, User $actor): Product
    {
        return DB::transaction(function () use ($attributes, $actor): Product {
            $product = Product::create([
                'sku' => $attributes['sku'],
                'name' => $attributes['name'],
                'price' => $attributes['price'],
                'is_active' => $attributes['is_active'] ?? true,
            ]);

            $this->stockService->recordInitial(
                $product,
                (int) ($attributes['initial_stock'] ?? 0),
                $actor,
            );

            return $product->refresh();
        });
    }

    /**
     * Update mutable product fields. Stock is never accepted here; changes go
     * through StockService so every movement is recorded.
     */
    public function updateProduct(Product $product, array $attributes): Product
    {
        $product->update($attributes);

        return $product->refresh();
    }

    public function restockProduct(Product $product, int $quantity, User $actor, ?string $note = null): Product
    {
        return $this->stockService->stockIn($product, $quantity, $actor, $note);
    }

    public function deleteProduct(Product $product): void
    {
        if ($product->saleItems()->exists() || $product->stockMovements()->exists()) {
            throw new ProductInUseException($product->id);
        }

        $product->delete();
    }
}
