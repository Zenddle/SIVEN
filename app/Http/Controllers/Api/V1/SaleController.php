<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'channel' => ['nullable', Rule::in(['pos', 'online'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('koperasi.max_page_size')],
        ]);

        if (
            isset($validated['date_from'], $validated['date_to'])
            && $validated['date_from'] > $validated['date_to']
        ) {
            throw ValidationException::withMessages([
                'date_to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            ]);
        }

        $query = Sale::query()->with('items.product');

        if ($request->user()->isCashier()) {
            $query->where('user_id', $request->user()->id);
        }

        if (isset($validated['date_from'])) {
            $query->whereDate('created_at', '>=', $validated['date_from']);
        }

        if (isset($validated['date_to'])) {
            $query->whereDate('created_at', '<=', $validated['date_to']);
        }

        if (isset($validated['channel'])) {
            $query->where('channel', $validated['channel']);
        }

        $sales = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) ($validated['per_page'] ?? 20));

        return SaleResource::collection($sales);
    }

    public function show(Sale $sale): SaleResource
    {
        $this->authorize('view', $sale);

        return new SaleResource($sale->load('items.product'));
    }

    public function store(CheckoutRequest $request, CheckoutService $checkoutService): JsonResponse
    {
        $sale = $checkoutService->checkout(
            $request->validated()['items'],
            $request->user(),
            'pos',
        );

        return (new SaleResource($sale))->response()->setStatusCode(201);
    }

    public function storeOnline(CheckoutRequest $request, CheckoutService $checkoutService): JsonResponse
    {
        $sale = $checkoutService->checkout(
            $request->validated()['items'],
            $request->user(),
            'online',
        );

        return (new SaleResource($sale))->response()->setStatusCode(201);
    }
}
