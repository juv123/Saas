<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'testing_mode' => env('OPENAI_TESTING_MODE', false),
        /** Minimum seconds between AI calls per user (0 to disable). */
        'rate_limit_seconds' => (int) env('OPENAI_RATE_LIMIT_SECONDS', 2),
        /** Cache identical chat requests (not recommended for interactive assistant). */
        'cache_responses' => env('OPENAI_CACHE_RESPONSES', false),
        /** Max seconds to sleep per OpenAI 429 retry (honor Retry-After up to this cap). */
        'max_429_sleep_seconds' => (int) env('OPENAI_MAX_429_SLEEP_SECONDS', 75),
        /** HTTP client timeout for OpenAI calls (include 429 backoff sleeps). */
        'http_timeout_seconds' => (int) env('OPENAI_HTTP_TIMEOUT_SECONDS', 180),
        /** When OpenAI returns 429 with no parseable wait hint, use this many seconds for backoff / messaging. */
        'fallback_429_wait_seconds' => (int) env('OPENAI_FALLBACK_429_WAIT_SECONDS', 25),
    ],

];
