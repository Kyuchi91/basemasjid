<?php

namespace App\Domain;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class FirstAdmin
{
    private const KEY = 'first_admin_setup';

    public function issue(): ?string
    {
        $token = bin2hex(random_bytes(32));

        return DB::transaction(function () use ($token): ?string {
            // Begin with a write so SQLite serializes issuance and redemption.
            DB::table('settings')->insertOrIgnore(['key' => self::KEY, 'value' => '']);
            if ($this->setting()->value('value') === 'closed' || User::query()->exists()) {
                return null;
            }

            $grant = now()->addHour()->getTimestamp().':'.hash('sha256', $token);
            $this->setting()->update(['value' => $grant]);

            return $token;
        });
    }

    public function grant(string $token): ?string
    {
        $grant = $this->setting()->value('value');
        if (! $this->unexpired($grant) || User::query()->exists()) {
            return null;
        }

        return hash_equals(substr($grant, strpos($grant, ':') + 1), hash('sha256', $token))
            ? $grant : null;
    }

    public function isOpen(?string $grant): bool
    {
        return $this->unexpired($grant)
            && $this->setting()->where('value', $grant)->exists()
            && ! User::query()->exists();
    }

    public function register(string $grant, array $data): bool
    {
        $password = Hash::make($data['password']);

        return DB::transaction(function () use ($grant, $data, $password): bool {
            if (! $this->unexpired($grant) || $this->setting()->where('value', $grant)->update(['value' => 'closed']) !== 1) {
                return false;
            }

            if (User::query()->exists()) {
                return false;
            }

            User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $password,
            ]);

            return true;
        });
    }

    private function unexpired(mixed $grant): bool
    {
        return is_string($grant) && preg_match('/^(\d+):[a-f0-9]{64}$/D', $grant, $parts) === 1
            && (int) $parts[1] > now()->getTimestamp();
    }

    private function setting(): Builder
    {
        return DB::table('settings')->where('key', self::KEY);
    }
}
