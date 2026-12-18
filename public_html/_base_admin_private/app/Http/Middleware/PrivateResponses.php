<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PrivateResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()) {
            abort_unless($request->isSecure(), 403, 'Gunakan sambungan HTTPS.');
            abort_unless(! config('app.debug') && is_file(config('database.connections.registry.database')), 503);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }
}
