<?php

/*
 * "AI Analysis" on coin pages (App\Services\CoinExplanationService).
 * Keys and models live with each provider: config/openai.php and the groq
 * block of config/services.php.
 */

return [

    'explanations' => [
        'enabled' => (bool) env('AI_EXPLANATIONS_ENABLED', true),

        // Tried in this order. Groq only answers while OpenAI has no key or
        // refuses it, so the feature keeps working in the meantime. Set
        // AI_EXPLANATIONS_PROVIDERS=openai to use OpenAI alone.
        'providers' => array_filter(array_map('trim', explode(',', (string) env('AI_EXPLANATIONS_PROVIDERS', 'openai,groq')))),

        // Below this 24h change (in %) there is no move to explain.
        'min_change' => 2,

        // How long one explanation is reused for every visitor.
        'cache_minutes' => 30,

        // Ceilings across all coins. Crawlers visit every coin page, and
        // each visit could otherwise start a paid call. The daily figure
        // also leaves most of Groq's free quota to the news.
        'max_per_minute' => 4,
        'max_per_day' => (int) env('AI_EXPLANATIONS_MAX_PER_DAY', 100),
    ],

];
