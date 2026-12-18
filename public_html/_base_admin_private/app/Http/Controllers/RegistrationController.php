<?php

namespace App\Http\Controllers;

use App\Domain\ActivationKeys;
use App\Domain\EmailCodes;
use App\Domain\Phone;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class RegistrationController
{
    public function __construct(private readonly ActivationKeys $keys, private readonly EmailCodes $codes) {}

    public function create(): View
    {
        return view('register');
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'activation_key' => ['required', 'string', 'max:80'],
        ], ['email.*' => 'Masukkan alamat e-mel yang sah.', 'activation_key.*' => 'Masukkan kunci pengaktifan.']);
        $email = Str::lower($data['email']);
        $invite = $this->keys->lookup($email, $data['activation_key']);
        if (! $invite || User::where('email', $email)->exists()) {
            return to_route('register')->withErrors(['activation_key' => 'Semak e-mel dan kunci. Kunci mungkin telah digunakan atau tamat tempoh.'])->onlyInput('email');
        }
        $id = $this->codes->send($email, 'register', $invite->id);
        $request->session()->put('registration', $id);
        return to_route('register.confirm');
    }

    public function confirm(Request $request): View|RedirectResponse
    {
        $pending = $this->codes->pending((string) $request->session()->get('registration'), 'register');
        $invite = $pending ? $this->keys->invitation($pending->email, $pending->activation_id) : null;
        if (! $invite) {
            return to_route('register')->withErrors(['code' => 'Sesi telah tamat. Mulakan pendaftaran semula.']);
        }
        return view('confirm-registration', ['email' => $pending->email, 'joining' => (bool) $invite->mosque_id]);
    }

    public function store(Request $request): RedirectResponse
    {
        $id = (string) $request->session()->get('registration');
        $pending = $this->codes->pending($id, 'register');
        $invite = $pending ? $this->keys->invitation($pending->email, $pending->activation_id) : null;
        if (! $invite) {
            return to_route('register')->withErrors(['code' => 'Sesi atau kunci tidak sah. Mulakan pendaftaran semula.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:32'],
            'mosque_name' => [$invite->mosque_id ? 'exclude' : 'required', 'string', 'max:160'],
            ...$this->passwordRules(),
        ], $this->messages());
        $phone = Phone::normalize($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Sila gunakan nombor telefon yang sah dan belum didaftarkan.']);
        }
        $data['phone'] = $phone;
        $challenge = $this->codes->consume($id, 'register', $data['code']);
        $request->session()->forget('registration');
        if (User::where('phone', $phone)->exists()) {
            return to_route('register')->withErrors(['phone' => 'Nombor ini telah didaftarkan. Gunakan nombor lain atau log masuk.']);
        }
        $profile = array_intersect_key($data, array_flip(['name', 'phone', 'mosque_name']));
        try {
            $user = $this->keys->activate($challenge, $profile, Hash::make($data['password']));
        } catch (UniqueConstraintViolationException|ValidationException) {
            return to_route('register')->withErrors(['email' => 'Maklumat pendaftaran telah digunakan atau tidak lagi sah.']);
        }
        $this->codes->invalidate($user->email, 'register');
        $request->session()->forget(['reset', 'url.intended']);
        Auth::login($user);
        $request->session()->regenerate();
        return to_route('home');
    }

    public function forgot(): View
    {
        return view('forgot-password');
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']], ['email.*' => 'Masukkan alamat e-mel yang sah.']);
        $email = Str::lower($data['email']);
        $id = (string) Str::uuid();
        if (User::where('email', $email)->whereNull('disabled_at')->exists()) {
            try {
                $id = $this->codes->send($email, 'reset');
            } catch (ValidationException) {
                // Keep the same response for unregistered and unavailable accounts.
            }
        }
        $request->session()->put('reset', $id);
        return to_route('password.confirm');
    }

    public function resetForm(): View
    {
        return view('reset-password');
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate($this->passwordRules(), $this->messages());
        $challenge = $this->codes->consume((string) $request->session()->get('reset'), 'reset', $data['code']);
        $user = User::where('email', $challenge->email)->whereNull('disabled_at')->firstOrFail();
        $user->password = Hash::make($data['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $this->codes->invalidate($user->email, 'reset');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('login')->with('status', 'Kata laluan dikemas kini. Sila log masuk semula.');
    }

    private function passwordRules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'password' => ['required', 'string', 'min:12', 'confirmed',
                static function ($attribute, $value, $fail) {
                    if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                        $fail('Kata laluan tidak boleh melebihi 72 bait.');
                    }
                }],
        ];
    }

    private function messages(): array
    {
        return [
            'name.*' => 'Masukkan nama anda.', 'phone.*' => 'Masukkan nombor telefon yang sah.',
            'mosque_name.*' => 'Masukkan nama masjid atau surau.', 'code.*' => 'Masukkan kod enam digit.',
            'password.confirmed' => 'Kata laluan tidak sepadan.', 'password.*' => 'Gunakan sekurang-kurangnya 12 aksara.',
        ];
    }
}
