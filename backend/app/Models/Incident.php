<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    use HasFactory;

    public const STATUS_VERIFIED = 'verified';
    public const STATUS_DISPATCHING = 'dispatching';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_RESPONDING = 'responding';
    public const STATUS_ON_SCENE = 'on_scene';
    public const STATUS_CONTAINED = 'contained';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'incident_number', 'title', 'incident_type', 'priority', 'severity',
        'latitude', 'longitude', 'address', 'barangay', 'landmark', 'status',
        'station_id', 'commander_id', 'verified_by', 'verified_at',
        'assigned_at', 'responding_at', 'on_scene_at', 'contained_at',
        'resolved_at', 'cancelled_at', 'cancellation_reason',
        'public_alert_approved_at', 'public_alert_approved_by',
        'verifier_name_snapshot', 'verifier_role_snapshot', 'verifier_position_snapshot',
        'verifier_station_id_snapshot', 'dispatch_claimed_by',
        'dispatch_claimed_at', 'dispatch_claim_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float', 'longitude' => 'float',
            'verified_at' => 'datetime', 'assigned_at' => 'datetime',
            'responding_at' => 'datetime', 'on_scene_at' => 'datetime',
            'contained_at' => 'datetime', 'resolved_at' => 'datetime',
            'cancelled_at' => 'datetime', 'public_alert_approved_at' => 'datetime',
            'dispatch_claimed_at' => 'datetime',
            'dispatch_claim_expires_at' => 'datetime',
        ];
    }

    public function reports(): HasMany { return $this->hasMany(Report::class)->latest('submitted_at'); }
    public function station(): BelongsTo { return $this->belongsTo(Station::class); }
    public function commander(): BelongsTo { return $this->belongsTo(User::class, 'commander_id'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
    public function assignments(): HasMany { return $this->hasMany(IncidentAssignment::class)->orderBy('assigned_at'); }
    public function statusHistory(): HasMany { return $this->hasMany(IncidentStatusHistory::class)->orderBy('occurred_at'); }
    public function stationAssignments(): HasMany { return $this->hasMany(IncidentStationAssignment::class)->orderBy('assigned_at'); }
    public function dispatchRecommendations(): HasMany { return $this->hasMany(DispatchRecommendation::class)->orderByDesc('score'); }
    public function messages(): HasMany { return $this->hasMany(IncidentMessage::class)->orderBy('created_at'); }
    public function dispatchClaimOwner(): BelongsTo { return $this->belongsTo(User::class, 'dispatch_claimed_by'); }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [self::STATUS_RESOLVED, self::STATUS_CANCELLED]);
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assignments()->where('user_id', $user->id)->whereNull('released_at')->exists();
    }

    public function hasActiveDispatchClaim(): bool
    {
        return $this->dispatch_claimed_by !== null
            && $this->dispatch_claim_expires_at?->isFuture();
    }

    public function dispatchClaimIsOwnedBy(User $user): bool
    {
        return $this->hasActiveDispatchClaim()
            && (int) $this->dispatch_claimed_by === (int) $user->id;
    }
}
