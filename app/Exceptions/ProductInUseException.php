<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ProductInUseException extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public function __construct(public readonly int $productId)
    {
        parent::__construct(
            'Product cannot be deleted because it is referenced by existing transactions.'
        );
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'product_id' => $this->productId,
        ], 409);
    }
}
