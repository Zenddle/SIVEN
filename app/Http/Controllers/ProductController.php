<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    /**
     * List products with search, filters, pagination.
     */
    public function index(ProductIndexRequest $request): JsonResponse
    {
        $query = Product::query();

        // Only active products by default (for cashiers)
        if ($request->boolean('only_active')) {
            $query->active();
        }

        // Search by name or SKU prefix
        if ($request->filled('search')) {
            $query->search($request->string('search'));
        }

        // Low stock filter
        if ($request->boolean('low_stock')) {
            $query->lowStock(10);
        }

        // Order by name, paginate
        $query->orderBy('name');

        $perPage = min($request->integer('per_page'), 100);
        $products = $query->paginate($perPage);

        return response()->json(ProductResource::collection($products));
    }

    /**
     * Show single product detail.
     */
    public function show(Product $product): JsonResponse
    {
        return response()->json(new ProductResource($product));
    }
}
