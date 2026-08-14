<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserSetting;
use App\Support\Roles;
use Illuminate\Support\Arr;

class SettingsService
{
    public const SYSTEM_SCOPE = 'system';
    public const OPERATIONAL_SCOPE = 'operational';

    public function user(User $user): UserSetting
    {
        return UserSetting::query()->firstOrCreate(
            ['user_id' => $user->id],
            $this->userDefaults($user->role),
        );
    }

    public function saveUser(User $user, array $settings): UserSetting
    {
        $model = $this->user($user);
        $model->fill(Arr::only($settings, $this->userKeys()));
        $model->save();

        return $model->fresh();
    }

    public function resetUser(User $user): UserSetting
    {
        return UserSetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            $this->userDefaults($user->role),
        )->fresh();
    }

    public function userPayload(UserSetting $setting): array
    {
        return Arr::only($setting->toArray(), $this->userKeys());
    }

    public function userDefaults(string $role): array
    {
        $common = [
            'theme' => 'light',
            'language' => 'en',
            'larger_text' => false,
            'reduced_motion' => false,
            'compact_layout' => false,
            'email_notifications' => true,
            'push_notifications' => false,
            'sms_notifications' => false,
            'announcement_notifications' => true,
            'safety_reminders' => true,
            'report_status_notifications' => false,
            'nearby_incident_notifications' => false,
            'nearby_alert_radius_m' => 1000,
            'share_location_on_report' => false,
            'use_current_location_while_open' => false,
            'saved_barangay' => null,
            'assignment_notifications' => false,
            'escalation_notifications' => false,
            'status_reminder_notifications' => false,
            'critical_alert_sound' => false,
            'show_assigned_incidents_first' => false,
            'default_incident_sort' => 'priority',
            'default_map_view' => 'street',
        ];

        if ($role === Roles::CITIZEN) {
            return array_replace($common, [
                'report_status_notifications' => true,
                'nearby_incident_notifications' => true,
                'share_location_on_report' => true,
            ]);
        }

        if (in_array($role, Roles::operational(), true)) {
            return array_replace($common, [
                'assignment_notifications' => true,
                'escalation_notifications' => true,
                'status_reminder_notifications' => true,
                'critical_alert_sound' => true,
                'show_assigned_incidents_first' => true,
            ]);
        }

        return $common;
    }

    public function profile(string $scope): array
    {
        $defaults = $this->profileDefaults($scope);

        $model = SystemSetting::query()->firstOrCreate(
            ['scope' => $scope],
            ['settings' => []],
        );

        return array_replace($defaults, $model->settings ?? []);
    }

    public function saveProfile(
        string $scope,
        array $settings,
        ?User $actor = null,
    ): array {
        $allowed = array_keys($this->profileDefaults($scope));
        $current = $this->profile($scope);
        $merged = array_replace($current, Arr::only($settings, $allowed));

        SystemSetting::query()->updateOrCreate(
            ['scope' => $scope],
            [
                'settings' => $merged,
                'updated_by' => $actor?->id,
            ],
        );

        return $merged;
    }

    public function resetProfile(string $scope, ?User $actor = null): array
    {
        $defaults = $this->profileDefaults($scope);

        SystemSetting::query()->updateOrCreate(
            ['scope' => $scope],
            [
                'settings' => $defaults,
                'updated_by' => $actor?->id,
            ],
        );

        return $defaults;
    }

    public function publicRegistrationAllowed(): bool
    {
        return (bool) $this->profile(self::SYSTEM_SCOPE)['allow_public_registration'];
    }

    public function runtime(): array
    {
        $system = $this->profile(self::SYSTEM_SCOPE);

        return Arr::only($system, [
            'app_title',
            'support_email',
            'support_phone',
            'default_language',
            'session_timeout_minutes',
            'allow_public_registration',
        ]);
    }

    public function capabilities(): array
    {
        $firebaseProject = config('bfp_alert.integrations.firebase.project_id');
        $firebaseVapid = config('bfp_alert.integrations.firebase.web_vapid_key');
        $smsProvider = config('bfp_alert.integrations.sms.provider');
        $smsKey = config('bfp_alert.integrations.sms.api_key');
        $mailer = config('mail.default');

        return [
            'email_delivery_available' => !in_array($mailer, [null, 'log', 'array'], true),
            'push_delivery_available' => filled($firebaseProject) && filled($firebaseVapid),
            'sms_delivery_available' => filled($smsProvider) && filled($smsKey),
            'firebase_configured' => filled($firebaseProject) && filled($firebaseVapid),
            'sms_configured' => filled($smsProvider) && filled($smsKey),
            'gemini_configured' => filled(config('services.gemini.key')),
            'map_service_configured' => true,
        ];
    }

    public function accountDeletionDelayDays(): int
    {
        return (int) $this->profile(self::SYSTEM_SCOPE)['account_deletion_delay_days'];
    }

    public function userKeys(): array
    {
        return [
            'theme',
            'language',
            'larger_text',
            'reduced_motion',
            'compact_layout',
            'email_notifications',
            'push_notifications',
            'sms_notifications',
            'announcement_notifications',
            'safety_reminders',
            'report_status_notifications',
            'nearby_incident_notifications',
            'nearby_alert_radius_m',
            'share_location_on_report',
            'use_current_location_while_open',
            'saved_barangay',
            'assignment_notifications',
            'escalation_notifications',
            'status_reminder_notifications',
            'critical_alert_sound',
            'show_assigned_incidents_first',
            'default_incident_sort',
            'default_map_view',
        ];
    }

    private function profileDefaults(string $scope): array
    {
        return match ($scope) {
            self::SYSTEM_SCOPE => config('bfp_alert.system_defaults', []),
            self::OPERATIONAL_SCOPE => config('bfp_alert.operational_defaults', []),
            default => [],
        };
    }
}
