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

    'coingecko' => [
        'url' => env('COINGECKO_API_URL', 'https://api.coingecko.com/api/v3'),
        'api_key' => env('COINGECKO_API_KEY'),
    ],

    'ga4' => [
        'id' => env('GA4_ID'),
    ],

    'clarity' => [
        'id' => env('CLARITY_ID'),
    ],

    'search_console' => [
        'verification' => env('SEARCH_CONSOLE_VERIFICATION'),
    ],

    'organization' => [
        // Public: shown on /contact and in the structured data. The address
        // that receives the advertising requests is a separate setting, below.
        'email' => env('CONTACT_EMAIL') ?: 'contact@cryptoinfo.business',

        // Our own pages elsewhere (X, LinkedIn, Crunchbase...), separated by
        // commas. Tells search engines and AI agents they are the same company.
        'same_as' => array_values(array_filter(array_map('trim', explode(',', (string) env('ORGANIZATION_PROFILES'))))),
    ],

    'advertise' => [
        // Placeholder until the real contact@ mailbox exists — see the
        // "action manuelle semaine 3" note in the Advertise module spec.
        // `?:` (not env()'s own default) so a blank-but-present .env value
        // still falls back instead of producing a recipient-less email.
        'contact_email' => env('ADVERTISE_CONTACT_EMAIL') ?: 'contact@cryptoinfo.business',
    ],

    'groq' => [
        'api_key' => env('GROQ_API_KEY'),

        // Groq retires models: llama-3.3-70b-versatile stopped answering on
        // 16 August 2026 and took the AI news down with it. If that happens
        // again, /admin shows it and https://console.groq.com/docs/deprecations
        // names the replacement.
        'model' => env('GROQ_MODEL') ?: 'openai/gpt-oss-120b',

        // low | medium | high. gpt-oss models reason before answering, out
        // of the same token budget: at the default effort half of the
        // articles were cut off. Leave GROQ_REASONING_EFFORT blank for a
        // model that doesn't reason, it would reject the parameter.
        'reasoning_effort' => env('GROQ_REASONING_EFFORT', 'low'),

        // Checks every news post against its source (NewsFactChecker).
        // Deliberately a different model from the writer: gpt-oss misread a
        // headline when writing, then approved its own misreading. If this
        // one is retired, posts wait as drafts until it is changed.
        'review_model' => env('GROQ_REVIEW_MODEL') ?: 'qwen/qwen3.8-27b',
        'review_reasoning_effort' => env('GROQ_REVIEW_REASONING_EFFORT', 'none'),
    ],

    // Extension point for member "Sign in with Google" — not implemented
    // yet (no laravel/socialite dependency, no /login/google route). The
    // `members.google_id` column already exists to link an account once
    // this is wired up. Blank until then; nothing reads these keys.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];
