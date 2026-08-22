<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeded administrator
    |--------------------------------------------------------------------------
    |
    | Used by DatabaseSeeder to create the first Filament user. Read through
    | config rather than env() directly, because env() returns null once the
    | config cache is warm (php artisan config:cache).
    |
    */

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@khabar.test'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

];
