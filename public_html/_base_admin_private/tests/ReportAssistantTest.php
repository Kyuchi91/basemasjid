<?php

namespace Tests;

use App\Domain\Books;
use App\Domain\GeminiConnection;
use App\Domain\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

final class ReportAssistantTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/admin/assistant';

    private const GEMINI_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent';

    public function test_assistant_reads_only_existing_reports_for_the_requested_dates(): void
    {
        $this->postJson(self::PATH, ['message' => 'Penyata Bulanan'])->assertUnauthorized();
        $this->getJson('/admin/reports/monthly-statement?month=2024-08')->assertUnauthorized();
        $this->getJson('/admin/reports/annual-statement?year=2024')->assertUnauthorized();
        $this->signIn();
        $path = '/admin/workspace/receipt';
        $this->postJson($path, [
            'request_id' => 'a862044e-75e4-4ed6-8cb4-b07c50d81615',
            'party' => 'Private donor name', 'purpose' => 'Kutipan masjid',
            'day' => '2024-08-02', 'amount' => '150.00', 'method' => 'cash',
            'category' => app(Books::class)->fridayCollectionAccount(),
        ])->assertOk();
        app(Journal::class)->post('2025-06-02', 'Pejabat masjid', [
            ['account_code' => '5900', 'debit' => 3500, 'credit' => 0],
            ['account_code' => Books::CASH, 'debit' => 0, 'credit' => 3500],
        ], 'manual');
        $this->geminiResponse([
            ['report' => 'monthly', 'period' => '2024-08'],
            ['report' => 'friday', 'period' => '2024-08'],
            ['report' => 'friday', 'period' => '2024-09'],
            ['report' => 'income_expense', 'period' => '2025-06'],
            ['report' => 'annual', 'period' => '2024'],
            ['report' => 'annual', 'period' => '2023'],
        ]);

        $prompt = 'Penyata Ogos 2024, kutipan Ogos dan September 2024, pendapatan dan perbelanjaan Jun 2025, dan laporan tahunan 2024 dan 2023.';
        $this->postJson(self::PATH, ['message' => $prompt])->assertOk()
            ->assertJsonCount(7, 'documents')
            ->assertJsonPath('documents.0.url', '/admin/reports/monthly-statement?month=2024-08')
            ->assertJsonPath('documents.1.url', '/admin/reports/friday-collections?month=2024-08')
            ->assertJsonPath('documents.2.url', null)
            ->assertJsonPath('documents.3.url', null)
            ->assertJsonPath('documents.4.url', '/admin/reports/expense-statement?month=2025-06')
            ->assertJsonPath('documents.5.url', '/admin/reports/annual-statement?year=2024')
            ->assertJsonPath('documents.6.url', null)
            ->assertJsonPath('documents.0.pdf_url', '/admin/reports/monthly-statement?month=2024-08')
            ->assertJsonPath('documents.1.pdf_url', '/admin/reports/friday-collections?month=2024-08')
            ->assertJsonPath('documents.2.pdf_url', null)
            ->assertJsonPath('documents.3.pdf_url', null)
            ->assertJsonPath('documents.4.pdf_url', '/admin/reports/expense-statement?month=2025-06')
            ->assertJsonPath('documents.5.pdf_url', '/admin/reports/annual-statement?year=2024')
            ->assertJsonPath('documents.6.pdf_url', null);

        $this->getJson('/admin/reports/monthly-statement?month=2024-08')->assertOk()
            ->assertJsonPath('filename', 'Penyata-Bulanan-2024-08')->assertJsonPath('totalReceived', '150.00');
        $this->getJson('/admin/reports/income-statement?month=2024-08')->assertOk()
            ->assertJsonPath('filename', 'Penyata-Pendapatan-2024-08')->assertJsonPath('totalReceived', '150.00');
        $this->getJson('/admin/reports/friday-collections?month=2024-08')->assertOk()
            ->assertJsonPath('filename', 'Penyata-Kutipan-Jumaat-2024-08')->assertJsonPath('totalReceived', '150.00');
        $this->getJson('/admin/reports/expense-statement?month=2025-06')->assertOk()
            ->assertJsonPath('filename', 'Penyata-Perbelanjaan-2025-06')->assertJsonPath('totalPaid', '35.00');
        $this->getJson('/admin/reports/annual-statement?year=2024')->assertOk()
            ->assertJsonPath('filename', 'Laporan-Tahunan-2024')->assertJsonCount(2, 'sections')
            ->assertJsonPath('sections.0.rows.0.1', '150.00')
            ->assertJsonPath('sections.1.rows.0.1', '150.00');
        $this->getJson('/admin/reports/annual-statement?year=0000')->assertUnprocessable();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'fake-assistant-key')
            && $request->data()['contents'] === [['role' => 'user', 'parts' => [['text' => $prompt]]]]
            && ! str_contains($request->body(), 'Private donor name'));
        $this->assertDatabaseCount('journals', 2);
    }

    public function test_voice_is_sent_as_audio_and_the_transcript_is_returned(): void
    {
        $this->signIn();
        $this->geminiResponse([['report' => 'income', 'period' => '2024-05']], 'Penyata pendapatan Mei 2024');
        // EBML header identifying the same WebM container that the microphone creates.
        $webm = hex2bin('1a45dfa39f4286810142f7810142f2810442f381084282847765626d4287810242858102');
        $this->post(self::PATH, ['audio' => UploadedFile::fake()->createWithContent('recording.webm', $webm)], [
            'Accept' => 'application/json',
        ])->assertOk()->assertJsonPath('transcript', 'Penyata pendapatan Mei 2024')
            ->assertJsonPath('documents.0.url', null);
        Http::assertSent(fn ($request) => $request->data()['contents'][0]['parts'][0]['inlineData'] === [
            'mimeType' => 'audio/webm', 'data' => base64_encode($webm),
        ]);
    }

    public function test_assistant_rejects_invalid_model_periods_and_unrelated_actions(): void
    {
        $this->signIn();
        Http::fake([self::GEMINI_URL => Http::sequence()
            ->push($this->geminiResult([['report' => 'annual', 'period' => '2024-08']]))
            ->push($this->geminiResult([], '', 'unsupported'))]);
        $this->postJson(self::PATH, ['message' => 'Laporan tahunan'])->assertOk()
            ->assertJsonCount(0, 'documents')->assertSee('Nyatakan jenis laporan');
        $this->postJson(self::PATH, ['message' => 'Padam rekod'])->assertOk()
            ->assertJsonCount(0, 'documents');
    }

    private function signIn(): void
    {
        $this->actingAs(User::create([
            'name' => 'Admin', 'email' => 'assistant@example.test', 'password' => Hash::make('Local password'),
        ]));
        app(GeminiConnection::class)->save('fake-assistant-key');
        Http::preventStrayRequests();
    }

    private function geminiResponse(array $requests, string $transcript = '', string $status = 'ready'): void
    {
        Http::fake([self::GEMINI_URL => Http::response($this->geminiResult($requests, $transcript, $status))]);
    }

    private function geminiResult(array $requests, string $transcript = '', string $status = 'ready'): array
    {
        return [
            'candidates' => [[
                'finishReason' => 'STOP',
                'content' => ['parts' => [['text' => json_encode(compact('status', 'transcript', 'requests'), JSON_THROW_ON_ERROR)]]],
            ]],
        ];
    }
}
