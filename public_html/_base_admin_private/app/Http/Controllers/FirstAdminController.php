<?php

namespace App\Http\Controllers;

use App\Domain\FirstAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class FirstAdminController
{
    private const SESSION_KEY = 'first_admin_grant';
    private const PRIVATE_HEADERS = ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer'];

    public function accept(Request $request, FirstAdmin $setup, string $token): RedirectResponse
    {
        $grant = $setup->grant($token);
        abort_if($grant === null, 404);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $grant);

        return to_route('setup.create')->withHeaders(self::PRIVATE_HEADERS);
    }

    public function create(Request $request, FirstAdmin $setup): Response
    {
        abort_unless($setup->isOpen($request->session()->get(self::SESSION_KEY)), 404);

        return response()->view('first-admin', [], 200, self::PRIVATE_HEADERS);
    }

    public function store(Request $request, FirstAdmin $setup): RedirectResponse
    {
        $grant = $request->session()->get(self::SESSION_KEY);
        abort_unless($setup->isOpen($grant), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                    $fail('Use a password of 72 bytes or fewer without null characters.');
                }
            }],
        ]);

        abort_unless($setup->register($grant, $data), 404);
        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerate();

        return to_route('login')->with('status', 'Administrator created. You can now log in.');
    }
}
