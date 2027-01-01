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
        'max_pending_promo_recommendations' => (int) env('SERBAI_MAX_PENDING_PROMOS', 5),
        'price_spike_threshold' => (float) env('SERBAI_PRICE_SPIKE_THRESHOLD', 0.15),
    ],

    'business' => [
        'default_target_margin' => (float) env('SERBAI_DEFAULT_TARGET_MARGIN', 0.30),
        'price_rounding_step' => 500,
    ],

    'payment' => [
        'mdr_rate' => (float) env('SERBAI_QRIS_MDR_RATE', 0.007),
        'qris_expiry_minutes' => (int) env('SERBAI_QRIS_EXPIRY_MINUTES', 15),
        'poll_interval_ms' => (int) env('SERBAI_QRIS_POLL_INTERVAL_MS', 3000),
        'midtrans' => [
            'default_acquirer' => env('MIDTRANS_QRIS_ACQUIRER', 'gopay'),
            'sandbox_base_url' => env('MIDTRANS_SANDBOX_BASE_URL', 'https://api.sandbox.midtrans.com'),
            'production_base_url' => env('MIDTRANS_PRODUCTION_BASE_URL', 'https://api.midtrans.com'),
            'sandbox_simulator_url' => env('MIDTRANS_SANDBOX_SIMULATOR_URL', 'https://simulator.sandbox.midtrans.com/qris/index'),
            'sandbox_server_key' => env('MIDTRANS_SANDBOX_SERVER_KEY'),
            'sandbox_client_key' => env('MIDTRANS_SANDBOX_CLIENT_KEY'),
            'production_server_key' => env('MIDTRANS_PRODUCTION_SERVER_KEY'),
            'production_client_key' => env('MIDTRANS_PRODUCTION_CLIENT_KEY'),
            'webhook_override_url' => env('MIDTRANS_WEBHOOK_OVERRIDE_URL'),
            'auto_webhook_override' => filter_var(env('MIDTRANS_AUTO_WEBHOOK_OVERRIDE', true), FILTER_VALIDATE_BOOLEAN),
            'timeout_seconds' => (int) env('MIDTRANS_TIMEOUT_SECONDS', 15),
        ],
    ],
];
