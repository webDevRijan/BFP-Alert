<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Support\Roles;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LogController extends Controller
{
    private const EXPORT_LIMIT = 5000;

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $filters = $this->filters($request);
        $showAll = $actor->isSystemAdministrator();
        $combined = $this->combinedQuery($filters, $showAll);

        $summary = $this->summary(clone $combined);
        $generatedAt = now()->toIso8601String();

        if ($filters['export']) {
            $total = (clone $combined)->count();
            $items = (clone $combined)
                ->orderByDesc('timestamp')
                ->orderByDesc('source_id')
                ->limit(self::EXPORT_LIMIT)
                ->get()
                ->map(fn (object $row) => $this->mapCombinedLog($row))
                ->values();

            return response()->json([
                'generated_at' => $generatedAt,
                'logs' => $items,
                'summary' => $summary,
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $items->count(),
                    'total' => $total,
                    'from' => $items->isEmpty() ? null : 1,
                    'to' => $items->count(),
                    'visibility' => $this->visibilityLabel($showAll),
                    'export_limit' => self::EXPORT_LIMIT,
                    'export_truncated' => $total > self::EXPORT_LIMIT,
                ],
                'filter_options' => $this->filterOptions($showAll),
            ]);
        }

        $perPage = $filters['per_page'];
        $page = $filters['page'];
        $paginator = (clone $combined)
            ->orderByDesc('timestamp')
            ->orderByDesc('source_id')
            ->paginate($perPage, ['*'], 'page', $page);

        $items = collect($paginator->items())
            ->map(fn (object $row) => $this->mapCombinedLog($row))
            ->values();

        return response()->json([
            'generated_at' => $generatedAt,
            'logs' => $items,
            'summary' => $summary,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => max($paginator->lastPage(), 1),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'visibility' => $this->visibilityLabel($showAll),
            ],
            'filter_options' => $this->filterOptions($showAll),
        ]);
    }

    public function myLoginHistory(Request $request): JsonResponse
    {
        $logs = LoginLog::query()
            ->with('user:id,name,email')
            ->where('user_id', $request->user()->id)
            ->latest('occurred_at')
            ->limit(100)
            ->get()
            ->map(fn (LoginLog $log) => [
                'id' => "login-{$log->id}",
                'category' => 'login',
                'type' => $this->loginType($log->success, $log->event),
                'action' => $log->event,
                'message' => $this->loginMessage($log->event),
                'user' => $log->user?->name ?? $log->email_attempted ?? 'Unknown account',
                'email' => $log->user?->email ?? $log->email_attempted,
                'role' => $log->role,
                'role_label' => $log->role ? Roles::label($log->role) : 'Unknown',
                'ip' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'timestamp' => $log->occurred_at?->toIso8601String(),
                'metadata' => [
                    'success' => $log->success,
                    'failure_reason' => $log->failure_reason,
                ],
            ]);

        return response()->json(['logs' => $logs]);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(['all', 'login', 'audit'])],
            'role' => ['nullable', 'string', 'max:80'],
            'event' => ['nullable', 'string', 'max:120'],
            'success' => ['nullable', Rule::in(['true', 'false', true, false, 1, 0, '1', '0'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
            'export' => ['nullable', 'boolean'],
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'category' => $validated['category'] ?? 'all',
            'role' => $validated['role'] ?? null,
            'event' => trim((string) ($validated['event'] ?? '')),
            'success' => array_key_exists('success', $validated)
                ? filter_var($validated['success'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'page' => max((int) ($validated['page'] ?? 1), 1),
            'per_page' => min(max((int) ($validated['per_page'] ?? 50), 10), 100),
            'export' => (bool) ($validated['export'] ?? false),
        ];
    }

    private function combinedQuery(array $filters, bool $showAll): QueryBuilder
    {
        $category = $filters['category'];

        if ($category === 'login') {
            return DB::query()->fromSub($this->loginQuery($filters, $showAll), 'combined_logs');
        }

        if ($category === 'audit') {
            return DB::query()->fromSub($this->auditQuery($filters, $showAll), 'combined_logs');
        }

        $login = $this->loginQuery($filters, $showAll);
        $audit = $this->auditQuery($filters, $showAll);

        return DB::query()->fromSub($login->unionAll($audit), 'combined_logs');
    }

    private function loginQuery(array $filters, bool $showAll): QueryBuilder
    {
        $query = DB::table('login_logs as logs')
            ->leftJoin('users as users', 'users.id', '=', 'logs.user_id')
            ->select([
                DB::raw("CONCAT('login-', logs.id) as id"),
                'logs.id as source_id',
                DB::raw("'login' as category"),
                DB::raw("CASE WHEN logs.success = 1 AND logs.event IN ('login_success','registration_login','social_login_success','logout') THEN 'info' ELSE 'warning' END as type"),
                'logs.event as action',
                DB::raw('NULL as scope'),
                DB::raw('NULL as description'),
                'logs.success as success',
                'logs.failure_reason as failure_reason',
                'logs.email_attempted as email_attempted',
                'logs.role as role',
                'users.name as user_name',
                'users.email as user_email',
                'logs.ip_address as ip',
                'logs.user_agent as user_agent',
                'logs.occurred_at as timestamp',
                DB::raw('NULL as metadata'),
                DB::raw('NULL as auditable_type'),
                DB::raw('NULL as auditable_id'),
            ]);

        if (!$showAll) {
            $query->whereIn('logs.role', Roles::operational());
        }

        if ($filters['event'] !== '') {
            $query->where('logs.event', $filters['event']);
        }

        if ($filters['role']) {
            $query->where('logs.role', $filters['role']);
        }

        if ($filters['success'] !== null) {
            $query->where('logs.success', $filters['success']);
        }

        $this->applyCommonQueryFilters(
            $query,
            $filters,
            'logs.occurred_at',
            ['logs.email_attempted', 'logs.ip_address', 'users.name', 'users.email', 'logs.event', 'logs.failure_reason'],
        );

        return $query;
    }

    private function auditQuery(array $filters, bool $showAll): QueryBuilder
    {
        $query = DB::table('audit_logs as logs')
            ->leftJoin('users as users', 'users.id', '=', 'logs.user_id')
            ->select([
                DB::raw("CONCAT('audit-', logs.id) as id"),
                'logs.id as source_id',
                DB::raw("'audit' as category"),
                DB::raw("CASE WHEN logs.scope = 'security' THEN 'warning' ELSE 'info' END as type"),
                'logs.action as action',
                'logs.scope as scope',
                'logs.description as description',
                DB::raw('NULL as success'),
                DB::raw('NULL as failure_reason'),
                DB::raw('NULL as email_attempted'),
                'users.role as role',
                'users.name as user_name',
                'users.email as user_email',
                'logs.ip_address as ip',
                'logs.user_agent as user_agent',
                'logs.occurred_at as timestamp',
                'logs.metadata as metadata',
                'logs.auditable_type as auditable_type',
                'logs.auditable_id as auditable_id',
            ]);

        if (!$showAll) {
            $query->where(function (QueryBuilder $builder) {
                $builder
                    ->where('logs.scope', 'operational')
                    ->orWhereIn('users.role', Roles::operational());
            });
        }

        if ($filters['event'] !== '') {
            $query->where('logs.action', $filters['event']);
        }

        if ($filters['role']) {
            $query->where('users.role', $filters['role']);
        }

        $this->applyCommonQueryFilters(
            $query,
            $filters,
            'logs.occurred_at',
            ['logs.description', 'logs.ip_address', 'users.name', 'users.email', 'logs.action', 'logs.scope'],
        );

        return $query;
    }

    /** @param array<int, string> $searchColumns */
    private function applyCommonQueryFilters(
        QueryBuilder $query,
        array $filters,
        string $dateColumn,
        array $searchColumns,
    ): void {
        if ($filters['date_from']) {
            $query->whereDate($dateColumn, '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate($dateColumn, '<=', $filters['date_to']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function (QueryBuilder $builder) use ($search, $searchColumns) {
                foreach ($searchColumns as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $builder->{$method}($column, 'like', "%{$search}%");
                }
            });
        }
    }

    /** @return array<string, int> */
    private function summary(QueryBuilder $combined): array
    {
        $row = DB::query()
            ->fromSub($combined, 'log_summary')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN category = 'login' THEN 1 ELSE 0 END) as login_logs")
            ->selectRaw("SUM(CASE WHEN category = 'audit' THEN 1 ELSE 0 END) as audit_logs")
            ->selectRaw("SUM(CASE WHEN type = 'warning' THEN 1 ELSE 0 END) as warning_events")
            ->selectRaw("COUNT(DISTINCT COALESCE(user_email, email_attempted)) as unique_actors")
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'login_logs' => (int) ($row->login_logs ?? 0),
            'audit_logs' => (int) ($row->audit_logs ?? 0),
            'warning_events' => (int) ($row->warning_events ?? 0),
            'unique_actors' => (int) ($row->unique_actors ?? 0),
        ];
    }

    /** @return array<string, mixed> */
    private function mapCombinedLog(object $row): array
    {
        $metadata = $row->category === 'login'
            ? [
                'success' => $row->success === null ? null : (bool) $row->success,
                'failure_reason' => $row->failure_reason,
            ]
            : $this->decodeMetadata($row->metadata ?? null);

        return [
            'id' => $row->id,
            'category' => $row->category,
            'type' => $row->type,
            'action' => $row->action,
            'scope' => $row->scope,
            'message' => $row->category === 'login'
                ? $this->loginMessage((string) $row->action)
                : ($row->description ?: 'Audit event recorded.'),
            'user' => $row->user_name ?? $row->email_attempted ?? 'System',
            'email' => $row->user_email ?? $row->email_attempted,
            'role' => $row->role,
            'role_label' => $row->role ? Roles::label((string) $row->role) : 'System',
            'ip' => $row->ip,
            'user_agent' => $row->user_agent,
            'timestamp' => $row->timestamp ? Carbon::parse($row->timestamp)->toIso8601String() : null,
            'auditable_type' => $row->auditable_type,
            'auditable_id' => $row->auditable_id,
            'metadata' => $this->sanitizeMetadata($metadata),
        ];
    }

    /** @return array<string, mixed> */
    private function filterOptions(bool $showAll): array
    {
        $roles = $showAll
            ? array_values(array_unique([...Roles::all(), Roles::LEGACY_BFP_ADMINISTRATOR]))
            : Roles::operational();

        return [
            'roles' => collect($roles)
                ->map(fn (string $role) => ['value' => $role, 'label' => Roles::label($role)])
                ->values(),
            'categories' => ['all', 'login', 'audit'],
        ];
    }

    private function visibilityLabel(bool $showAll): string
    {
        return $showAll
            ? 'All authentication, security, and audit logs'
            : 'BFP operational and BFP account logs only';
    }

    private function loginType(bool|int|string|null $success, string $event): string
    {
        return filter_var($success, FILTER_VALIDATE_BOOLEAN)
            && in_array($event, ['login_success', 'registration_login', 'social_login_success', 'logout'], true)
                ? 'info'
                : 'warning';
    }

    private function loginMessage(string $event): string
    {
        return match ($event) {
            'login_success' => 'User logged in successfully.',
            'registration_login' => 'Citizen registered and logged in.',
            'social_login_success' => 'Signed in successfully with a social account.',
            'logout' => 'User logged out.',
            'login_blocked' => 'Login was blocked because the account is inactive.',
            'login_denied' => 'Login was denied because the portal did not allow the account role.',
            default => 'Login attempt failed.',
        };
    }

    /** @return array<string, mixed> */
    private function decodeMetadata(mixed $metadata): array
    {
        if (is_array($metadata)) {
            return $metadata;
        }

        if (is_object($metadata)) {
            return (array) $metadata;
        }

        if (is_string($metadata) && $metadata !== '') {
            $decoded = json_decode($metadata, true);
            return is_array($decoded) ? $decoded : ['value' => $metadata];
        }

        return [];
    }

    private function sanitizeMetadata(mixed $value, ?string $key = null): mixed
    {
        $normalizedKey = strtolower((string) $key);
        $sensitive = [
            'password', 'password_confirmation', 'token', 'access_token', 'refresh_token',
            'secret', 'api_key', 'apikey', 'authorization', 'cookie', 'set-cookie',
            'client_secret', 'private_key',
        ];

        foreach ($sensitive as $needle) {
            if ($normalizedKey !== '' && str_contains($normalizedKey, $needle)) {
                return '[REDACTED]';
            }
        }

        if (is_array($value)) {
            $sanitized = [];
            foreach ($value as $childKey => $childValue) {
                $sanitized[$childKey] = $this->sanitizeMetadata($childValue, (string) $childKey);
            }
            return $sanitized;
        }

        if (is_object($value)) {
            return $this->sanitizeMetadata((array) $value, $key);
        }

        return $value;
    }
}
