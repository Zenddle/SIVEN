<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\Product;
use App\Models\Transaction;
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
     *     transactions: Collection<int, Transaction>
     * }
     */
    public function getDashboardData(): array
    {
        try {
            $totalRevenue = Transaction::query()
                ->where('status', TransactionStatus::Success)
                ->sum('total_amount');

            $successfulTransactions = Transaction::query()
                ->where('status', TransactionStatus::Success)
                ->count();

            $lowStockProducts = Product::query()
                ->where('stock', '<', 10)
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
                'transactions' => Transaction::query()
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
