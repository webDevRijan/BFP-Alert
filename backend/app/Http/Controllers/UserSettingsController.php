<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletionRequest;
use App\Models\User;
use App\Services\SecurityLogService;
use App\Services\SettingsService;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserSettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly SecurityLogService $securityLogService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $setting = $this->settingsService->user($user);

        return response()->json([
            'settings' => $this->settingsService->userPayload($setting),
            'capabilities' => $this->settingsService->capabilities(),
            'role' => $user->role,
            'deletion_request' => $user->isCitizen()
                ? $this->pendingDeletion($user)
                : null,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'theme' => ['sometimes', Rule::in(['light', 'dark', 'system'])],
            'language' => ['sometimes', Rule::in(['en', 'fil'])],
            'larger_text' => ['sometimes', 'boolean'],
            'reduced_motion' => ['sometimes', 'boolean'],
            'compact_layout' => ['sometimes', 'boolean'],
            'email_notifications' => ['sometimes', 'boolean'],
            'push_notifications' => ['sometimes', 'boolean'],
            'sms_notifications' => ['sometimes', 'boolean'],
            'announcement_notifications' => ['sometimes', 'boolean'],
            'safety_reminders' => ['sometimes', 'boolean'],
            'report_status_notifications' => ['sometimes', 'boolean'],
            'nearby_incident_notifications' => ['sometimes', 'boolean'],
            'nearby_alert_radius_m' => [
                'sometimes',
                'integer',
                Rule::in([500, 1000, 3000, 5000]),
            ],
            'share_location_on_report' => ['sometimes', 'boolean'],
            'use_current_location_while_open' => ['sometimes', 'boolean'],
            'saved_barangay' => ['sometimes', 'nullable', 'string', 'max:150'],
            'assignment_notifications' => ['sometimes', 'boolean'],
            'escalation_notifications' => ['sometimes', 'boolean'],
            'status_reminder_notifications' => ['sometimes', 'boolean'],
            'critical_alert_sound' => ['sometimes', 'boolean'],
            'show_assigned_incidents_first' => ['sometimes', 'boolean'],
            'default_incident_sort' => [
                'sometimes',
                Rule::in(['priority', 'newest', 'oldest']),
            ],
            'default_map_view' => [
                'sometimes',
                Rule::in(['street', 'terrain']),
            ],
        ]);

        $allowed = $this->allowedKeys($user);
        $payload = Arr::only($validated, $allowed);
        $capabilities = $this->settingsService->capabilities();

        if (!$capabilities['push_delivery_available']) {
            $payload['push_notifications'] = false;
        }

        if (!$capabilities['sms_delivery_available']) {
            $payload['sms_notifications'] = false;
        }

        $before = $this->settingsService->userPayload(
            $this->settingsService->user($user)
        );

        $setting = $this->settingsService->saveUser($user, $payload);
        $after = $this->settingsService->userPayload($setting);

        $this->securityLogService->audit(
            $request,
            scope: 'account',
            action: 'personal_settings_updated',
            description: "{$user->email} updated personal settings.",
            actor: $user,
            auditable: $setting,
            metadata: [
                'changed_keys' => array_values(array_keys($payload)),
                'before' => Arr::only($before, array_keys($payload)),
                'after' => Arr::only($after, array_keys($payload)),
            ],
        );

        return response()->json([
            'message' => 'Settings saved successfully.',
            'settings' => $after,
            'capabilities' => $capabilities,
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $setting = $this->settingsService->resetUser($user);

        $this->securityLogService->audit(
            $request,
            scope: 'account',
            action: 'personal_settings_reset',
            description: "{$user->email} reset personal settings.",
            actor: $user,
            auditable: $setting,
        );

        return response()->json([
            'message' => 'Personal settings were reset.',
            'settings' => $this->settingsService->userPayload($setting),
            'capabilities' => $this->settingsService->capabilities(),
        ]);
    }

    public function runtime(): JsonResponse
    {
        return response()->json([
            'runtime' => $this->settingsService->runtime(),
        ]);
    }

    public function signOutOtherDevices(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->getKey();

        if (!$currentTokenId) {
            return response()->json([
                'message' => 'The current authenticated session could not be identified.',
            ], 422);
        }

        $deleted = $user->tokens()
            ->where('id', '!=', $currentTokenId)
            ->delete();

        $this->securityLogService->audit(
            $request,
            scope: 'security',
            action: 'other_sessions_revoked',
            description: "{$user->email} signed out other devices.",
            actor: $user,
            auditable: $user,
            metadata: ['revoked_tokens' => $deleted],
        );

        return response()->json([
            'message' => $deleted > 0
                ? "{$deleted} other session(s) were signed out."
                : 'There were no other active sessions.',
            'revoked_sessions' => $deleted,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $setting = $this->settingsService->user($user);

        $payload = [
            'exported_at' => now()->toISOString(),
            'account' => $user->only([
                'id',
                'name',
                'email',
                'phone',
                'address',
                'role',
                'created_at',
                'last_login_at',
            ]),
            'settings' => $this->settingsService->userPayload($setting),
            'login_history' => $user->loginLogs()
                ->latest('occurred_at')
                ->limit(100)
                ->get()
                ->makeHidden(['user_agent']),
            'note' => 'Incident-report export will be included when the report backend is operational.',
        ];

        $this->securityLogService->audit(
            $request,
            scope: 'account',
            action: 'account_data_exported',
            description: "{$user->email} exported account data.",
            actor: $user,
            auditable: $user,
        );

        $filename = 'bfp-alert-account-'.$user->id.'-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(
            fn () => print json_encode(
                $payload,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            ),
            $filename,
            ['Content-Type' => 'application/json'],
        );
    }

    public function deletionStatus(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'deletion_request' => $this->pendingDeletion($user),
        ]);
    }

    public function requestDeletion(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->pendingDeletion($user)) {
            return response()->json([
                'message' => 'An account deletion request is already pending.',
            ], 409);
        }

        $delay = $this->settingsService->accountDeletionDelayDays();

        $deletion = AccountDeletionRequest::query()->create([
            'user_id' => $user->id,
            'reason' => $validated['reason'] ?? null,
            'status' => AccountDeletionRequest::STATUS_PENDING,
            'requested_at' => now(),
            'scheduled_for' => now()->addDays($delay),
        ]);

        $this->securityLogService->audit(
            $request,
            scope: 'security',
            action: 'account_deletion_requested',
            description: "{$user->email} requested account deletion.",
            actor: $user,
            auditable: $deletion,
            metadata: ['scheduled_for' => $deletion->scheduled_for?->toISOString()],
        );

        return response()->json([
            'message' => 'Your account deletion request was submitted.',
            'deletion_request' => $deletion,
        ], 201);
    }

    public function cancelDeletion(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $deletion = AccountDeletionRequest::query()
            ->where('user_id', $user->id)
            ->where('status', AccountDeletionRequest::STATUS_PENDING)
            ->latest('requested_at')
            ->first();

        if (!$deletion) {
            return response()->json([
                'message' => 'There is no pending account deletion request.',
            ], 404);
        }

        $deletion->update([
            'status' => AccountDeletionRequest::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->securityLogService->audit(
            $request,
            scope: 'security',
            action: 'account_deletion_cancelled',
            description: "{$user->email} cancelled account deletion.",
            actor: $user,
            auditable: $deletion,
        );

        return response()->json([
            'message' => 'The account deletion request was cancelled.',
            'deletion_request' => null,
        ]);
    }

    private function pendingDeletion(User $user): ?AccountDeletionRequest
    {
        return AccountDeletionRequest::query()
            ->where('user_id', $user->id)
            ->where('status', AccountDeletionRequest::STATUS_PENDING)
            ->latest('requested_at')
            ->first();
    }

    private function allowedKeys(User $user): array
    {
        $common = [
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
        ];

        if ($user->isCitizen()) {
            return [
                ...$common,
                'report_status_notifications',
                'nearby_incident_notifications',
                'nearby_alert_radius_m',
                'share_location_on_report',
                'use_current_location_while_open',
                'saved_barangay',
            ];
        }

        if ($user->isBfpOperationalUser()) {
            return [
                ...$common,
                'assignment_notifications',
                'escalation_notifications',
                'status_reminder_notifications',
                'critical_alert_sound',
                'show_assigned_incidents_first',
                'default_incident_sort',
                'default_map_view',
            ];
        }

        return $common;
    }
}
