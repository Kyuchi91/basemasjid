<?php

namespace App\Domain;

use Illuminate\Database\Query\Builder;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class EmailCodes
{
    private function records(): Builder
    {
        return DB::connection('registry')->table('email_challenges');
    }

    public function send(string $email, string $purpose, ?int $activation = null): string
    {
        $limit = 'masjid-mail:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($limit, 3)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak permintaan. Cuba lagi dalam 10 minit.']);
        }
        RateLimiter::hit($limit, 600);
        $id = (string) Str::uuid();
        $code = (string) random_int(100000, 999999);
        $this->records()->where('expires_at', '<=', now())->delete();
        $this->records()->insert([
            'id' => $id, 'email' => $email, 'purpose' => $purpose, 'activation_id' => $activation,
            'digest' => $this->digest($id, $code), 'expires_at' => now()->addMinutes(10),
        ]);
        $subject = $purpose === 'register' ? 'Pengaktifan akaun' : 'Tetapan semula kata laluan';
        try {
            // Do not allow the default log transport to write verification codes to disk.
            $smtp = config('mail.default') === 'smtp' && config('mail.mailers.smtp.transport') === 'smtp';
            if (! $smtp && ! (app()->environment('testing') && config('mail.default') === 'array')) {
                throw new \RuntimeException('SMTP is required.');
            }
            Mail::raw("Kod pengesahan Base Masjid anda ialah $code.\n\nKod ini sah selama 10 minit. Jangan kongsikan kod ini. Abaikan e-mel ini jika anda tidak membuat permintaan.",
                fn (Message $message) => $message->to($email)->subject("Base Masjid · $subject"));
        } catch (Throwable) {
            $this->records()->where('id', $id)->delete();
            throw ValidationException::withMessages(['email' => 'Kod tidak dapat dihantar. Cuba lagi atau hubungi pentadbir.']);
        }
        return $id;
    }

    private function digest(string $id, #[\SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $id.'|'.$code, config('app.key'));
    }

    private function active(string $id, string $purpose): Builder
    {
        return $this->records()->where('id', $id)->where('purpose', $purpose)
            ->where('expires_at', '>', now())->where('attempts', '<', 5);
    }

    public function pending(string $id, string $purpose): ?object
    {
        return $this->active($id, $purpose)->first();
    }

    public function consume(string $id, string $purpose, #[\SensitiveParameter] string $code): object
    {
        $challenge = $this->pending($id, $purpose);
        if ($challenge && hash_equals($challenge->digest, $this->digest($id, $code))) {
            if ($this->active($id, $purpose)->delete() === 1) {
                return $challenge;
            }
        } else {
            $this->active($id, $purpose)->increment('attempts');
        }
        throw ValidationException::withMessages(['code' => 'Kod tidak sah atau telah tamat tempoh.']);
    }

    public function invalidate(string $email, string $purpose): void
    {
        $this->records()->where('email', $email)->where('purpose', $purpose)->delete();
    }
}
