<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsCashier
{
    /**
     * Handle an incoming request.
     *
     * The cashier workspace belongs to the cashier role only; administrators
     * are sent back to their own dashboard.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->isCashier()) {
            return redirect()
                ->route('admin.dashboard')
                ->with('status', 'Halaman kasir hanya dapat digunakan oleh akun kasir.');
        }

        return $next($request);
    }
}
