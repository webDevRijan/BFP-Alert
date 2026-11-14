<?php

return [
    'enabled' => env('AI_SERVICE_ENABLED', true),
    'url' => rtrim(env('AI_SERVICE_URL', 'http://127.0.0.1:8100'), '/'),
    'key' => env('AI_SERVICE_KEY'),
    'vercel_protection_bypass' => env('AI_VERCEL_PROTECTION_BYPASS'),
    'preview_integration_test_enabled' => filter_var(
        env('AI_PREVIEW_INTEGRATION_TEST_ENABLED', false),
        FILTER_VALIDATE_BOOLEAN,
    ),
    'timeout' => (int) env('AI_SERVICE_TIMEOUT', 45),
    'connect_timeout' => (int) env('AI_SERVICE_CONNECT_TIMEOUT', 5),

    'model' => [
        'name' => env('AI_MODEL_NAME', 'rabahdev/fire-smoke-yolov8n'),
        'version' => env('AI_MODEL_VERSION', 'best.pt'),
        'source' => env(
            'AI_MODEL_SOURCE',
            'https://huggingface.co/rabahdev/fire-smoke-yolov8n'
        ),
        'license' => env('AI_MODEL_LICENSE', 'AGPL-3.0'),
    ],
];
