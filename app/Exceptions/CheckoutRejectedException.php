<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutRejectedException extends RuntimeException
{
    /**
     * @param  array<int, array{product_id: int, name: string, reason: string, requested: int, available: int}>  $details
     */
    public function __construct(public readonly array $details)
    {
        parent::__construct('Beberapa item tidak dapat diproses. Transaksi dibatalkan seluruhnya.');
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'CHECKOUT_REJECTED',
                'message' => 'Checkout ditolak.',
                'request_id' => $request->attributes->get('request_id'),
                'details' => $this->details,
            ],
        ], 409);
    }
}
