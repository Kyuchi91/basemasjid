<?php

namespace App\Http\Controllers;

use App\Domain\Phone;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class SessionController
{
    public function create(): View
    {
        return view('login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['login' => $request->input('login', $request->input('email'))]);
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ], ['login.*' => 'Masukkan nombor telefon atau e-mel.', 'password.*' => 'Semak kata laluan anda.']);
        $email = str_contains($data['login'], '@');
        $login = $email ? Str::lower($data['login']) : Phone::normalize($data['login']);
        $limit = 'masjid-login:'.hash('sha256', (string) $login);
        $credentials = [($email ? 'email' : 'phone') => $login, 'role' => 'admin',
            'disabled_at' => null, 'password' => $data['password']];
        if (! $login || strlen($data['password']) > 72 || str_contains($data['password'], "\0")
            || RateLimiter::tooManyAttempts($limit, 8)
            || ! Auth::attemptWhen($credentials, static fn (User $user) => $user->email_verified_at
                && DB::connection('registry')->table('mosques')->where('id', $user->mosque_id)->whereNull('suspended_at')->exists())) {
            RateLimiter::hit($limit, 300);
            return to_route('login')->withErrors(['email' => 'Semak nombor telefon, e-mel atau kata laluan dan cuba lagi.'])
                ->onlyInput('login');
        }
        RateLimiter::clear($limit);
        $request->session()->forget(['registration', 'reset', 'url.intended']);
        $request->session()->regenerate();
        return to_route('home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('login');
    }
}
