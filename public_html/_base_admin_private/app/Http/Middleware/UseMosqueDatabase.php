<?php

namespace App\Http\Middleware;

use App\Domain\MosqueDatabase;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class UseMosqueDatabase
{
    public function __construct(private readonly MosqueDatabase $databases) {}

    public function handle(Request $request, Closure $next): Response
    {
        // No route parameter, query string, form field or header participates in selection.
        $user = $request->user();
        if (! $user || ! $user->email_verified_at || $user->disabled_at
            || ! DB::connection('registry')->table('mosques')->where('id', $user->mosque_id)
                ->whereNull('suspended_at')->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                abort(403);
            }
            return to_route('login')->withErrors(['login' => 'Akses tidak tersedia. Hubungi pentadbir.']);
        }
        $id = $user->mosque_id;
        $response = $this->databases->run($id, fn () => $next($request));
        if ($response instanceof StreamedResponse && ($callback = $response->getCallback())) {
            // Journal CSV is rendered after the middleware stack has unwound.
            $response->setCallback(fn () => $this->databases->run($id, $callback));
        }
        return $response;
    }
}
