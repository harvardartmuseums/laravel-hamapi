<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Harvard Art Museums API Configuration
    |--------------------------------------------------------------------------
    |
    | This file configures the Harvard Art Museums API integration for Laravel.
    | You can obtain an API key from: https://www.harvardartmuseums.org/collections/api
    |
    */

    /*
    |--------------------------------------------------------------------------
    | API Key
    |--------------------------------------------------------------------------
    |
    | Your Harvard Art Museums API key. Store this in your .env file
    | as HAM_API_KEY for security.
    |
    */
    'api_key' => env('HAM_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | API Base URL
    |--------------------------------------------------------------------------
    |
    | The base URL for the Harvard Art Museums API.
    |
    */
    // HAM_API_URL is the pre-2.0 variable name; still read so an existing
    // .env never silently falls back to the production API.
    'base_url' => env('HAM_API_BASE_URL', env('HAM_API_URL', 'https://api.harvardartmuseums.org')),

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configure how API responses should be cached.
    |
    */
    'cache' => [
        'enabled' => env('HAM_API_CACHE_ENABLED', true),
        'ttl' => (int) env('HAM_API_CACHE_TTL', 900), // 15 minutes in seconds
        'prefix' => env('HAM_API_CACHE_PREFIX', 'hamapi'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Request Configuration
    |--------------------------------------------------------------------------
    |
    | Configure request timeouts and retry attempts.
    |
    */
    'request' => [
        'timeout' => (int) env('HAM_API_REQUEST_TIMEOUT', 30),
        'retry_times' => (int) env('HAM_API_RETRY_TIMES', 3),
        'retry_delay' => (int) env('HAM_API_RETRY_DELAY', 100), // milliseconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Configure API request and response logging.
    |
    */
    'logging' => [
        'enabled' => env('HAM_API_LOGGING_ENABLED', true),
        'channel' => env('HAM_API_LOG_CHANNEL', 'stack'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Expose API Key (debugging)
    |--------------------------------------------------------------------------
    |
    | When enabled, the API key is kept in the next/prev URLs the API returns,
    | and the full request URL (key included) is written to the request log
    | and attached to exceptions, so requests can be replayed while debugging.
    | null (the default) enables it only when the app environment is "local".
    |
    */
    'expose_api_key' => env('HAM_API_EXPOSE_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Default Parameters
    |--------------------------------------------------------------------------
    |
    | Default parameters merged into every list request, e.g. ['size' => 10].
    |
    */
    // Merged into every list request made through the client. Empty by
    // default so keyword/semantic relevance ordering is not overridden.
    'default_params' => [],
];
