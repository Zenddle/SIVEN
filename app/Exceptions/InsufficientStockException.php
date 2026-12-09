<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public function __construct(
        public readonly int $productId,
        public readonly string $productName,
        public readonly int $requestedQuantity,
        public readonly int $availableStock,
    ) {
        parent::__construct(
            "Insufficient stock for product [{$productName}]. Requested {$requestedQuantity}, available {$availableStock}."
        );
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [
                'items' => [$this->getMessage()],
            ],
            'product' => [
                'id' => $this->productId,
                'name' => $this->productName,
                'requested_quantity' => $this->requestedQuantity,
                'available_stock' => $this->availableStock,
            ],
        ], 422);
    }
}
