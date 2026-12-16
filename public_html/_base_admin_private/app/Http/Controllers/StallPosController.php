<?php

namespace App\Http\Controllers;

use App\Domain\Books;
use App\Domain\QuickSales;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class StallPosController
{
    public function login(): View|RedirectResponse
    {
        if (Auth::user()?->role === 'pos' && Auth::user()->pos_enabled) {
            return to_route('pos.home');
        }

        return view('pos.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $credentials['email'] = strtolower($credentials['email']);
        if (strlen($credentials['password']) > 72 || str_contains($credentials['password'], "\0")
            || ! Auth::attempt($credentials + ['role' => 'pos', 'pos_enabled' => true])) {
            return back()->withErrors(['email' => 'E-mel atau kata laluan juruwang tidak sepadan.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return to_route('pos.home');
    }

    public function home(): View
    {
        return view('pos.index', $this->catalog() + ['cashier' => request()->user()->name]);
    }

    public function products(): JsonResponse
    {
        return response()->json(['products' => $this->catalogProducts()])->header('Cache-Control', 'no-store');
    }

    public function sale(Request $request, QuickSales $sales): JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'method' => ['required', Rule::in(['cash', 'qr'])],
            'expected_total' => ['required', 'integer', 'between:1,9999999999'],
            'use_queue' => ['sometimes', 'boolean'],
            'cash_received' => ['required_if:method,cash', 'nullable', 'integer', 'between:0,9999999999'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'items.*' => ['required', 'array:product_id,quantity,unit_price'],
            'items.*.unit_price' => ['nullable', 'integer', 'between:1,9999999999'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'between:1,10000'],
        ]);
        $data['pos_user_id'] = (int) $request->user()->getKey();
        $sale = $sales->record($data);

        return response()->json([
            'number' => Books::receiptNumber($sale['receipt_id']),
            'receipt_url' => route('pos.receipt', $sale['receipt_id']),
        ])->header('Cache-Control', 'no-store');
    }

    public function staff(): View
    {
        return view('pos.staff', [
            'staff' => User::query()->where('role', 'pos')->orderBy('name')->get(),
        ]);
    }

    public function createStaff(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower((string) $request->string('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                    $fail('Use a password of 72 bytes or fewer without null characters.');
                }
            }],
        ]);

        $cashier = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
        $cashier->role = 'pos';
        $cashier->save();

        return to_route('pos.staff')->with('status', 'Cashier account created.');
    }

    public function setStaffAccess(Request $request, int $id): RedirectResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        $cashier = User::query()->where('role', 'pos')->findOrFail($id);
        $cashier->pos_enabled = $request->boolean('enabled');
        $cashier->save();

        return to_route('pos.staff')->with('status', 'Cashier access updated.');
    }

    private function catalog(): array
    {
        $settings = DB::table('settings')->pluck('value', 'key');
        $branding = json_decode($settings->get('workspace', '{}'), true) ?: [];
        return [
            'company' => $settings->get('company', config('app.name')),
            'logo' => $branding['logo'] ?? null,
            'paymentQr' => $branding['payment_qr'] ?? null,
            'queueEnabled' => ($branding['receipt_queue_enabled'] ?? false) === true,
            'products' => $this->catalogProducts(),
        ];
    }
    /**
     * @return array<int, array{id: int, name: string, cents: int, available: int|null, variablePrice: bool}>
     */
    private function catalogProducts(): array
    {
        return DB::table('workspace_products')->select('id', 'name', 'price', 'stock', 'track_stock', 'pos_variable_price')
            ->orderBy('name')->orderBy('id')->get()->map(fn ($product) => [
                'id' => (int) $product->id,
                'name' => $product->name,
                'cents' => (int) $product->price,
                'available' => $product->track_stock ? (int) $product->stock : null,
                'variablePrice' => (bool) $product->pos_variable_price,
            ])->all();
    }
}
