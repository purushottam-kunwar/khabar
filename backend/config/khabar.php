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

    /*
    |--------------------------------------------------------------------------
    | Public site
    |--------------------------------------------------------------------------
    |
    | Where readers actually browse. The API resolves imported image paths
    | against this, so `image_url` is a complete URL for every consumer rather
    | than a path that only means something to one particular frontend.
    |
    */

    'site_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    'revalidation' => [
        /*
         * Where to *reach* the site, which is not always where readers reach it.
         * Behind a container network or a private VPC the public origin is not
         * routable from here, so this can be set separately; it falls back to
         * the public one, which is correct whenever they are the same host.
         */
        'url' => env('REVALIDATION_URL', env('FRONTEND_URL')),
        'secret' => env('REVALIDATION_SECRET'),
        'timeout' => (int) env('REVALIDATION_TIMEOUT', 5),
    ],

];
