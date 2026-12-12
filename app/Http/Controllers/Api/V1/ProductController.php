<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Requests\RestockProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request, ProductService $productService): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $filters = [
            'search' => $validated['search'] ?? null,
            'only_active' => $request->user()->isAdmin()
                ? ($validated['only_active'] ?? false)
                : true,
            'low_stock' => $validated['low_stock'] ?? false,
            'per_page' => $validated['per_page'] ?? 20,
        ];

        return ProductResource::collection($productService->searchProducts($filters));
    }

    public function store(StoreProductRequest $request, ProductService $productService): JsonResponse
    {
        $product = $productService->createProduct($request->validated(), $request->user());

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): ProductResource|JsonResponse
    {
        if (request()->user()?->isCashier() && ! $product->is_active) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        return new ProductResource($product);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        ProductService $productService,
    ): ProductResource {
        return new ProductResource($productService->updateProduct($product, $request->validated()));
    }

    public function activate(Product $product): ProductResource
    {
        $product->forceFill(['is_active' => true])->save();

        return new ProductResource($product->refresh());
    }

    public function deactivate(Product $product): ProductResource
    {
        $product->forceFill(['is_active' => false])->save();

        return new ProductResource($product->refresh());
    }

    public function stockIn(
        RestockProductRequest $request,
        Product $product,
        ProductService $productService,
    ): ProductResource {
        $updated = $productService->restockProduct(
            $product,
            $request->integer('quantity'),
            $request->user(),
            $request->validated()['note'] ?? null,
        );

        return new ProductResource($updated);
    }

    public function adjustStock(
        AdjustStockRequest $request,
        Product $product,
        StockService $stockService,
    ): ProductResource {
        $updated = $stockService->adjust(
            $product,
            $request->integer('delta'),
            $request->user(),
            $request->validated()['note'],
        );

        return new ProductResource($updated);
    }

    public function stockMovements(Product $product): AnonymousResourceCollection
    {
        $movements = $product->stockMovements()->latest('id')->paginate(50);

        return StockMovementResource::collection($movements);
    }
}
