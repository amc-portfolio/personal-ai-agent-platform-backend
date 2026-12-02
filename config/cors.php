<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | The frontend SPA is served from a separate local origin (Vite dev
    | server, default http://127.0.0.1:5173). Sanctum stateful-SPA auth
    | relies on cookies, so the browser must send credentialed requests
    | (credentials: 'include'). A wildcard (*) origin cannot carry
    | credentials, therefore the allowed origins are listed explicitly
    | and supports_credentials is enabled.
    |
    | Origins come from documented local environment configuration
    | (CORS_ALLOWED_ORIGINS, comma-separated; falls back to FRONTEND_URL).
    | Contract: docs/API_CONTRACTS.md (Authentication).
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(explode(
        ',',
        env('CORS_ALLOWED_ORIGINS', env('FRONTEND_URL', 'http://127.0.0.1:5173'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Required for credentialed (cookie) cross-origin requests.
    'supports_credentials' => env('CORS_SUPPORTS_CREDENTIALS', true),

];
