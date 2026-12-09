<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\TransactionResource;
use App\Services\CheckoutService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckoutController extends Controller
{
    /**
     * Process the cashier cart as one all-or-nothing transaction.
     */
    public function __invoke(CheckoutRequest $request, CheckoutService $checkoutService): JsonResponse
    {
        try {
            $transaction = $checkoutService->checkout($request->validated()['items']);

            return (new TransactionResource($transaction))
                ->response()
                ->setStatusCode(201);
        } catch (InsufficientStockException $exception) {
            return $exception->render($request);
        } catch (ModelNotFoundException) {
            return response()->json([
                'message' => 'One or more products were not found.',
            ], 404);
        } catch (Throwable $exception) {
            Log::error('Checkout request failed.', ['exception' => $exception]);

            return response()->json([
                'message' => 'Checkout failed. All stock changes were rolled back.',
            ], 500);
        }
    }
}
