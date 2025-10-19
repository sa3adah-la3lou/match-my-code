<?php
// config/ai.php
return [
    'openrouter' => [
        'base_url'   => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'api_key'    => env('OPENROUTER_API_KEY'), // تأكدي تضيفيه بالـ .env
        'model'      => env('OPENROUTER_MODEL', 'openai/gpt-oss-120b:free'),
        // هذول لل headers (اختياري بس جيدين):
        'referer'    => env('OPENROUTER_REFERER', config('app.url')),
        'title'      => env('OPENROUTER_TITLE', config('app.name', 'MatchMyCode')),
    ],
    'gen' => [
        'max_tokens'  => env('AI_MAX_TOKENS', 800),
        'temperature' => env('AI_TEMPERATURE', 0.8),
        'top_p'       => env('AI_TOP_P', 0.9),
    ],
];
