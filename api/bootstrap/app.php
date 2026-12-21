<?php

use App\Http\Middleware\AssignRequestId;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ThrottleRequestsException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/health',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->append(AssignRequestId::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/v1/*') && ! $request->is('health')) {
                return null;
            }

            $status = 500;
            $code = 'internal_error';
            $message = 'Unexpected error';
            $details = [];

            if ($exception instanceof ValidationException) {
                $status = 422;
                $code = 'validation_failed';
                $message = 'Validation failed';
                $details = collect($exception->errors())->map(
                    fn (array $messages, string $field) => ['field' => $field, 'messages' => $messages]
                )->values()->all();
            } elseif ($exception instanceof AuthenticationException) {
                $status = 401;
                $code = 'unauthenticated';
                $message = 'Authentication required';
            } elseif ($exception instanceof AuthorizationException) {
                $status = 403;
                $code = 'forbidden';
                $message = 'Access denied';
            } elseif ($exception instanceof ModelNotFoundException) {
                $status = 404;
                $code = 'not_found';
                $message = 'Resource not found';
            } elseif ($exception instanceof ThrottleRequestsException) {
                $status = 429;
                $code = 'rate_limited';
                $message = 'Too many requests';
            } elseif ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();
                $code = match ($status) {
                    400 => 'invalid_request',
                    401 => 'unauthenticated',
                    403 => 'forbidden',
                    404 => 'not_found',
                    409 => 'conflict',
                    422 => 'validation_failed',
                    429 => 'rate_limited',
                    503 => 'provider_unavailable',
                    default => 'internal_error',
                };
                $message = $status >= 500 && ! config('app.debug') ? 'Unexpected error' : $exception->getMessage();
            } elseif (config('app.debug')) {
                $message = $exception->getMessage();
            }

            return response()->json([
                'error' => [
                    'code' => $code,
                    'message' => $message,
                    'details' => $details,
                ],
            ], $status);
        });
    })->create();
