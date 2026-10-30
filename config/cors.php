<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */
    'paths' => ['api/*', 'sanctum/csrf-cookie', '*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],
    'allowed_origins_patterns' => [
        '#^https?://.*\.app\.github\.dev$#',
        '#^https?://.*\.vercel\.app$#',
        '#^https?://.*\.run\.app$#',
        '#^https?://.*\.ai\.studio$#',
        '#^https?://localhost(:\d+)?$#',
        '#^https?://127\.0\.0\.1(:\d+)?$#',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => ['X-Vercel-AI-Data-Stream'],
    'max_age' => 0,
    'supports_credentials' => true,
];
