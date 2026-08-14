<?php

namespace App\Http\Controllers;

use App\Services\SecurityLogService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SystemSettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly SecurityLogService $securityLogService,
    ) {
    }

    public function show(): JsonResponse
    {
        return response()->json([
            'settings' => $this->settingsService->profile(
                SettingsService::SYSTEM_SCOPE
            ),
            'integrations' => $this->settingsService->capabilities(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'app_title' => ['sometimes', 'string', 'max:100'],
            'support_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'support_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'default_language' => ['sometimes', Rule::in(['en', 'fil'])],
            'session_timeout_minutes' => ['sometimes', 'integer', 'min:5', 'max:480'],
            'allow_public_registration' => ['sometimes', 'boolean'],
            'login_log_retention_days' => ['sometimes', 'integer', 'min:30', 'max:730'],
            'audit_log_retention_days' => ['sometimes', 'integer', 'min:90', 'max:2555'],
            'account_deletion_delay_days' => ['sometimes', 'integer', 'min:7', 'max:90'],
        ]);

        $before = $this->settingsService->profile(
            SettingsService::SYSTEM_SCOPE
        );

        $settings = $this->settingsService->saveProfile(
            SettingsService::SYSTEM_SCOPE,
            $validated,
            $request->user(),
        );

        $this->securityLogService->audit(
            $request,
            scope: 'system',
            action: 'system_settings_updated',
            description: "{$request->user()->email} updated system settings.",
            actor: $request->user(),
            metadata: [
                'before' => $before,
                'after' => $settings,
            ],
        );

        return response()->json([
            'message' => 'System settings saved.',
            'settings' => $settings,
            'integrations' => $this->settingsService->capabilities(),
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $settings = $this->settingsService->resetProfile(
            SettingsService::SYSTEM_SCOPE,
            $request->user(),
        );

        $this->securityLogService->audit(
            $request,
            scope: 'system',
            action: 'system_settings_reset',
            description: "{$request->user()->email} reset system settings.",
            actor: $request->user(),
        );

        return response()->json([
            'message' => 'System settings were reset.',
            'settings' => $settings,
            'integrations' => $this->settingsService->capabilities(),
        ]);
    }
}
