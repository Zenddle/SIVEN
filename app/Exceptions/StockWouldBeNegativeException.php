<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class StockWouldBeNegativeException extends RuntimeException
{
    public function __construct(
        public readonly int $productId,
        public readonly int $requestedDelta,
        public readonly int $availableStock,
    ) {
        parent::__construct('Stok tidak akan mencukupi untuk penyesuaian ini.');
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'STOCK_WOULD_BE_NEGATIVE',
                'message' => $this->getMessage(),
                'request_id' => $request->attributes->get('request_id'),
                'details' => [
                    [
                        'product_id' => $this->productId,
                        'requested_delta' => $this->requestedDelta,
                        'available_stock' => $this->availableStock,
                    ],
                ],
            ],
        ], 409);
    }
}
