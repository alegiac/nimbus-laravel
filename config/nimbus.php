<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Nimbus Version
    |--------------------------------------------------------------------------
    */
    'version' => env('NIMBUS_VERSION', 'v1'),

    /*
    |--------------------------------------------------------------------------
    | JWT Configuration
    |--------------------------------------------------------------------------
    */
    'jwt' => [
        'secret' => env('NIMBUS_JWT_SECRET'),
        'algo' => 'HS256',
        'ttl' => 3600, // 1 hour
        'issuer' => env('APP_URL'),
        'leeway' => 60, // clock skew tolerance
    ],

    /*
    |--------------------------------------------------------------------------
    | Provider Registry
    |--------------------------------------------------------------------------
    | Registered remote providers (other Nimbus apps)
    */
    'providers' => [
        // Example:
        // 'B' => [
        //     'url' => 'https://b.test',
        //     'jwks_url' => 'https://b.test/.well-known/nimbus-jwks.json',
        //     'version' => 'abc123',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => true,
        'driver' => env('CACHE_DRIVER', 'file'),
        'ttl' => 300, // 5 minutes
        'stale_while_revalidate' => 600, // 10 minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | SSR Configuration
    |--------------------------------------------------------------------------
    */
    'ssr' => [
        'enabled' => true,
        'timeout' => 5000, // ms
        'fallback' => 'csr', // fallback mode if SSR fails
    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */
    'security' => [
        'verify_signatures' => env('NIMBUS_VERIFY_SIGNATURES', true),
        'allowed_hosts' => explode(',', env('NIMBUS_ALLOWED_HOSTS', '')),
        'cors' => [
            'enabled' => true,
            'origins' => ['*'], // Configure in production
        ],
    ],
];

