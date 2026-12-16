<?php

namespace App\Domain;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class GeminiConnection
{
    private const KEY = 'gemini_api_key';

    public function configured(): bool
    {
        return DB::table('settings')->where('key', self::KEY)->exists();
    }

    public function save(#[\SensitiveParameter] string $key): void
    {
        DB::table('settings')->upsert([
            ['key' => self::KEY, 'value' => Crypt::encryptString($key)],
        ], ['key'], ['value']);
    }

    public function clear(): void
    {
        DB::table('settings')->where('key', self::KEY)->delete();
    }

    public function test(): array
    {
        try {
            $key = $this->apiKey();
            if ($key === null) {
                return [false, 'Simpan kunci API Gemini dahulu.'];
            }

            $response = Http::acceptJson()
                ->withHeaders(['x-goog-api-key' => $key])
                ->withoutRedirecting()
                ->connectTimeout(4)
                ->timeout(10)
                ->get('https://generativelanguage.googleapis.com/v1beta/models', ['pageSize' => 1]);
        } catch (DecryptException) {
            return [false, 'Kunci API yang disimpan tidak dapat dibaca. Sila simpan semula kunci API Gemini.'];
        } catch (ConnectionException) {
            return [false, 'Pelayan tidak dapat menghubungi Gemini. Sila cuba lagi.'];
        }

        return match (true) {
            $response->successful() => [true, 'Sambungan Gemini berjaya.'],
            in_array($response->status(), [400, 401, 403], true) => [false, 'Gemini menolak akses. Semak kunci API dan tetapan aksesnya di Google AI Studio.'],
            $response->status() === 429 => [false, 'Had permintaan Gemini dicapai. Sila cuba lagi kemudian.'],
            default => [false, 'Sambungan Gemini gagal. Sila cuba lagi.'],
        };
    }

    private function apiKey(): ?string
    {
        $encrypted = DB::table('settings')->where('key', self::KEY)->value('value');

        return $encrypted === null ? null : Crypt::decryptString($encrypted);
    }
}
