<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $user = $request->user();

        if ($user === null) {
            Log::warning('security.authorization.unauthenticated', [
                'tenant_id' => $request->attributes->get('tenant_id'),
                'permission' => $permission,
                'route' => $request->route()?->getName(),
                'path' => $request->path(),
                'ip' => $request->ip(),
                'request_id' => $request->attributes->get('request_id'),
            ]);

            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (! $user->hasPermission($permission)) {
            Log::warning('security.authorization.permission_denied', [
                'tenant_id' => $user->tenant_id ?? null,
                'user_id' => $user->id,
                'permission' => $permission,
                'route' => $request->route()?->getName(),
                'path' => $request->path(),
                'ip' => $request->ip(),
                'request_id' => $request->attributes->get('request_id'),
            ]);

            return response()->json([
                'message' => 'Forbidden.',
            ], 403);
        }

        /** @var Response $response */
        $response = $next($request);

        return $response;
    }
}
