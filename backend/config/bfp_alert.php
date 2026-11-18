<?php

return [
    // Queue ownership timeouts prevent abandoned claims from blocking emergency work.
    'review_claim_minutes' => (int) env('BFP_REVIEW_CLAIM_MINUTES', 15),
    'dispatch_claim_minutes' => (int) env('BFP_DISPATCH_CLAIM_MINUTES', 20),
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
            // Opt in only after valid server credentials are configured.
            'push_enabled' => (bool) env('FIREBASE_PUSH_ENABLED', false),
            // Relative to the backend/ directory; never store in public/.
            'credentials_path' => env('FIREBASE_CREDENTIALS_PATH', ''),
            // Temporary production self-test: disabled unless explicitly enabled.

            // Explicit notification type => UserSetting preference field.
            // These entries are examples. Confirm actual type strings used
            // by your incident/report workflows before enabling production push.
            // A null preference means only the global push_notifications toggle applies.

            'type_preferences' => [
                // Citizen report notifications
                'report.submitted' => 'report_status_notifications',
                'report.reviewing' => 'report_status_notifications',
                'report.verified' => 'report_status_notifications',
                'report.needs_information' => 'report_status_notifications',
                'report.rejected' => 'report_status_notifications',
                'report.merged' => 'report_status_notifications',

                // Operational BFP notifications
                'report.new_for_review' => null,
                // Fire SOS reaches BFP admins via in-app notifications and opted-in push.
                'sos.fire_alert' => null,

                // Other notification categories
                'report_status' => 'report_status_notifications',
                'nearby_incident' => 'nearby_incident_notifications',
                'assignment' => 'assignment_notifications',
                'escalation' => 'escalation_notifications',
                'status_reminder' => 'status_reminder_notifications',
                'announcement' => 'announcement_notifications',
                'safety_reminder' => 'safety_reminders',
                // Actual announcement event
                'announcement.published' => 'announcement_notifications',

                // Actual incident and dispatch assignment events
                'incident.assigned' => 'assignment_notifications',
                'dispatch.station_assigned' => 'assignment_notifications',
            ],
        ],
        'email' => [
            'enabled' => (bool) env('EMAIL_DELIVERY_ENABLED', false),
            'api_key' => env('BREVO_API_KEY', ''),
            'sender_email' => env('BREVO_SENDER_EMAIL', ''),
            'sender_name' => env('BREVO_SENDER_NAME', 'BFP-Alert'),
            // Conservatively allow only citizen report-status emails.
            'type_preferences' => [
                'report.submitted' => 'report_status_notifications',
                'report.reviewing' => 'report_status_notifications',
                'report.verified' => 'report_status_notifications',
                'report.needs_information' => 'report_status_notifications',
                'report.rejected' => 'report_status_notifications',
                'report.merged' => 'report_status_notifications',
            ],
        ],
        'sms' => [
            'provider' => env('SMS_PROVIDER'),
            'api_key' => env('SMS_API_KEY'),
        ],
    ],
];
