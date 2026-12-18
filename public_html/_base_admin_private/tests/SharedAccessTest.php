<?php

namespace Tests;

use App\Domain\ActivationKeys;
use App\Domain\MosqueDatabase;
use App\Http\Middleware\UseMosqueDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PDO;

final class SharedAccessTest extends SharedTestCase
{
    private const PASSWORD = 'Private registration 22';

    private function code(): string
    {
        $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame(1, preg_match('/[0-9]{6}/', $message->getTextBody(), $match));
        return $match[0];
    }

    private function start(string $email, ?string $mosque = null): string
    {
        $key = app(ActivationKeys::class)->issue($email, $mosque, 2);
        $this->post('/admin/register', ['email' => $email, 'activation_key' => $key])
            ->assertRedirect('/admin/register/confirm');
        $this->get('/admin/register/confirm')->assertOk()->assertSee($email);
        return $key;
    }

    private function profile(string $phone, string $name): array
    {
        return ['phone' => $phone, 'mosque_name' => $name, 'name' => 'Bendahari',
            'code' => $this->code(), 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
    }

    private function register(string $email, string $phone, string $name, ?string $join = null): User
    {
        $this->start($email, $join);
        $this->post('/admin/register/confirm', $this->profile($phone, $name))->assertRedirect('/admin');
        return Auth::user();
    }

    private function logout(): void
    {
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    private function receipt(string $party): int
    {
        return $this->postJson('/admin/workspace/receipt', [
            'request_id' => (string) Str::uuid(), 'method' => 'cash', 'day' => '2024-08-02',
            'party' => $party, 'purpose' => $party, 'category' => '4100', 'amount' => '31.40',
        ])->assertOk()->json('id');
    }

    public function test_verified_registration_requires_a_matching_unused_key_and_phone_or_email_login(): void
    {
        $email = 'one@example.test';
        $this->get('/admin/setup')->assertNotFound();
        $this->getJson('/admin/workspace/data')->assertUnauthorized();
        $key = app(ActivationKeys::class)->issue($email, null, 1);
        $this->post('/admin/register', ['email' => 'other@example.test', 'activation_key' => $key])
            ->assertSessionHasErrors('activation_key');
        $this->assertNull(session()->getOldInput('activation_key'));
        $this->post('/admin/register', ['email' => strtoupper($email), 'activation_key' => $key])
            ->assertRedirect('/admin/register/confirm');
        $this->assertGuest();
        $profile = $this->profile('012-345 6789', 'Masjid Pertama');
        $this->post('/admin/register/confirm', ['code' => '000000'] + $profile)->assertSessionHasErrors('code');
        $this->assertNull(session()->getOldInput('code'));
        $this->assertDatabaseCount('users', 0);
        $this->post('/admin/register/confirm', ['mosque_id' => Str::uuid(), 'role' => 'root'] + $profile)
            ->assertRedirect('/admin');
        $user = Auth::user();
        $this->assertSame('admin', $user->role);
        $this->assertSame('+60123456789', $user->phone);
        $this->assertDatabaseCount('mosques', 1);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull(app(ActivationKeys::class)->lookup($email, $key));
        $this->getJson('/admin/workspace/data')->assertOk()->assertJsonPath('settings.co.name', 'Masjid Pertama');
        $this->logout();
        $this->post('/admin/register', ['email' => $email, 'activation_key' => $key])->assertSessionHasErrors('activation_key');
        foreach (['+60123456789', '0123456789', 'ONE@example.test'] as $login) {
            $this->post('/admin/login', ['login' => $login, 'password' => self::PASSWORD])->assertRedirect('/admin');
            $this->assertAuthenticatedAs($user);
            $this->logout();
        }
    }

    public function test_keys_expire_and_revocation_and_code_lockout_cannot_be_bypassed(): void
    {
        $email = 'expire@example.test';
        $keys = app(ActivationKeys::class);
        $key = $this->start($email);
        $details = $this->profile('0123456790', 'Masjid A');
        $keys->revoke($email);
        $this->post('/admin/register/confirm', $details)->assertRedirect('/admin/register');
        $this->assertNull($keys->lookup($email, $key));
        $key = $this->start($email);
        $details['code'] = $this->code();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/register/confirm', ['code' => '000000'] + $details)->assertSessionHasErrors('code');
        }
        $this->post('/admin/register/confirm', $details)->assertRedirect('/admin/register');
        $this->travel(3)->days();
        $this->assertNull($keys->lookup($email, $key));
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_two_mosques_cannot_cross_read_write_export_or_download(): void
    {
        $first = $this->register('a@example.test', '0123400011', 'Masjid A');
        $this->assertSame(1, $this->receipt('Penderma Pertama'));
        $this->assertSame(2, $this->receipt('Penderma Kedua'));
        $firstVersion = $this->getJson('/admin/workspace/treasury/1')->assertOk()->json('version');
        $version = $this->getJson('/admin/workspace/treasury/2')->assertOk()->json('version');
        $this->post('/admin/settings/ai', ['gemini_api_key' => 'private-test-key'])->assertRedirect();
        $this->logout();
        $second = $this->register('b@example.test', '0123400022', 'Masjid B');
        $this->assertNotSame($first->mosque_id, $second->mosque_id);
        $this->withHeader('X-Mosque-Id', $first->mosque_id);
        $query = '?mosque_id='.$first->mosque_id.'&user_id='.$first->id;
        $this->getJson('/admin/workspace/data'.$query)->assertOk()->assertJsonCount(0, 'receipts')->assertDontSee('Masjid A');
        $this->get('/admin/receipts/1'.$query)->assertNotFound();
        $this->getJson('/admin/workspace/treasury/1'.$query)->assertNotFound();
        $this->assertSame(1, $this->receipt('Penderma Sendiri'));
        $this->get('/admin/receipts/1'.$query)->assertOk()->assertSee('Penderma Sendiri')->assertDontSee('Penderma Pertama');
        $this->get('/admin/receipts/2'.$query)->assertNotFound();
        $this->postJson('/admin/workspace/treasury-delete'.$query, ['id' => 2, 'version' => $version])
            ->assertNotFound();
        $this->postJson('/admin/workspace/treasury-delete'.$query, ['id' => 1, 'version' => $firstVersion])
            ->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->getJson('/admin/reports/monthly-statement'.$query.'&month=2024-08')
            ->assertOk()->assertDontSee('Penderma Pertama')->assertSee('Penderma Sendiri');
        $this->getJson('/admin/reports/annual-statement'.$query.'&year=2024')
            ->assertOk()->assertDontSee('Masjid A')->assertSee('Masjid B');
        $csv = $this->get('/admin/journal.csv'.$query)->assertOk()->streamedContent();
        $this->assertStringContainsString('Penderma Sendiri', $csv);
        $this->assertStringNotContainsString('Penderma Pertama', $csv);
        $download = $this->post('/admin/backup'.$query)->assertOk()->baseResponse;
        $path = $download->getFile()->getPathname();
        try {
            $db = new PDO('sqlite:'.$path);
            $this->assertSame('Penderma Sendiri', $db->query('SELECT party FROM documents')->fetchColumn());
            $this->assertSame(0, $db->query("SELECT count(*) FROM sqlite_master WHERE name IN ('users','personal_ai_keys','activation_keys')")->fetchColumn());
        } finally {
            @unlink($path);
        }
        $this->assertSame('registry', DB::getDefaultConnection());
        $this->logout();
        $this->actingAs($first)->getJson('/admin/workspace/data')->assertOk()->assertJsonCount(2, 'receipts')->assertDontSee('Penderma Sendiri');
    }

    public function test_invited_administrators_share_only_their_ledger_and_use_individual_keys(): void
    {
        $a = $this->register('a@example.test', '0121111101', 'Masjid Asal');
        $this->receipt('Infaq Kariah');
        $path = '/admin/settings/ai';
        $this->post($path, ['gemini_api_key' => 'key-first-person'])->assertRedirect();
        $this->logout();
        $b = $this->register('b@example.test', '0121111102', 'Other', $a->mosque_id);
        $this->assertSame($a->mosque_id, $b->mosque_id);
        $this->assertDatabaseCount('mosques', 1);
        $this->getJson('/admin/workspace/data')->assertOk()->assertSee('Infaq Kariah')->assertDontSee('key-first-person');
        $this->get($path)->assertOk()->assertDontSee('Uji Sambungan');
        $this->post($path, ['gemini_api_key' => 'key-second-person', 'user_id' => $a->id])->assertRedirect();
        $this->assertDatabaseCount('personal_ai_keys', 2);
        $this->assertStringNotContainsString('key-first-person', DB::table('personal_ai_keys')->where('user_id', $a->id)->value('ciphertext'));
        Http::preventStrayRequests()->fake(['https://generativelanguage.googleapis.com/*' => Http::response([], 200)]);
        $this->post($path.'/test')->assertSessionHas('status');
        Http::assertSent(fn ($req) => $req->hasHeader('x-goog-api-key', 'key-second-person'));
        $foreign = DB::table('personal_ai_keys')->where('user_id', $a->id)->value('ciphertext');
        DB::table('personal_ai_keys')->where('user_id', $b->id)->update(['ciphertext' => $foreign]);
        $this->post($path.'/test')->assertSessionHasErrors('gemini_api_key');
        Http::assertSentCount(1);
        $this->delete($path)->assertRedirect();
        $this->assertDatabaseHas('personal_ai_keys', ['user_id' => $a->id]);
        $this->assertDatabaseMissing('personal_ai_keys', ['user_id' => $b->id]);
        $this->logout();
        $this->actingAs($a)->post($path.'/test')->assertSessionHas('status');
        Http::assertSent(fn ($req) => $req->hasHeader('x-goog-api-key', 'key-first-person'));
    }

    public function test_suspended_missing_and_mismatched_ledgers_fail_closed(): void
    {
        $user = $this->register('login@example.test', '0131234567', 'Masjid A');
        DB::table('mosques')->update(['suspended_at' => now()]);
        $this->getJson('/admin/workspace/data')->assertForbidden();
        $this->assertGuest();
        DB::table('mosques')->update(['suspended_at' => null]);
        $this->actingAs($user);
        $path = app(MosqueDatabase::class)->path($user->mosque_id);
        $db = new PDO('sqlite:'.$path);
        $db->exec("UPDATE settings SET value='different-id' WHERE key='mosque_id'");
        $this->getJson('/admin/workspace/data')->assertStatus(503);
        $this->assertSame('registry', DB::getDefaultConnection());
        unlink($path);
        $this->getJson('/admin/workspace/data')->assertStatus(503);
        $this->assertFileDoesNotExist($path);
        $this->logout();
    }

    public function test_password_recovery_checks_email_code_and_does_not_activate_new_accounts(): void
    {
        $user = $this->register('owner@example.test', '0123456788', 'Masjid A');
        $this->logout();
        $this->post('/admin/forgot-password', ['email' => $user->email])->assertRedirect('/admin/reset-password');
        $password = 'Replacement password 456';
        $data = ['password' => $password, 'password_confirmation' => $password, 'code' => $this->code()];
        $this->post('/admin/reset-password', ['code' => '000000'] + $data)->assertSessionHasErrors('code');
        $this->post('/admin/reset-password', $data)->assertRedirect('/admin/login');
        $this->post('/admin/reset-password', $data)->assertSessionHasErrors('code');
        $this->post('/admin/login', ['login' => $user->phone, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['login' => $user->email, 'password' => $password])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_all_protected_bookkeeping_routes_require_mosque_context(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'admin') || in_array('guest', $route->middleware(), true)
                || $route->getName() === 'logout') {
                continue;
            }
            $this->assertContains('auth', $route->middleware(), $route->uri());
            $this->assertContains(UseMosqueDatabase::class, $route->middleware(), $route->uri());
        }
    }

    public function test_expired_codes_and_duplicate_normalized_phones_cannot_open_another_mosque(): void
    {
        $owner = $this->register('first@example.test', '0123333300', 'Masjid Satu');
        $this->logout();
        $email = 'new@example.test';
        $this->start($email);
        $details = $this->profile('+60123333300', 'Masjid Dua');
        $this->post('/admin/register/confirm', $details)->assertSessionHasErrors('phone');
        $this->start($email);
        $details = $this->profile('0123333301', 'Masjid Dua');
        $this->travel(11)->minutes();
        $this->post('/admin/register/confirm', $details)->assertRedirect('/admin/register');
        $this->assertGuest();
        $this->assertDatabaseCount('mosques', 1);
        $this->assertDatabaseCount('users', 1);
        $this->assertCount(1, glob(MosqueDatabase::directory().'/*.sqlite'));
        $this->artisan('masjid:access', ['email' => $owner->email, 'action' => 'disable'])->assertSuccessful();
        $this->post('/admin/login', ['login' => $owner->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
