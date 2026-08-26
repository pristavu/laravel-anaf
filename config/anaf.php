<?php

declare(strict_types=1);

return [
    'request_timeout' => env('ANAF_REQUEST_TIMEOUT', 15), // in seconds
    // Optional HTTP(S) proxy for requests to ANAF (public web services and eFactura),
    // e.g. to route them through a static egress IP.
    'proxy' => env('ANAF_PROXY'),
    // Retry settings for transient failures (timeouts, 5xx). 'tries' is the total
    // number of attempts (1 = no retries); 'interval' is the base delay in milliseconds.
    'retries' => [
        'tries' => env('ANAF_RETRY_TRIES', 1),
        'interval' => env('ANAF_RETRY_INTERVAL', 500),
        'exponential_backoff' => env('ANAF_RETRY_EXPONENTIAL_BACKOFF', true),
    ],
    // OAuth2 settings
    'oauth' => [
        'client_id' => env('ANAF_CLIENT_ID'),
        'client_secret' => env('ANAF_CLIENT_SECRET'),
        'redirect_uri' => env('ANAF_REDIRECT_URI', 'http://localhost/auth/anaf/callback'),
    ],
    // eFactura settings
    'efactura' => [
        'test_mode' => env('ANAF_EFACTURA_TEST_MODE', false), // true for sandbox, false for production
        'cache' => [
            'store' => env('ANAF_EFACTURA_CACHE_STORE', 'file'), // e.g., 'file', 'database', 'redis'
            'enabled' => env('ANAF_EFACTURA_CACHE_ENABLED', true),
            'ttl' => env('ANAF_EFACTURA_CACHE_TTL', 86400), // in seconds
        ],
        // Client-side rate limiting (saloonphp/rate-limit-plugin) to stay under ANAF's
        // per-endpoint daily quotas. Counters are shared across processes via the cache store.
        'rate_limit' => [
            'enabled' => env('ANAF_EFACTURA_RATE_LIMIT_ENABLED', true),
            // Cache store used for counters; defaults to the eFactura cache store above.
            'store' => env('ANAF_EFACTURA_RATE_LIMIT_STORE'),
            // Max requests per day (per access token) for each endpoint group.
            'per_day' => [
                'messages' => env('ANAF_EFACTURA_RATE_LIMIT_MESSAGES', 1000),
                'upload' => env('ANAF_EFACTURA_RATE_LIMIT_UPLOAD', 1000),
                'status' => env('ANAF_EFACTURA_RATE_LIMIT_STATUS', 1000),
                'download' => env('ANAF_EFACTURA_RATE_LIMIT_DOWNLOAD', 10), // per download id
            ],
        ],
    ],

];
