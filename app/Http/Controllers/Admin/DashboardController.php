<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\TransactionResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    /**
     * Display the administrator dashboard.
     */
    public function index(): View
    {
        try {
            return view('admin.dashboard');
        } catch (Throwable $exception) {
            Log::error('Failed to render the admin dashboard.', ['exception' => $exception]);

            abort(500);
        }
    }

    /**
     * Return the dashboard statistics, products, and recent transactions.
     */
    public function data(DashboardService $dashboardService): JsonResponse
    {
        try {
            $dashboardData = $dashboardService->getDashboardData();

            return response()->json([
                'stats' => $dashboardData['stats'],
                'products' => ProductResource::collection($dashboardData['products'])->resolve(),
                'transactions' => TransactionResource::collection($dashboardData['transactions'])->resolve(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Failed to load the admin dashboard data.', ['exception' => $exception]);

            return response()->json([
                'message' => 'Gagal memuat data dashboard.',
            ], 500);
        }
    }
}
