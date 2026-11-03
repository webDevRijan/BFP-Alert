<?php

namespace App\Models;

use App\Support\Roles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'password_login_enabled',
        'role',
        'phone',
        'address',
        'department',
        'position',
        'station_id',
        'rank',
        'availability_status',
        'province',
        'is_active',
        'last_login_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'role_label',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_login_enabled' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function chatConversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class);
    }


    public function setting(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    public function accountDeletionRequests(): HasMany
    {
        return $this->hasMany(AccountDeletionRequest::class);
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function hasLocalPassword(): bool
    {
        return (bool) $this->getAttribute('password_login_enabled');
    }

    public function getHasLocalPasswordAttribute(): bool
    {
        return $this->hasLocalPassword();
    }

    public function getSocialProvidersAttribute(): array
    {
        $accounts = $this->relationLoaded('socialAccounts')
            ? $this->socialAccounts
            : $this->socialAccounts()->get(['provider']);

        return $accounts
            ->pluck('provider')
            ->filter(fn ($provider) => is_string($provider) && $provider !== '')
            ->unique()
            ->values()
            ->all();
    }

    public function getAuthMethodsAttribute(): array
    {
        return [
            'password' => $this->hasLocalPassword(),
            'social' => $this->social_providers,
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_user_id');
    }

    public function incidentAssignments(): HasMany
    {
        return $this->hasMany(IncidentAssignment::class);
    }

    public function stationAssignmentsAccepted(): HasMany
    {
        return $this->hasMany(IncidentStationAssignment::class, 'accepted_by');
    }

    public function incidentMessages(): HasMany
    {
        return $this->hasMany(IncidentMessage::class, 'sender_id');
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function notificationDevices(): HasMany
    {
        return $this->hasMany(NotificationDevice::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    public function isCitizen(): bool
    {
        return $this->hasRole(Roles::CITIZEN);
    }

    public function isBfpPersonnel(): bool
    {
        return $this->hasRole(Roles::BFP_PERSONNEL);
    }

    public function isBfpAdministrator(): bool
    {
        return $this->hasAnyRole([
            Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            Roles::PROVINCIAL_OPERATIONS_ADMIN,
            Roles::PROVINCIAL_BFP_ADMINISTRATOR,
            Roles::LEGACY_BFP_ADMINISTRATOR,
        ]);
    }

    public function isMunicipalBfpAdministrator(): bool
    {
        return $this->hasAnyRole([
            Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            Roles::LEGACY_BFP_ADMINISTRATOR,
        ]);
    }

    public function isProvincialOperationsAdmin(): bool
    {
        return $this->hasRole(Roles::PROVINCIAL_OPERATIONS_ADMIN);
    }

    public function isProvincialBfpAdministrator(): bool
    {
        return $this->hasRole(Roles::PROVINCIAL_BFP_ADMINISTRATOR);
    }

    public function canVerifyReports(): bool
    {
        return $this->hasAnyRole(Roles::reportVerifiers());
    }

    public function canCoordinateProvincialDispatch(): bool
    {
        return $this->hasAnyRole(Roles::provincialDispatchers());
    }

    public function canManageStation(?int $stationId = null): bool
    {
        if ($this->isProvincialBfpAdministrator()) {
            return true;
        }

        $targetStation = $stationId ?? ($this->station_id ? (int)$this->station_id : null);
        if (!$this->isMunicipalBfpAdministrator() || $targetStation === null) {
            return false;
        }

        return (int) $this->station_id === (int) $targetStation;
    }

    public function isSystemAdministrator(): bool
    {
        return $this->hasRole(Roles::SYSTEM_ADMINISTRATOR);
    }

    public function isBfpOperationalUser(): bool
    {
        return $this->hasAnyRole(Roles::operational());
    }

    public function isAdminSideUser(): bool
    {
        return $this->hasAnyRole(Roles::adminSide());
    }

    public function manageableRoles(): array
    {
        $role=$this->getAttribute('role');
        return is_string($role) && $role !== '' ? Roles::manageableBy($role) : [];
    }

    public function getRoleLabelAttribute(): string
    {
        $role=$this->getAttribute('role');
        return is_string($role) && $role !== ''
            ? Roles::label($role)
            : 'Unknown Role';
    }

    public function getPermissionsAttribute(): array
    {
        $role=$this->getAttribute('role');
        return is_string($role) && $role !== ''
            ? Roles::permissions($role)
            : [];
    }
}
