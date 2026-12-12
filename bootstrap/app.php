<?php

use App\Exceptions\CheckoutRejectedException;
use App\Exceptions\ProductInUseException;
use App\Exceptions\StockWouldBeNegativeException;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsCashier;
use App\Http\Middleware\RequestId;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(RequestId::class);
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'kasir' => EnsureUserIsCashier::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $requestId = $request->attributes->get('request_id', '');
            $status = 500;
            $code = 'INTERNAL_ERROR';
            $message = 'Terjadi kesalahan pada server.';
            $details = null;

            if (
                $e instanceof CheckoutRejectedException
                || $e instanceof StockWouldBeNegativeException
                || $e instanceof ProductInUseException
            ) {
                return $e->render($request);
            }

            if ($e instanceof QueryException) {
                $driverCode = (int) ($e->errorInfo[1] ?? 0);

                if (in_array($driverCode, [1205, 1213, 2006, 2013], true)) {
                    return response()->json([
                        'error' => [
                            'code' => 'TRY_AGAIN',
                            'message' => 'Koneksi sibuk, coba lagi.',
                            'request_id' => $requestId,
                        ],
                    ], 503);
                }

                if ($driverCode === 3819) {
                    Log::warning('Database constraint violation on stock check', [
                        'error' => $e->getMessage(),
                        'driver_code' => $driverCode,
                    ]);

                    return response()->json([
                        'error' => [
                            'code' => 'CHECKOUT_REJECTED',
                            'message' => 'Permintaan melanggar aturan database.',
                            'request_id' => $requestId,
                        ],
                    ], 409);
                }
            }

            if ($e instanceof ValidationException) {
                $status = 422;
                $code = 'VALIDATION_ERROR';
                $message = 'Data tidak valid.';
                $details = $e->errors();
            } elseif ($e instanceof AuthenticationException) {
                $status = 401;
                $code = 'UNAUTHENTICATED';
                $message = 'Autentikasi diperlukan.';
            } elseif ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
                $status = 403;
                $code = 'FORBIDDEN';
                $message = 'Anda tidak memiliki izin untuk mengakses resource ini.';
            } elseif ($e instanceof NotFoundHttpException) {
                $status = 404;
                $code = 'NOT_FOUND';
                $message = 'Resource tidak ditemukan.';
            } elseif ($e instanceof MethodNotAllowedHttpException) {
                $status = 405;
                $code = 'METHOD_NOT_ALLOWED';
                $message = 'Metode tidak diizinkan untuk endpoint ini.';
            } elseif ($e instanceof ThrottleRequestsException) {
                $status = 429;
                $code = 'TOO_MANY_REQUESTS';
                $message = $e->getMessage() ?: 'Terlalu banyak permintaan.';
            } elseif (method_exists($e, 'getStatusCode') && $e->getStatusCode() === 429) {
                $status = 429;
                $code = 'TOO_MANY_REQUESTS';
                $message = 'Terlalu banyak permintaan.';
            } elseif (env('APP_DEBUG')) {
                // Hanya tampilkan detail saat debug on
                $status = $e->getCode() ?: 500;
                $message = $e->getMessage();
            }

            $response = [
                'error' => [
                    'code' => $code,
                    'message' => $message,
                    'request_id' => $requestId,
                ],
            ];

            if ($details !== null) {
                $response['error']['details'] = $details;
            }

            return response()->json($response, $status);
        });
    })->create();
