<?php

namespace App\Domain;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ActivationKeys
{
    public function __construct(private readonly MosqueDatabase $databases) {}

    private function available(string $email): Builder
    {
        return DB::connection('registry')->table('activation_keys')->where('email', $email)
            ->whereNull('used_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function issue(string $email, ?string $join, int $days): string
    {
        $key = strtoupper(bin2hex(random_bytes(16)));
        $registry = DB::connection('registry');
        $registry->transaction(function () use ($registry, $key, $email, $join, $days) {
            $this->revoke($email);
            $registry->table('activation_keys')->insert([
                'digest' => hash('sha256', $key), 'email' => $email, 'mosque_id' => $join,
                'expires_at' => now()->addDays($days), 'created_at' => now(),
            ]);
        });
        return implode('-', str_split($key, 4));
    }

    public function revoke(string $email): int
    {
        return $this->available($email)->update(['revoked_at' => now()]);
    }

    public function lookup(string $email, #[\SensitiveParameter] string $key): ?object
    {
        $key = strtoupper(str_replace(['-', ' '], '', $key));
        return $this->available($email)->where('digest', hash('sha256', $key))->first();
    }

    public function invitation(string $email, int $id): ?object
    {
        return $this->available($email)->where('id', $id)->first();
    }

    public function activate(object $challenge, array $profile, #[\SensitiveParameter] string $passwordHash): User
    {
        $registry = DB::connection('registry');
        $created = null;
        try {
            return $registry->transaction(function () use ($registry, $challenge, $profile, $passwordHash, &$created) {
                $email = $challenge->email;
                $id = $challenge->activation_id;
                // Conditional first write claims the invitation even if two browsers finish together.
                if ($this->available($email)->where('id', $id)->update(['used_at' => now()]) !== 1) {
                    throw ValidationException::withMessages(['activation_key' => 'Kunci pengaktifan tidak lagi sah.']);
                }
                $key = $registry->table('activation_keys')->where('id', $id)->first();
                $mosque = $key->mosque_id;
                if ($mosque === null) {
                    $mosque = (string) Str::uuid();
                    $registry->table('mosques')->insert([
                        'id' => $mosque, 'name' => $profile['mosque_name'],
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                } elseif (! $registry->table('mosques')->where('id', $mosque)->whereNull('suspended_at')->exists()) {
                    throw ValidationException::withMessages(['activation_key' => 'Akses masjid tidak tersedia.']);
                }
                $user = new User();
                $user->name = $profile['name'];
                $user->email = $email;
                $user->phone = $profile['phone'];
                $user->password = $passwordHash;
                $user->mosque_id = $mosque;
                $user->email_verified_at = now();
                $user->save();
                $registry->table('activation_keys')->where('id', $id)->update(['used_by' => $user->id]);
                if ($key->mosque_id === null) {
                    $this->databases->provision($mosque, $profile['mosque_name']);
                    $created = $mosque;
                } else {
                    $this->databases->run($mosque, static fn () => true);
                }
                return $user;
            });
        } catch (Throwable $error) {
            if ($created !== null && ! $registry->table('mosques')->where('id', $created)->exists()) {
                @unlink($this->databases->path($created));
            }
            throw $error;
        }
    }
}
