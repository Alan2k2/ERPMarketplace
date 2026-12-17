<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        env('FRONTEND_URL', 'http://localhost:5173'),
        'http://127.0.0.1:5173',
    ],
    'allowed_origins_patterns' => [
        '#^https://.*\.vercel\.app$#',
        '#^https://.*\.onrender\.com$#',
    ],
    'allowed_headers' => [
        'Content-Type',
        'X-Requested-With',
        'Authorization',
        'Accept',
        'X-XSRF-TOKEN',
        'X-Tenant-Id',
        'X-Company-Id',
        'Idempotency-Key',
        'X-Correlation-Id',
    ],
    'exposed_headers' => ['X-Correlation-Id', 'X-Idempotency-Replayed'],
    'max_age' => 0,
    'supports_credentials' => true,
];
