<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    /**
     * Determine whether the user can view the sale.
     */
    public function view(User $user, Sale $sale): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isCashier() && $sale->user_id === $user->id;
    }

    /**
     * Determine whether the user can view any sales (for listing).
     */
    public function viewAny(User $user): bool
    {
        return true; // Middleware handles role checks
    }

    /**
     * Determine whether the user can create a sale.
     */
    public function create(User $user): bool
    {
        return $user->isCashier() || $user->isAdmin();
    }
}
