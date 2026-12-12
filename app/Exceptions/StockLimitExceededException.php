<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class StockLimitExceededException extends RuntimeException
{
    public function __construct(
        public readonly int $productId,
        public readonly int $requestedStock,
        public readonly int $maxStock,
        public readonly int $currentStock,
        public readonly ?int $requestedQuantity = null,
    ) {
        parent::__construct('Stok melebihi batas sistem.');
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'STOCK_LIMIT_EXCEEDED',
                'message' => $this->getMessage(),
                'request_id' => $request->attributes->get('request_id'),
                'details' => [
                    [
                        'product_id' => $this->productId,
                        'current_stock' => $this->currentStock,
                        'requested_stock' => $this->requestedStock,
                        'max_stock' => $this->maxStock,
                        'requested_quantity' => $this->requestedQuantity,
                    ],
                ],
            ],
        ], 422);
    }
}
