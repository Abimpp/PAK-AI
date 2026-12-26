<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'fallback_models' => [
            'gemini-3.5-flash-lite',
            'gemini-flash-lite-latest',
            'gemini-flash-latest',
        ],
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT', 40),
    ],

    'ai' => [
        'max_pending_promo_recommendations' => (int) env('PAKAI_MAX_PENDING_PROMOS', 5),
        'price_spike_threshold' => (float) env('PAKAI_PRICE_SPIKE_THRESHOLD', 0.15),
    ],

    'business' => [
        'default_target_margin' => (float) env('PAKAI_DEFAULT_TARGET_MARGIN', 0.30),
        'price_rounding_step' => 500,
    ],
];
