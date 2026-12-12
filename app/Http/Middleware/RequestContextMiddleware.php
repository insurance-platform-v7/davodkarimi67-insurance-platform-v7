<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RequestContextMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $requestId = $request->header('X-Request-ID')
            ?: (string) str()->uuid();

        $correlationId = $request->header('X-Correlation-ID')
            ?: $requestId;

        $request->attributes->set('request_id', $requestId);
        $request->attributes->set('correlation_id', $correlationId);

        // Prevent tenant context leakage between requests.
        app()->forgetInstance('tenant');

        $tenantId = $request->header('X-Tenant-ID');

        // Resolve tenant before Sanctum authentication.
        if ($request->is('api/v1/*')) {
            if ($tenantId === null || trim($tenantId) === '') {
                return response()->json([
                    'message' => 'X-Tenant-ID header is required.',
                ], 400);
            }

            if (! ctype_digit((string) $tenantId) || (int) $tenantId <= 0) {
                return response()->json([
                    'message' => 'Invalid X-Tenant-ID header.',
                ], 400);
            }

            try {
                $tenant = Tenant::query()
                    ->whereKey((int) $tenantId)
                    ->where('is_active', true)
                    ->first();
            } catch (Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' => 'Unable to resolve tenant context.',
                ], 500);
            }

            if ($tenant === null) {
                return response()->json([
                    'message' => 'Tenant not found.',
                ], 404);
            }

            app()->instance('tenant', $tenant);
        } elseif (
            $tenantId !== null
            && ctype_digit((string) $tenantId)
            && (int) $tenantId > 0
        ) {
            $tenant = Tenant::find((int) $tenantId);

            if ($tenant !== null) {
                app()->instance('tenant', $tenant);
            }
        }

        Log::withContext([
            'request_id' => $requestId,
            'correlation_id' => $correlationId,
            'tenant_id' => app()->bound('tenant')
                ? app('tenant')->getKey()
                : null,
        ]);

        try {
            $response = $next($request);
        } finally {
            Log::info('Request completed', [
                'request_id' => $requestId,
                'correlation_id' => $correlationId,
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'duration_ms' => round(
                    (microtime(true) - $startTime) * 1000,
                    2
                ),
            ]);
        }

        $response->headers->set('X-Request-ID', $requestId);
        $response->headers->set('X-Correlation-ID', $correlationId);

        return $response;
    }
}
