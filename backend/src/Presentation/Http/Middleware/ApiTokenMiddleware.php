<?php

declare(strict_types=1);

namespace Src\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shared-secret bearer-token guard for the admin API.
 *
 * The expected token comes from API_ADMIN_TOKEN. The guard fails closed:
 * when no token is configured every protected route returns 401 instead of
 * silently serving unauthenticated traffic. Send the token as
 * "Authorization: Bearer <token>" (or X-Api-Token).
 */
final class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) (config('services.api.admin_token', '') ?? '');

        if ($expected === '') {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'API authentication is not configured on the server.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $provided = $request->bearerToken() ?? (string) $request->header('X-Api-Token', '');

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'A valid API token is required.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
