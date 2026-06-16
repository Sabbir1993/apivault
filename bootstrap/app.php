<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'super_admin' => \App\Http\Middleware\IsSuperAdmin::class,
            'is_active' => \App\Http\Middleware\EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Render custom error responses for API requests
        $exceptions->render(function (Throwable $e, Request $request) {
            // Always log the actual exception for debugging
            try {
                Log::error('Exception: ' . $e->getMessage(), [
                    'exception' => $e,
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                ]);
            } catch (\Throwable) {
                // Facade not ready (early bootstrap error) — fallback to PHP error log
                error_log('Exception: ' . $e->getMessage());
            }

            // For API/AJAX requests, return JSON response
            if ($request->expectsJson() || $request->is('api/*')) {
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthenticated.',
                    ], 401);
                }

                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'errors' => $e->errors(),
                    ], $e->status);
                }

                $statusCode = $e instanceof HttpExceptionInterface 
                    ? $e->getStatusCode() 
                    : 500;

                // Only show detailed message in debug mode
                $message = config('app.debug') 
                    ? $e->getMessage() 
                    : 'Something went wrong';

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], $statusCode);
            }

            // For web requests, let Laravel handle it but with generic message in production
            if (!config('app.debug') && !($e instanceof HttpExceptionInterface)) {
                return response()->view('errors.500', [
                    'message' => 'Something went wrong'
                ], 500);
            }
        });
    })->create();
