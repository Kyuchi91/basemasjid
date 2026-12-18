<?php

namespace App\Domain;

use Closure;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class MosqueDatabase
{
    public static function directory(): string
    {
        return config('database.shared_path');
    }

    public function path(string $id): string
    {
        if (! Str::isUuid($id)) {
            throw new RuntimeException('Invalid mosque identifier.');
        }
        return self::directory().'/'.$id.'.sqlite';
    }

    public function provision(string $id, string $name): void
    {
        $path = $this->path($id);
        $handle = @fopen($path, 'x');
        if (! $handle) {
            throw new RuntimeException('Cannot create the mosque database.');
        }
        fclose($handle);
        try {
            if (! chmod($path, 0600)) {
                throw new RuntimeException('Cannot restrict access to the mosque database.');
            }
            $this->connect($id, function () use ($id, $name) {
                $this->migrateLedger();
                DB::table('settings')->upsert([
                    ['key' => 'mosque_id', 'value' => $id],
                    ['key' => 'company', 'value' => $name],
                ], ['key'], ['value']);
            });
        } catch (Throwable $error) {
            @unlink($path);
            throw $error;
        }
    }

    public function upgrade(string $id): void
    {
        $this->run($id, fn () => $this->migrateLedger());
    }

    private function migrateLedger(): void
    {
        // A separate migrator keeps the global migration repository on the registry.
        $repository = new DatabaseMigrationRepository(app('db'), 'migrations');
        $repository->setSource('mosque');
        $migrator = new Migrator($repository, app('db'), app('files'), app('events'));
        if (! $repository->repositoryExists()) {
            $repository->createRepository();
        }
        $migrator->run([database_path('masjid')]);
    }

    public function run(string $id, Closure $action): mixed
    {
        return $this->connect($id, function () use ($id, $action) {
            // A misplaced or restored file must never open for a different mosque.
            abort_unless(Schema::hasTable('settings')
                && DB::table('settings')->where('key', 'mosque_id')->value('value') === $id, 503);
            return $action();
        });
    }

    private function connect(string $id, Closure $action): mixed
    {
        $path = $this->path($id);
        abort_unless(is_file($path) && ! is_link($path) && is_readable($path), 503);
        $previous = DB::getDefaultConnection();
        if ($previous === 'mosque') {
            throw new RuntimeException('A mosque database is already open.');
        }
        DB::purge('mosque');
        config(['database.connections.mosque' => [
            'driver' => 'sqlite', 'database' => $path, 'prefix' => '',
            'foreign_key_constraints' => true, 'busy_timeout' => 10000,
        ]]);
        try {
            DB::setDefaultConnection('mosque');
            return $action();
        } finally {
            DB::setDefaultConnection($previous);
            DB::purge('mosque');
            config(['database.connections.mosque' => null]);
        }
    }
}
