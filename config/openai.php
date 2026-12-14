<?php

/*
 * Read by openai-php/laravel, which only *publishes* its config and never
 * merges a default. While this file was missing, config('openai.api_key')
 * was always null: OPENAI_API_KEY in .env had no effect and every OpenAI
 * feature silently did nothing.
 */

return [

    // Never write a key here: this file is committed. Set OPENAI_API_KEY in
    // .env. A variable of the same name in the operating system (Windows
    // user variables, the hosting panel) takes precedence over .env.
    'api_key' => env('OPENAI_API_KEY'),

    // Only for accounts with several organizations or projects.
    // `?:` so a blank line in .env means "not set" instead of an empty header.
    'organization' => env('OPENAI_ORGANIZATION') ?: null,
    'project' => env('OPENAI_PROJECT') ?: null,
    'base_uri' => env('OPENAI_BASE_URL') ?: null,

    'request_timeout' => (int) env('OPENAI_REQUEST_TIMEOUT', 20),

    // gpt-4o-mini, hard-coded until now, is shut down on 14 January 2027.
    // OpenAI names gpt-6-luna as its replacement:
    // https://developers.openai.com/api/docs/deprecations
    'model' => env('OPENAI_MODEL') ?: 'gpt-6-luna',

    // none | low | medium | high. Reasoning models spend this before
    // answering, out of the same token budget. Leave OPENAI_REASONING_EFFORT
    // blank for a model that doesn't accept the parameter.
    'reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'low'),

];
