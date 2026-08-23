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

    /*
    |--------------------------------------------------------------------------
    | Frontend revalidation
    |--------------------------------------------------------------------------
    |
    | Publishing an article tells the Next.js site to drop its cached copies so
    | the story appears immediately rather than waiting out the ISR window.
    |
    | Without a URL and a secret this stays switched off, and the site falls
    | back to its own staleness window — degraded, but never broken. That is the
    | right default for tests and for a backend running without a frontend.
    |
    */

    'revalidation' => [
        'url' => env('FRONTEND_URL'),
        'secret' => env('REVALIDATION_SECRET'),
        'timeout' => (int) env('REVALIDATION_TIMEOUT', 5),
    ],

];
