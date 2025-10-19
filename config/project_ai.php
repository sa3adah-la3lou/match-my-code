<?php

return [
    'provider' => env('AI_PROVIDER', 'mock'), // openrouter | mock
     'ollama' => [
        'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
        'model'    => env('OLLAMA_MODEL', 'llama3'),
    ],
];
