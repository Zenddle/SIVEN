<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login page.
     */
    public function create(): View
    {
        try {
            return view('auth.login');
        } catch (Throwable $exception) {
            Log::error('Failed to render the login page.', ['exception' => $exception]);

            abort(500);
        }
    }

    /**
     * Authenticate the user and redirect based on their role.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        try {
            $request->authenticate();
            $request->session()->regenerate();

            $user = $request->user();

            return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'pos');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Login failed unexpectedly.', ['exception' => $exception]);

            throw $exception;
        }
    }

    /**
     * Log the user out and invalidate the session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        try {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        } catch (Throwable $exception) {
            Log::error('Logout failed unexpectedly.', ['exception' => $exception]);

            throw $exception;
        }
    }
}
