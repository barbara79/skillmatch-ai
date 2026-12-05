<?php

return [
    'providers' => [
        'gemini' => [
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'api_key' => env('GEMINI_API_KEY'),
            'timeout' => env('GEMINI_TIMEOUT', 60),
        ],
    ],
];