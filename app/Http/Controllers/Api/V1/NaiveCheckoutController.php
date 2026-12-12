<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\SaleResource;
use App\Services\NaiveCheckoutService;
use Illuminate\Http\JsonResponse;

/**
 * Demo-only endpoint for the v0-naive comparison. It is intentionally not the
 * final checkout; see NaiveCheckoutService and TASKS.md T-15.
 */
class NaiveCheckoutController extends Controller
{
    public function store(CheckoutRequest $request, NaiveCheckoutService $service): JsonResponse
    {
        $sale = $service->checkout(
            $request->validated()['items'],
            $request->user(),
            'pos',
        );

        return (new SaleResource($sale))->response()->setStatusCode(201);
    }
}