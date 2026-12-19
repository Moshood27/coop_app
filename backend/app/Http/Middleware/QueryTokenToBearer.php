<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class QueryTokenToBearer
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // If the 'token' query parameter exists, use it as the Bearer token for authentication.
        // We also force the 'Accept' header to 'application/json' to ensure that if
        // authentication fails, the framework returns a JSON 401 response instead of
        // redirecting to a login page (which causes "Unauthenticated" text messages in browsers).
        if ($request->filled('token')) {
            $token = $request->query('token');

            if ($token && $token !== 'null' && $token !== 'undefined') {
                $request->headers->set('Authorization', 'Bearer ' . $token);
                // Also set it in server params for some auth guards that look there
                $request->server->set('HTTP_AUTHORIZATION', 'Bearer ' . $token);
            }

            // Ensure the request is treated as an AJAX/API request to avoid redirects
            $request->headers->set('Accept', 'application/json');
        }

        return $next($request);
    }
}
