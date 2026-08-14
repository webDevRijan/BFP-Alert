<?php

return [
    'system_defaults' => [
        'app_title' => 'BFP-Alert',
        'support_email' => 'support@bfp-alert.local',
        'support_phone' => '',
        'default_language' => 'en',
        'session_timeout_minutes' => 30,
        'allow_public_registration' => true,
        'login_log_retention_days' => 180,
        'audit_log_retention_days' => 365,
        'account_deletion_delay_days' => 30,
    ],

    'operational_defaults' => [
        'default_alert_radius_m' => 1000,
        'public_alert_requires_manual_approval' => true,
        'public_alert_statuses' => ['verified', 'responding'],
        'verification_reminder_minutes' => 5,
        'assignment_reminder_minutes' => 5,
        'operational_contact_email' => '',
        'operational_contact_phone' => '',
        'default_map_latitude' => 13.3233,
        'default_map_longitude' => 121.3028,
    ],

    'integrations' => [
        'firebase' => [
            'project_id' => env('FIREBASE_PROJECT_ID'),
            'web_vapid_key' => env('FIREBASE_WEB_VAPID_KEY'),
        ],
        'sms' => [
            'provider' => env('SMS_PROVIDER'),
            'api_key' => env('SMS_API_KEY'),
        ],
    ],
];
