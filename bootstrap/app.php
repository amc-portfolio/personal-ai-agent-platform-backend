<?php

use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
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
        // Sanctum SPA: session/CSRF middleware for /api stateful requests.
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Documented error envelope for the v1 API (docs/API_CONTRACTS.md).
        // Returning null falls through to Laravel's default handling.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/v1/*')) {
                return null;
            }

            return match (true) {
                $e instanceof ValidationException => ApiResponse::error(
                    'validation_failed',
                    'The given data was invalid.',
                    422,
                    $e->errors(),
                ),
                $e instanceof AuthenticationException => ApiResponse::error(
                    'unauthenticated',
                    'Authentication is required.',
                    401,
                ),
                $e instanceof AuthorizationException => ApiResponse::error(
                    'forbidden',
                    'You are not allowed to perform this action.',
                    403,
                ),
                $e instanceof TokenMismatchException => ApiResponse::error(
                    'csrf_validation_failed',
                    'The CSRF token could not be verified.',
                    400,
                ),
                $e instanceof MethodNotAllowedHttpException => ApiResponse::error(
                    'method_not_allowed',
                    'The request method is not allowed.',
                    405,
                ),
                $e instanceof NotFoundHttpException || $e instanceof ModelNotFoundException => ApiResponse::error(
                    'not_found',
                    'The requested resource was not found.',
                    404,
                ),
                $e instanceof HttpException => ApiResponse::error(
                    match (true) {
                        $e->getStatusCode() === 405 => 'method_not_allowed',
                        $e->getStatusCode() === 404 => 'not_found',
                        $e->getStatusCode() === 422 => 'validation_failed',
                        $e->getStatusCode() === 429 => 'rate_limited',
                        default => 'http_'.strval($e->getStatusCode()),
                    },
                    'The request could not be completed.',
                    $e->getStatusCode(),
                ),
                default => ApiResponse::error(
                    'internal_error',
                    'An unexpected error occurred.',
                    500,
                ),
            };
        });
    })->create();
