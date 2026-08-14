<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LoginLog;
use App\Support\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $category = $request->input('category', 'all');
        $limit = min(max((int) $request->input('limit', 300), 25), 1000);

        $logs = collect();

        if (in_array($category, ['all', 'login'], true)) {
            $logs = $logs->concat(
                $this->loginLogs($request, $actor->isSystemAdministrator(), $limit)
            );
        }

        if (in_array($category, ['all', 'audit'], true)) {
            $logs = $logs->concat(
                $this->auditLogs($request, $actor->isSystemAdministrator(), $limit)
            );
        }

        $logs = $logs
            ->sortByDesc('timestamp')
            ->values();

        $perPage = min(max((int) $request->input('per_page', 50), 10), 100);
        $page = max((int) $request->input('page', 1), 1);
        $total = $logs->count();
        $items = $logs->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'logs' => $items,
            'meta' => [
                'current_page' => $page,
                'last_page' => max((int) ceil($total / $perPage), 1),
                'per_page' => $perPage,
                'total' => $total,
                'visibility' => $actor->isSystemAdministrator()
                    ? 'All authentication, security, and audit logs'
                    : 'BFP operational and BFP account logs only',
            ],
        ]);
    }

    public function myLoginHistory(Request $request): JsonResponse
    {
        $logs = LoginLog::query()
            ->where('user_id', $request->user()->id)
            ->latest('occurred_at')
            ->limit(100)
            ->get()
            ->map(fn (LoginLog $log) => $this->mapLoginLog($log));

        return response()->json(['logs' => $logs]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function loginLogs(Request $request, bool $showAll, int $limit): Collection
    {
        $query = LoginLog::query()->with('user');

        if (!$showAll) {
            $query->whereIn('role', Roles::operational());
        }

        $this->applyLoginFilters($query, $request);

        return $query
            ->latest('occurred_at')
            ->limit($limit)
            ->get()
            ->map(fn (LoginLog $log) => $this->mapLoginLog($log));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function auditLogs(Request $request, bool $showAll, int $limit): Collection
    {
        $query = AuditLog::query()->with('user');

        if (!$showAll) {
            $query->where(function (Builder $builder) {
                $builder
                    ->where('scope', 'operational')
                    ->orWhereHas('user', fn (Builder $userQuery) =>
                        $userQuery->whereIn('role', Roles::operational())
                    );
            });
        }

        if ($request->filled('event')) {
            $query->where('action', $request->input('event'));
        }

        if ($request->filled('role')) {
            $role = $request->input('role');
            $query->whereHas('user', fn (Builder $builder) =>
                $builder->where('role', $role)
            );
        }

        $this->applyCommonFilters($query, $request, 'description');

        return $query
            ->latest('occurred_at')
            ->limit($limit)
            ->get()
            ->map(function (AuditLog $log) {
                $role = $log->user?->role;

                return [
                    'id' => "audit-{$log->id}",
                    'category' => 'audit',
                    'type' => $log->scope === 'security' ? 'warning' : 'info',
                    'action' => $log->action,
                    'message' => $log->description,
                    'user' => $log->user?->name ?? 'System',
                    'email' => $log->user?->email,
                    'role' => $role,
                    'role_label' => $role ? Roles::label($role) : 'System',
                    'ip' => $log->ip_address,
                    'user_agent' => $log->user_agent,
                    'timestamp' => $log->occurred_at?->toISOString(),
                    'metadata' => $log->metadata,
                ];
            });
    }

    private function applyLoginFilters(Builder $query, Request $request): void
    {
        if ($request->filled('event')) {
            $query->where('event', $request->input('event'));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('success')) {
            $query->where('success', filter_var(
                $request->input('success'),
                FILTER_VALIDATE_BOOLEAN
            ));
        }

        $this->applyCommonFilters($query, $request, 'email_attempted');
    }

    private function applyCommonFilters(
        Builder $query,
        Request $request,
        string $searchColumn,
    ): void {
        if ($request->filled('date_from')) {
            $query->whereDate('occurred_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('occurred_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $builder) use ($search, $searchColumn) {
                $builder
                    ->where($searchColumn, 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }
    }

    /** @return array<string, mixed> */
    private function mapLoginLog(LoginLog $log): array
    {
        $successfulEvent = $log->success && in_array(
            $log->event,
            ['login_success', 'registration_login', 'logout'],
            true
        );

        return [
            'id' => "login-{$log->id}",
            'category' => 'login',
            'type' => $successfulEvent ? 'info' : 'warning',
            'action' => $log->event,
            'message' => $this->loginMessage($log),
            'user' => $log->user?->name ?? $log->email_attempted ?? 'Unknown account',
            'email' => $log->user?->email ?? $log->email_attempted,
            'role' => $log->role,
            'role_label' => $log->role ? Roles::label($log->role) : 'Unknown',
            'ip' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'timestamp' => $log->occurred_at?->toISOString(),
            'metadata' => [
                'success' => $log->success,
                'failure_reason' => $log->failure_reason,
            ],
        ];
    }

    private function loginMessage(LoginLog $log): string
    {
        return match ($log->event) {
            'login_success' => 'User logged in successfully.',
            'registration_login' => 'Citizen registered and logged in.',
            'logout' => 'User logged out.',
            'login_blocked' => 'Login was blocked because the account is inactive.',
            'login_denied' => 'Login was denied because the portal did not allow the account role.',
            default => 'Login attempt failed.',
        };
    }
}
