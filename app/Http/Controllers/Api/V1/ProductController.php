<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ProductInUseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductController extends Controller
{
    /**
     * Display a listing of the products.
     */
    public function index(Request $request, ProductService $productService): AnonymousResourceCollection|JsonResponse
    {
        try {
            $filters = [
                'search' => $request->string('search')->toString() ?: null,
                'only_active' => $request->boolean('only_active'),
                'low_stock' => $request->boolean('low_stock'),
                'per_page' => $request->integer('per_page', 20),
            ];

            $products = $productService->searchProducts($filters);

            return ProductResource::collection($products);
        } catch (Throwable $exception) {
            Log::error('Failed to list products.', ['exception' => $exception]);

            return response()->json(['message' => 'Failed to retrieve products.'], 500);
        }
    }

    /**
     * Store a newly created product.
     */
    public function store(StoreProductRequest $request, ProductService $productService): JsonResponse
    {
        try {
            $product = $productService->createProduct($request->validated());

            return (new ProductResource($product))
                ->response()
                ->setStatusCode(201);
        } catch (Throwable $exception) {
            Log::error('Failed to store product.', ['exception' => $exception]);

            return response()->json(['message' => 'Failed to create product.'], 500);
        }
    }

    /**
     * Display the specified product.
     */
    public function show(Product $product): ProductResource|JsonResponse
    {
        try {
            return new ProductResource($product);
        } catch (Throwable $exception) {
            Log::error('Failed to show product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'Failed to retrieve product.'], 500);
        }
    }

    /**
     * Update the specified product and its stock level.
     */
    public function update(
        UpdateProductRequest $request,
        Product $product,
        ProductService $productService,
    ): ProductResource|JsonResponse {
        try {
            $updatedProduct = $productService->updateProduct($product, $request->validated());

            return new ProductResource($updatedProduct);
        } catch (Throwable $exception) {
            Log::error('Failed to update product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'Failed to update product.'], 500);
        }
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Request $request, Product $product, ProductService $productService): JsonResponse
    {
        try {
            $productService->deleteProduct($product);

            return response()->json(null, 204);
        } catch (ProductInUseException $exception) {
            return $exception->render($request);
        } catch (Throwable $exception) {
            Log::error('Failed to delete product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'Failed to delete product.'], 500);
        }
    }
}
