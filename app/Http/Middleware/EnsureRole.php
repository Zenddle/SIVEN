<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $roles = array_map(
            fn (string $role): UserRole => UserRole::from($role),
            $roles,
        );

        $user = $request->user();

        if ($user === null) {
            return response()->json([
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                    'message' => 'Autentikasi diperlukan.',
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ], 401);
        }

        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Anda tidak memiliki izin untuk mengakses resource ini.',
                    'request_id' => $request->attributes->get('request_id'),
                ],
            ], 403);
        }

        return $next($request);
    }
}
