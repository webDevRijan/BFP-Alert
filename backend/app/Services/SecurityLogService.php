<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class SecurityLogService
{
    public function login(
        Request $request,
        string $event,
        bool $success,
        ?User $user = null,
        ?string $emailAttempted = null,
        ?string $failureReason = null,
    ): LoginLog {
        return LoginLog::query()->create([
            'user_id' => $user?->id,
            'email_attempted' => $emailAttempted ?? $user?->email,
            'event' => $event,
            'success' => $success,
            'role' => $user?->role,
            'failure_reason' => $failureReason,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'occurred_at' => now(),
        ]);
    }

    public function audit(
        Request $request,
        string $scope,
        string $action,
        string $description,
        ?User $actor = null,
        mixed $auditable = null,
        array $metadata = [],
    ): AuditLog {
        $auditableType = is_object($auditable) ? $auditable::class : null;
        $auditableId = is_object($auditable) && isset($auditable->id)
            ? $auditable->id
            : null;

        return AuditLog::query()->create([
            'user_id' => $actor?->id,
            'scope' => $scope,
            'action' => $action,
            'description' => $description,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'metadata' => Arr::except($metadata, [
                'password',
                'password_confirmation',
                'token',
                'api_key',
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'occurred_at' => now(),
        ]);
    }
}
