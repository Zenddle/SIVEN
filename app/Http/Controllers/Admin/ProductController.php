<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ProductInUseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RestockProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductController extends Controller
{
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
            Log::error('Admin failed to create a product.', ['exception' => $exception]);

            return response()->json(['message' => 'Gagal menambahkan produk.'], 500);
        }
    }

    /**
     * Update the specified product.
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
            Log::error('Admin failed to update a product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'Gagal memperbarui produk.'], 500);
        }
    }

    /**
     * Add stock to the specified product.
     */
    public function restock(
        RestockProductRequest $request,
        Product $product,
        ProductService $productService,
    ): ProductResource|JsonResponse {
        try {
            $updatedProduct = $productService->restockProduct($product, $request->integer('quantity'));

            return new ProductResource($updatedProduct);
        } catch (Throwable $exception) {
            Log::error('Admin failed to restock a product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'Gagal menambah stok produk.'], 500);
        }
    }

    /**
     * Remove the specified product.
     */
    public function destroy(Request $request, Product $product, ProductService $productService): JsonResponse
    {
        try {
            $productService->deleteProduct($product);

            return response()->json(null, 204);
        } catch (ProductInUseException $exception) {
            return $exception->render($request);
        } catch (Throwable $exception) {
            Log::error('Admin failed to delete a product.', [
                'product_id' => $product->id,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'Gagal menghapus produk.'], 500);
        }
    }
}
