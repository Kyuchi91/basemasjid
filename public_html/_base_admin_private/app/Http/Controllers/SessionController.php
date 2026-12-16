<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class SessionController
{
    public function create(): View
    {
        return view('login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $credentials['email'] = strtolower($credentials['email']);
        if (strlen($credentials['password']) > 72 || ! Auth::attempt($credentials + ['role' => 'admin'])) {
            return back()->withErrors(['email' => 'That email and password combination did not match.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $intended = parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH);
        if ($intended === '/pos' || str_starts_with((string) $intended, '/pos/')) {
            $request->session()->forget('url.intended');
        }
        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route($request->routeIs('pos.logout') ? 'pos.login' : 'login');
    }
}
