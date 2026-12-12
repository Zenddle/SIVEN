<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class DashboardService
{
    /**
     * Build the administrator dashboard payload.
     *
     * @return array{
     *     stats: array{total_revenue: string, successful_transactions: int, low_stock_products: int},
     *     products: Collection<int, Product>,
     *     transactions: Collection<int, Sale>
     * }
     */
    public function getDashboardData(): array
    {
        try {
            $totalRevenue = Sale::query()->sum('total_amount');

            $successfulTransactions = Sale::query()->count();

            $lowStockProducts = Product::query()
                ->where('stock', '<', (int) config('koperasi.low_stock_threshold', 10))
                ->count();

            return [
                'stats' => [
                    'total_revenue' => number_format((float) $totalRevenue, 2, '.', ''),
                    'successful_transactions' => $successfulTransactions,
                    'low_stock_products' => $lowStockProducts,
                ],
                'products' => Product::query()
                    ->orderBy('name')
                    ->orderBy('id')
                    ->get(),
                'transactions' => Sale::query()
                    ->with('items.product')
                    ->latest('id')
                    ->limit(20)
                    ->get(),
            ];
        } catch (Throwable $exception) {
            Log::error('Failed to build the admin dashboard data.', ['exception' => $exception]);

            throw $exception;
        }
    }
}
