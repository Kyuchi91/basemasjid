<?php

use App\Domain\ActivationKeys;
use App\Domain\MosqueDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('masjid:install', function (MosqueDatabase $databases): int {
    if (is_file(database_path('database.sqlite'))) {
        $this->error('Use a fresh shared site. An independent database was found.');
        return 1;
    }
    $directory = $databases->directory();
    $registry = config('database.connections.registry.database');
    if (app()->isProduction() && (config('app.debug') || parse_url(config('app.url'), PHP_URL_SCHEME) !== 'https'
            || ! config('session.secure') || ! config('session.encrypt') || config('session.driver') !== 'file')) {
        $this->error('Check HTTPS, APP_DEBUG=false and the secure file session settings in .env.example.');
        return 1;
    }
    if (blank(config('app.key'))) {
        $this->error('Keep the existing APP_KEY. For a new site only, run php artisan key:generate --force.');
        return 1;
    }
    if (is_link($directory) || is_link($registry) || (! is_dir($directory) && ! mkdir($directory, 0700))
        || ! chmod($directory, 0700)) {
        $this->error('The private data directory is unavailable.');
        return 1;
    }
    if (! is_file($registry)) {
        if (glob($directory.'/*.sqlite*')) {
            $this->error('Registry missing. Restore the matching registry before continuing.');
            return 1;
        }
        $file = fopen($registry, 'x');
        if (! $file) {
            return 1;
        }
        fclose($file);
    }
    if (! chmod($registry, 0600) || $this->call('migrate', ['--database' => 'registry', '--force' => true]) !== 0) {
        return 1;
    }
    $count = 0;
    foreach (DB::connection('registry')->table('mosques')->pluck('id') as $id) {
        $databases->upgrade($id);
        $count++;
    }
    if (config('mail.default') !== 'smtp' || blank(config('mail.mailers.smtp.host')) || blank(config('mail.from.address'))) {
        $this->warn('Complete SMTP and sender settings before accepting registrations.');
    }
    $this->info("Registry ready. Mosque databases checked: $count.");
    return 0;
})->purpose('Initialize or upgrade the shared registry and all mosque databases');

Artisan::command('masjid:issue {email} {--join= : Existing administrator email for the same mosque} {--days=14}', function (ActivationKeys $keys): int {
    $email = Str::lower(trim($this->argument('email')));
    $days = $this->option('days');
    if (Validator::make(compact('email', 'days'), [
        'email' => ['required', 'email', 'max:255', 'unique:registry.users,email'],
        'days' => ['required', 'integer', 'between:1,90'],
    ])->fails()) {
        $this->error('Use an unregistered email and a validity of 1–90 days.');
        return 1;
    }
    $target = null;
    if ($this->option('join') !== null) {
        $owner = User::where('email', Str::lower(trim($this->option('join'))))->whereNull('disabled_at')->first();
        $target = $owner ? DB::connection('registry')->table('mosques')->where('id', $owner->mosque_id)->whereNull('suspended_at')->first() : null;
        if (! $target) {
            $this->error('Existing administrator or mosque unavailable.');
            return 1;
        }
        $this->warn("Full accounting access to {$target->name} for {$email}.");
    } else {
        $this->info("New mosque for {$email}.");
    }
    $this->info("Single use, valid for {$days} days. Share privately with the recipient.");
    $this->line($keys->issue($email, $target?->id, (int) $days));
    return 0;
})->purpose('Issue one email-bound activation key and revoke previous unused keys');

Artisan::command('masjid:revoke {email}', function (ActivationKeys $keys) {
    $this->info('Unused keys revoked: '.$keys->revoke(Str::lower(trim($this->argument('email')))));
})->purpose('Cancel unused registration keys for one email');

Artisan::command('masjid:access {email} {action : disable, enable, suspend or resume}', function (): int {
    $user = User::where('email', Str::lower(trim($this->argument('email'))))->first();
    $action = $this->argument('action');
    if (! $user || ! in_array($action, ['disable', 'enable', 'suspend', 'resume'], true)) {
        $this->error('Invalid email or action.');
        return 1;
    }
    if (in_array($action, ['disable', 'enable'], true)) {
        $user->disabled_at = $action === 'disable' ? now() : null;
        $user->save();
        $this->info('Account access updated.');
    } else {
        DB::connection('registry')->table('mosques')->where('id', $user->mosque_id)
            ->update(['suspended_at' => $action === 'suspend' ? now() : null, 'updated_at' => now()]);
        $this->info('Access updated for the entire mosque.');
    }
    return 0;
})->purpose('Manage access for one user or one mosque');
