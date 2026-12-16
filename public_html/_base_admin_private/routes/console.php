<?php

use App\Domain\FirstAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('accounting:admin', function (): int {
    $name = trim((string) $this->ask('Administrator name'));
    $email = strtolower(trim((string) $this->ask('Administrator email')));
    $password = $this->secret('Password (at least 12 characters)');
    $validator = Validator::make(compact('name', 'email', 'password'), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ]);
    if ($validator->fails() || strlen((string) $password) > 72) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }
        if (strlen((string) $password) > 72) {
            $this->error('Use a password of 72 bytes or fewer.');
        }
        return 1;
    }
    User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
    $this->info('Administrator created.');
    return 0;
})->purpose('Create a local accounting administrator');

Artisan::command('accounting:initialize {--setup-link : Print a one-time first-admin link}', function (): int {
    if (blank(config('app.key')) && $this->call('key:generate', ['--force' => true]) !== 0) {
        return 1;
    }
    $result = $this->call('migrate', ['--force' => true]);
    if ($result !== 0 || ! $this->option('setup-link')) {
        return $result;
    }

    if (app()->isProduction() && parse_url(config('app.url'), PHP_URL_SCHEME) !== 'https') {
        $this->error('Set APP_URL to your HTTPS website before generating a setup link.');
        return 1;
    }
    $token = app(FirstAdmin::class)->issue();
    if ($token === null) {
        $this->warn('First-admin setup is closed for this installation.');
        return 0;
    }

    $this->info('Private setup link (expires in 1 hour):');
    $this->line(route('setup.accept', ['token' => $token]));
    return 0;
})->purpose('Initialize or upgrade this installation');
