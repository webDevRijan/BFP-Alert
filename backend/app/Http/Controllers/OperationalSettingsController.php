<?php

namespace App\Http\Controllers;

use App\Services\SecurityLogService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OperationalSettingsController extends Controller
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
                SettingsService::OPERATIONAL_SCOPE
            ),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'default_alert_radius_m' => [
                'sometimes',
                'integer',
                Rule::in([500, 1000, 3000, 5000]),
            ],
            'public_alert_requires_manual_approval' => ['sometimes', 'boolean'],
            'public_alert_statuses' => ['sometimes', 'array', 'min:1'],
            'public_alert_statuses.*' => [
                Rule::in(['verified', 'responding', 'contained']),
            ],
            'verification_reminder_minutes' => ['sometimes', 'integer', 'min:1', 'max:240'],
            'assignment_reminder_minutes' => ['sometimes', 'integer', 'min:1', 'max:240'],
            'operational_contact_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'operational_contact_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'default_map_latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'default_map_longitude' => ['sometimes', 'numeric', 'between:-180,180'],
        ]);

        $before = $this->settingsService->profile(
            SettingsService::OPERATIONAL_SCOPE
        );

        $settings = $this->settingsService->saveProfile(
            SettingsService::OPERATIONAL_SCOPE,
            $validated,
            $request->user(),
        );

        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'operational_settings_updated',
            description: "{$request->user()->email} updated operational settings.",
            actor: $request->user(),
            metadata: [
                'before' => $before,
                'after' => $settings,
            ],
        );

        return response()->json([
            'message' => 'Operational settings saved.',
            'settings' => $settings,
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $settings = $this->settingsService->resetProfile(
            SettingsService::OPERATIONAL_SCOPE,
            $request->user(),
        );

        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'operational_settings_reset',
            description: "{$request->user()->email} reset operational settings.",
            actor: $request->user(),
        );

        return response()->json([
            'message' => 'Operational settings were reset.',
            'settings' => $settings,
        ]);
    }
}
