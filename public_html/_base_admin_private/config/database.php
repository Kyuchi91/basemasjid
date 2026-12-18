<?php

// The registry is the only connection available before authentication.
$directory = dirname(base_path(), 2).'/basemasjid-data';

return [
    'default' => 'registry',
    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],
    'shared_path' => $directory,
    'connections' => [
        'registry' => [
            'driver' => 'sqlite',
            'database' => env('APP_ENV') === 'testing' && env('DB_DATABASE') === ':memory:'
                ? ':memory:' : $directory.'/registry.sqlite',
            'prefix' => '',
            'foreign_key_constraints' => true,
            'busy_timeout' => 10000,
        ],
    ],
];
