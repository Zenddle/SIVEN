<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;
use Throwable;

class TransactionController extends Controller
{
    /**
     * Display a listing of the transactions.
     */
    public function index(): AnonymousResourceCollection|JsonResponse
    {
        try {
            $transactions = Transaction::query()
                ->with('items.product')
                ->latest('id')
                ->get();

            return TransactionResource::collection($transactions);
        } catch (Throwable $exception) {
            Log::error('Failed to list transactions.', ['exception' => $exception]);

            return response()->json(['message' => 'Failed to retrieve transactions.'], 500);
        }
    }

    /**
     * Display the specified transaction.
     */
    public function show(Transaction $transaction): TransactionResource|JsonResponse
    {
        try {
            return new TransactionResource($transaction->load('items.product'));
        } catch (Throwable $exception) {
            Log::error('Failed to show transaction.', [
                'transaction_id' => $transaction->id,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'Failed to retrieve transaction.'], 500);
        }
    }
}
