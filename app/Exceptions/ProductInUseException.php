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
            'Produk tidak dapat dihapus karena memiliki transaksi atau mutasi stok.'
        );
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'PRODUCT_IN_USE',
                'message' => $this->getMessage(),
                'request_id' => $request->attributes->get('request_id'),
                'product_id' => $this->productId,
            ],
        ], 409);
    }
}
