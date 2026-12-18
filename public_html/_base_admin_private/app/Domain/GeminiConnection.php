<?php

namespace App\Domain;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class GeminiConnection
{
    private const MODELS_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    private function userId(): int
    {
        $id = Auth::id();
        abort_unless($id !== null, 401);
        return (int) $id;
    }

    private function keys(): Builder
    {
        return DB::connection('registry')->table('personal_ai_keys')->where('user_id', $this->userId());
    }

    public function configured(): bool
    {
        return $this->keys()->exists();
    }

    public function save(#[\SensitiveParameter] string $key): void
    {
        $id = $this->userId();
        DB::connection('registry')->table('personal_ai_keys')->upsert([[
            'user_id' => $id, 'ciphertext' => Crypt::encryptString($id.':'.$key), 'updated_at' => now(),
        ]], ['user_id'], ['ciphertext', 'updated_at']);
    }

    public function clear(): void
    {
        $this->keys()->delete();
    }

    public function test(): array
    {
        try {
            $key = $this->apiKey();
            if ($key === null) {
                return [false, 'Simpan kunci API Gemini dahulu.'];
            }

            $response = $this->client($key, 10)->get(self::MODELS_URL, ['pageSize' => 1]);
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

    public function generateJson(string $instruction, #[\SensitiveParameter] array $parts, array $schema): array
    {
        try {
            $key = $this->apiKey();
            if ($key === null) {
                throw new GeminiRequestFailed('Simpan kunci API dahulu di Tetapan → Sambungan AI.', 503);
            }

            $response = $this->client($key, 22)->post(self::MODELS_URL.'/gemini-3.1-flash-lite:generateContent', [
                'systemInstruction' => ['parts' => [['text' => $instruction]]],
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseJsonSchema' => $schema,
                    'maxOutputTokens' => 3072,
                ],
            ]);
        } catch (DecryptException) {
            throw new GeminiRequestFailed('Simpan semula kunci API di Tetapan → Sambungan AI.', 503);
        } catch (ConnectionException) {
            throw new GeminiRequestFailed('Pelayan tidak dapat menghubungi Gemini. Sila cuba lagi.', 503);
        }

        if (! $response->successful()) {
            throw match ($response->status()) {
                401, 403 => new GeminiRequestFailed('Gemini menolak akses. Semak kunci di Tetapan → Sambungan AI.', 503),
                429 => new GeminiRequestFailed('Had permintaan Gemini dicapai. Sila cuba lagi kemudian.', 429),
                default => new GeminiRequestFailed('Gemini tidak dapat memproses permintaan ini. Sila cuba lagi.', 502),
            };
        }

        $text = collect($response->json('candidates.0.content.parts', []))
            ->filter(fn ($part) => is_array($part) && ! ($part['thought'] ?? false) && is_string($part['text'] ?? null))
            ->pluck('text')->implode('');
        $result = json_decode($text, true);
        if (! is_array($result) || $response->json('candidates.0.finishReason') !== 'STOP') {
            throw new GeminiRequestFailed('Gemini tidak dapat membaca permintaan itu. Cuba berikan jenis laporan dan tempoh yang lengkap.', 422);
        }

        return $result;
    }

    private function client(#[\SensitiveParameter] string $key, int $timeout): PendingRequest
    {
        return Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => $key])
            ->withoutRedirecting()
            ->connectTimeout(4)
            ->timeout($timeout);
    }

    private function apiKey(): ?string
    {
        $encrypted = $this->keys()->value('ciphertext');

        if ($encrypted === null) {
            return null;
        }
        $value = Crypt::decryptString($encrypted);
        $prefix = $this->userId().':';
        if (! str_starts_with($value, $prefix)) {
            throw new DecryptException('Key owner mismatch.');
        }
        return substr($value, strlen($prefix));
    }
}
