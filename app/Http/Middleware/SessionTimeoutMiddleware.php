<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SessionTimeoutMiddleware
{
    private const STARTED_AT = 'auth_session_started_at';

    private const LAST_ACTIVITY_AT = 'auth_session_last_activity_at';

    private const IDLE_TIMEOUT = 30 * 60;

    private const ABSOLUTE_TIMEOUT = 8 * 60 * 60;

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            /** @var Response $response */
            $response = $next($request);

            return $response;
        }

        $session = $request->session();
        $startedAt = $session->get(self::STARTED_AT);

        if (! is_numeric($startedAt)) {
            /** @var Response $response */
            $response = $next($request);

            return $response;
        }

        $startedAt = (int) $startedAt;
        $now = (int) now()->timestamp;

        $lastActivityAt = $session->get(
            self::LAST_ACTIVITY_AT,
            $startedAt
        );

        if (! is_numeric($lastActivityAt)) {
            $lastActivityAt = $startedAt;
        }

        $lastActivityAt = (int) $lastActivityAt;

        $idleExpired = ($now - $lastActivityAt)
            >= self::IDLE_TIMEOUT;

        $absoluteExpired = ($now - $startedAt)
            >= self::ABSOLUTE_TIMEOUT;

        if ($idleExpired || $absoluteExpired) {
            Auth::guard('web')->logout();

            $session->invalidate();
            $session->regenerateToken();

            return response()->json([
                'message' => 'Session expired. Please login again.',
                'code' => 'SESSION_EXPIRED',
            ], 401);
        }

        $session->put(self::LAST_ACTIVITY_AT, $now);

        /** @var Response $response */
        $response = $next($request);

        return $response;
    }
}
