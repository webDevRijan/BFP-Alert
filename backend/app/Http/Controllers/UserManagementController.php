<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Station;
use App\Services\SecurityLogService;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly SecurityLogService $securityLogService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        if ($actor->isMunicipalBfpAdministrator()) abort_unless($actor->canManageStation($actor->station_id),403,'You are not the designated administrator for this station.');
        $manageableRoles = $actor->manageableRoles();

        $query = User::query()
            ->with('station:id,name,code,municipality_city,province,is_active')
            ->whereIn('role', $manageableRoles)
            ->latest('id');

        if ($actor->isMunicipalBfpAdministrator()) {
            $query->where('station_id', $actor->station_id);
        } elseif ($actor->isProvincialBfpAdministrator() && $actor->province) {
            $query->where(fn ($builder) => $builder
                ->where('province', $actor->province)
                ->orWhereHas('station', fn ($station) => $station->where('province', $actor->province)));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && in_array($request->input('role'), $manageableRoles, true)) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status') && in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $users = $query->paginate(
            min(max((int) $request->input('per_page', 25), 5), 100)
        );

        return response()->json([
            'users' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
            'role_options' => collect($manageableRoles)
                ->map(fn (string $role) => [
                    'value' => $role,
                    'label' => Roles::label($role),
                ])
                ->values(),
        ]);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->ensureManageable($request->user(), $user);

        return response()->json(['user' => $user]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();
        if ($actor->isMunicipalBfpAdministrator()) abort_unless($actor->canManageStation($actor->station_id),403,'You are not the designated administrator for this station.');
        $manageableRoles = $actor->manageableRoles();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'department' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'rank' => ['nullable', 'string', 'max:80'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'province' => ['nullable', 'string', 'max:120'],
            'availability_status' => ['nullable', Rule::in(['available','assigned','off_duty','leave','unavailable'])],
            'role' => ['required', Rule::in($manageableRoles)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->ensureStationScope($actor, $validated['role'], $validated['station_id'] ?? null);

        $user = User::query()->create([
            ...$validated,
            'is_active' => $validated['is_active'] ?? true,
            'province' => $actor->isProvincialBfpAdministrator()
                ? ($actor->province ?: ($validated['province'] ?? null))
                : ($validated['province'] ?? $actor->province),
            'station_id' => $actor->isMunicipalBfpAdministrator()
                ? $actor->station_id
                : ($validated['station_id'] ?? null),
        ]);

        if ($user->role === Roles::MUNICIPAL_BFP_ADMINISTRATOR && $user->station_id) {
            \App\Models\Station::query()->whereKey($user->station_id)->update(['municipal_admin_id'=>$user->id]);
        }

        $this->securityLogService->audit(
            $request,
            scope: 'security',
            action: 'user_created',
            description: "{$actor->email} created {$user->role_label} account {$user->email}.",
            actor: $actor,
            auditable: $user,
            metadata: ['role' => $user->role],
        );

        return response()->json([
            'message' => 'User account created successfully.',
            'user' => $user->load('station:id,name,code,municipality_city,province,is_active'),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        $this->ensureManageable($actor, $user);

        if ($request->has('email')) {
            throw ValidationException::withMessages([
                'email' => ['Login email cannot be changed from account management.'],
            ]);
        }

        if ($request->has('password') || $request->has('password_confirmation')) {
            throw ValidationException::withMessages([
                'password' => ['Administrators cannot change an existing user password. Use the password-reset workflow instead.'],
            ]);
        }

        $manageableRoles = $actor->manageableRoles();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'department' => ['sometimes', 'nullable', 'string', 'max:255'],
            'position' => ['sometimes', 'nullable', 'string', 'max:255'],
            'rank' => ['sometimes', 'nullable', 'string', 'max:80'],
            'station_id' => ['sometimes', 'nullable', 'integer', 'exists:stations,id'],
            'province' => ['sometimes', 'nullable', 'string', 'max:120'],
            'availability_status' => ['sometimes', Rule::in(['available','assigned','off_duty','leave','unavailable'])],
            'role' => ['sometimes', Rule::in($manageableRoles)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->ensureStationScope(
            $actor,
            $validated['role'] ?? $user->role,
            array_key_exists('station_id', $validated) ? $validated['station_id'] : $user->station_id,
        );

        if ($actor->is($user) && array_key_exists('role', $validated) && $validated['role'] !== $user->role) {
            throw ValidationException::withMessages([
                'role' => ['You cannot change your own role.'],
            ]);
        }

        if ($actor->is($user) && array_key_exists('is_active', $validated) && !$validated['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => ['You cannot deactivate your own account.'],
            ]);
        }

        $this->protectLastSystemAdministrator($user, $validated);

        $before = $user->only([
            'name',
            'email',
            'phone',
            'address',
            'department',
            'position',
            'rank',
            'station_id',
            'province',
            'availability_status',
            'role',
            'is_active',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $originalRole = $user->role;
            $originalActive = $user->is_active;

            $user->update($validated);

            Station::query()->where('municipal_admin_id', $user->id)
                ->when($user->role === Roles::MUNICIPAL_BFP_ADMINISTRATOR && $user->station_id, fn ($query) => $query->where('id', '!=', $user->station_id))
                ->update(['municipal_admin_id' => null]);
            if ($user->role === Roles::MUNICIPAL_BFP_ADMINISTRATOR && $user->station_id) {
                Station::query()->whereKey($user->station_id)->update(['municipal_admin_id' => $user->id]);
            }

            if (
                $originalRole !== $user->role
                || ($originalActive && !$user->is_active)
            ) {
                $user->tokens()->delete();
            }
        });

        $after = $user->fresh()->load('station:id,name,code,municipality_city,province,is_active');

        $this->securityLogService->audit(
            $request,
            scope: 'security',
            action: 'user_updated',
            description: "{$actor->email} updated account {$after->email}.",
            actor: $actor,
            auditable: $after,
            metadata: [
                'before' => $before,
                'after' => $after->only(array_keys($before)),
            ],
        );

        return response()->json([
            'message' => 'User account updated successfully.',
            'user' => $after,
        ]);
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        $this->ensureManageable($actor, $user);

        if ($actor->is($user)) {
            throw ValidationException::withMessages([
                'user' => ['You cannot deactivate your own account.'],
            ]);
        }

        $this->protectLastSystemAdministrator($user, [
            'is_active' => !$user->is_active,
        ]);

        $user->update(['is_active' => !$user->is_active]);

        if (!$user->is_active) {
            $user->tokens()->delete();
        }

        $this->securityLogService->audit(
            $request,
            scope: 'security',
            action: $user->is_active ? 'user_activated' : 'user_deactivated',
            description: "{$actor->email} ".($user->is_active ? 'activated' : 'deactivated')." {$user->email}.",
            actor: $actor,
            auditable: $user,
        );

        return response()->json([
            'message' => $user->is_active
                ? 'User account activated.'
                : 'User account deactivated.',
            'user' => $user->fresh()->load('station:id,name,code,municipality_city,province,is_active'),
        ]);
    }

    private function ensureManageable(User $actor, User $target): void
    {
        if (!in_array($target->role, $actor->manageableRoles(), true)) {
            abort(403, 'You are not allowed to manage this user account.');
        }
        if ($actor->isMunicipalBfpAdministrator() && (int)$target->station_id !== (int)$actor->station_id) {
            abort(403, 'Municipal administrators may manage only their own station personnel.');
        }
        if ($actor->isMunicipalBfpAdministrator() && !$actor->canManageStation($actor->station_id)) {
            abort(403, 'You are not the designated administrator for this station.');
        }
        if ($actor->isProvincialBfpAdministrator() && $actor->province && $target->province && $target->province !== $actor->province) {
            abort(403, 'Provincial administrators may manage only accounts in their province.');
        }
    }

    private function ensureStationScope(User $actor, string $targetRole, ?int $stationId): void
    {
        if (in_array($targetRole, [Roles::BFP_PERSONNEL, Roles::MUNICIPAL_BFP_ADMINISTRATOR], true) && !$stationId && !$actor->isMunicipalBfpAdministrator()) {
            throw ValidationException::withMessages(['station_id' => ['Station personnel and municipal administrators must be assigned to a station.']]);
        }

        if (!$stationId) return;
        $station = Station::query()->findOrFail($stationId);
        if ($actor->isProvincialBfpAdministrator() && $actor->province && $station->province !== $actor->province) {
            throw ValidationException::withMessages(['station_id' => ['You may assign accounts only to stations in your province.']]);
        }
        if ($actor->isMunicipalBfpAdministrator() && (int)$actor->station_id !== (int)$station->id) {
            throw ValidationException::withMessages(['station_id' => ['Municipal administrators may assign personnel only to their own station.']]);
        }
    }

    private function protectLastSystemAdministrator(User $target, array $changes): void
    {
        if (!$target->isSystemAdministrator()) {
            return;
        }

        $removesSystemAdmin =
            (array_key_exists('role', $changes) && $changes['role'] !== Roles::SYSTEM_ADMINISTRATOR)
            || (array_key_exists('is_active', $changes) && !$changes['is_active']);

        if (!$removesSystemAdmin) {
            return;
        }

        $activeSystemAdmins = User::query()
            ->where('role', Roles::SYSTEM_ADMINISTRATOR)
            ->where('is_active', true)
            ->count();

        if ($activeSystemAdmins <= 1) {
            throw ValidationException::withMessages([
                'role' => ['The last active system administrator cannot be removed or deactivated.'],
            ]);
        }
    }
}
