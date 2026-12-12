<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Login dan dapatkan token Sanctum.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return $this->tooManyRequests();
        }

        if (! Auth::attempt($request->only('email', 'password'))) {
            RateLimiter::hit($throttleKey);

            return $this->unauthenticated();
        }

        RateLimiter::clear($throttleKey);

        $user = Auth::user();
        $token = $user->createToken($request->ip());

        $expiresAt = config('sanctum.expiration')
            ? now()->addMinutes((int) config('sanctum.expiration'))->toIso8601String()
            : null;

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ],
        ]);
    }

    /**
     * Build the generic 401 response for invalid credentials.
     */
    private function unauthenticated(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'UNAUTHENTICATED',
                'message' => 'Kredensial tidak sesuai.',
                'request_id' => request()->attributes->get('request_id'),
            ],
        ], 401);
    }

    /**
     * Build the 429 response when the login throttle is exhausted.
     */
    private function tooManyRequests(): JsonResponse
    {
        $seconds = RateLimiter::availableIn($this->throttleKey(request()));

        return response()->json([
            'error' => [
                'code' => 'TOO_MANY_REQUESTS',
                'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                'request_id' => request()->attributes->get('request_id'),
            ],
        ], 429);
    }

    /**
     * Logout: hapus semua token untuk user ini.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Tidak ada user.'], 401);
        }

        $user->tokens()->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Dapatkan user yang sedang login.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
            ],
        ]);
    }

    /**
     * Get rate limiting throttle key.
     */
    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip());
    }
}
