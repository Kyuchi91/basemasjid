<?php

namespace Tests;

use App\Domain\ActivationKeys;
use App\Domain\MosqueDatabase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use LogicException;

abstract class SharedTestCase extends TestCase
{
    use RefreshDatabase;

    protected $connectionsToTransact = ['registry'];

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'registry' || config('database.connections.registry.database') !== ':memory:') {
            throw new LogicException('Tests require a fresh in-memory registry.');
        }
    }

    protected function afterRefreshingDatabase(): void
    {
        $path = sys_get_temp_dir().'/masjid-test-'.Str::uuid();
        mkdir($path, 0700);
        config(['database.shared_path' => $path]);
        $this->beforeApplicationDestroyed(function () use ($path) {
            DB::setDefaultConnection('registry');
            DB::purge('fixture');
            File::deleteDirectory($path);
        });
    }

    // The existing accounting suites also query the fixture directly between HTTP requests.
    protected function accountingAdmin(array $fields): User
    {
        $keys = app(ActivationKeys::class);
        $email = $fields['email'];
        $invite = $keys->lookup($email, $keys->issue($email, null, 1));
        $user = $keys->activate((object) ['email' => $email, 'activation_id' => $invite->id], [
            'name' => $fields['name'], 'phone' => '+60123456789', 'mosque_name' => 'Base Masjid',
        ], $fields['password']);
        config(['database.connections.fixture' => [
            'driver' => 'sqlite', 'database' => app(MosqueDatabase::class)->path($user->mosque_id),
            'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('fixture');
        return $user;
    }
}
