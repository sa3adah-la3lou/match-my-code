<?php

// config/ai.php
return [
    'openrouter' => [
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'api_key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'meta-llama/llama-3.1-8b-instruct:free'),

        // قائمة fallback (CSV في .env)
        'fallback_models' => array_filter(array_map('trim', explode(',', env('OPENROUTER_FALLBACK_MODELS',
            'google/gemma-2-9b-it:free,mistralai/mistral-7b-instruct:free'
        )))),

        // للتحكم بالـ SSL verify (true | false | path/to/cacert.pem)
        'verify' => env('AI_OPENROUTER_VERIFY', true),
        'referer' => env('OPENROUTER_REFERER', config('app.url')),
        'title' => env('OPENROUTER_TITLE', config('app.name', 'MatchMyCode')),
    ],
    'gen' => [
        'max_tokens' => env('AI_MAX_TOKENS', 800),
        'temperature' => env('AI_TEMPERATURE', 0.4),
        'top_p' => env('AI_TOP_P', 0.9),
    ],
];
