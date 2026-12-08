<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FarmerPortalApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(hash_equals((string) config('farmer.portal_api_key'), (string) $request->bearerToken()), 401, 'Invalid farmer portal API credentials.');

        return $next($request);
    }
}
