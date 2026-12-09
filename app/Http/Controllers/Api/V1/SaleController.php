<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    /**
     * List sales (filtered by role).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Sale::query();

        // Kasir hanya melihat penjualannya sendiri
        if ($request->user()->isCashier()) {
            $query->where('user_id', $request->user()->id);
        }

        $sales = $query->latest()->paginate(20);

        return response()->json($sales);
    }

    /**
     * Show single sale (with policy check).
     */
    public function show(Sale $sale): JsonResponse
    {
        $this->authorize('view', $sale);

        return response()->json($sale);
    }

    /**
     * Store POS sale (channel=pos).
     */
    public function store(Request $request): JsonResponse
    {
        // Placeholder untuk T-19
        return response()->json([
            'message' => 'Checkout endpoint belum diimplementasi (T-19).',
        ], 501);
    }

    /**
     * Store online order (channel=online, admin only).
     */
    public function storeOnline(Request $request): JsonResponse
    {
        // Placeholder untuk T-24
        return response()->json([
            'message' => 'Online order endpoint belum diimplementasi (T-24).',
        ], 501);
    }
}
