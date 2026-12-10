<?php

use App\Http\Middleware\SecurityHeaders;
use App\Modules\Identity\Presentation\Http\Middleware\AuthenticateSupabase;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

$isApi = static fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

$apiError = static fn (string $code, string $message, int $status, array $details = [], array $headers = []): JsonResponse => response()->json([
    'error' => [
        'code' => $code,
        'message' => $message,
        'details' => (object) $details,
    ],
], $status, $headers);

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'supabase.auth' => AuthenticateSupabase::class,
        ]);
        $middleware->throttleApi();
        $middleware->append(SecurityHeaders::class);
        // Behind a load balancer the client IP (used for rate limits) comes from
        // X-Forwarded-For, trusted only for the proxies listed in TRUSTED_PROXIES.
        $trustedProxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
        if ($trustedProxies !== []) {
            $middleware->trustProxies(at: $trustedProxies === ['*'] ? '*' : $trustedProxies);
        }
        // Authenticate before resolving route models so anonymous callers cannot
        // probe which mosque/membership identifiers exist.
        $middleware->prependToPriorityList(SubstituteBindings::class, AuthenticateSupabase::class);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($isApi, $apiError): void {
        $exceptions->shouldRenderJsonWhen($isApi);

        $exceptions->render(function (ValidationException $exception, Request $request) use ($isApi, $apiError) {
            if ($isApi($request)) {
                return $apiError('VALIDATION_ERROR', 'The submitted data is invalid.', 422, $exception->errors());
            }
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($isApi, $apiError) {
            if ($isApi($request)) {
                return $apiError('UNAUTHENTICATED', 'A valid bearer token is required.', 401);
            }
        });

        $exceptions->render(function (DomainRuleViolation $exception, Request $request) use ($isApi, $apiError) {
            if ($isApi($request)) {
                return $apiError($exception->errorCode, $exception->getMessage(), 409);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) use ($isApi, $apiError) {
            if (! $isApi($request)) {
                return null;
            }

            $status = $exception->getStatusCode();
            [$code, $message] = match ($status) {
                403 => ['FORBIDDEN', 'You do not have permission to perform this action.'],
                404 => ['NOT_FOUND', 'The requested resource was not found.'],
                405 => ['METHOD_NOT_ALLOWED', 'The request method is not supported for this resource.'],
                429 => ['TOO_MANY_REQUESTS', 'Too many requests. Please try again later.'],
                default => ['HTTP_ERROR', 'The request could not be completed.'],
            };

            return $apiError($code, $message, $status, [], $exception->getHeaders());
        });

        // Anything else is an unexpected failure: never expose internals outside debug mode.
        $exceptions->render(function (Throwable $exception, Request $request) use ($isApi, $apiError) {
            if ($isApi($request) && ! config('app.debug')) {
                return $apiError('SERVER_ERROR', 'The request could not be completed.', 500);
            }
        });
    })->create();
