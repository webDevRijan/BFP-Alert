<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Report extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_NEEDS_INFORMATION = 'needs_information';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_DUPLICATE = 'duplicate';

    protected $fillable = [
        'reference_number', 'reporter_user_id', 'source', 'reporter_name',
        'reporter_phone', 'reporter_email', 'title', 'incident_type',
        'description', 'severity_reported', 'people_at_risk',
        'people_at_risk_details', 'latitude', 'longitude', 'address',
        'province', 'municipality_city', 'municipality_psgc_code',
        'barangay', 'barangay_psgc_code', 'landmark',
        'location_source', 'location_accuracy', 'geocoding_status',
        'geocoding_provider', 'geocoding_query', 'geocoded_at',
        'verification_status', 'reviewed_by',
        'reviewed_at', 'verified_by', 'verified_at', 'rejection_reason',
        'information_request', 'additional_information',
        'duplicate_of_report_id', 'incident_id', 'station_id', 'is_primary',
        'submitted_at', 'original_reported_at', 'ip_address',
        'client_submission_id', 'offline_created_at', 'synced_at',
        'review_claimed_at', 'review_claim_expires_at',
        'review_name_snapshot', 'review_role_snapshot', 'review_position_snapshot',
        'review_station_id_snapshot', 'decision_by', 'decision_action',
        'decision_name_snapshot', 'decision_role_snapshot', 'decision_position_snapshot',
        'decision_station_id_snapshot', 'decision_at',
    ];

    protected function casts(): array
    {
        return [
            'people_at_risk' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'reviewed_at' => 'datetime',
            'verified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'original_reported_at' => 'datetime',
            'offline_created_at' => 'datetime',
            'synced_at' => 'datetime',
            'geocoded_at' => 'datetime',
            'is_primary' => 'boolean',
            'review_claimed_at' => 'datetime',
            'review_claim_expires_at' => 'datetime',
            'decision_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_user_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
    public function decisionMaker(): BelongsTo { return $this->belongsTo(User::class, 'decision_by'); }
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
    public function incident(): BelongsTo { return $this->belongsTo(Incident::class); }
    public function duplicateOf(): BelongsTo { return $this->belongsTo(Report::class, 'duplicate_of_report_id'); }
    public function media(): HasMany { return $this->hasMany(ReportMedia::class)->latest('id'); }
    public function statusHistory(): HasMany { return $this->hasMany(ReportStatusHistory::class)->orderBy('occurred_at'); }
    public function aiAssessments(): HasMany
    {
        return $this->hasMany(ReportAiAssessment::class)->latest('id');
    }

    public function currentAiAssessment(): HasOne
    {
        return $this->hasOne(ReportAiAssessment::class)
            ->where('is_current', true)
            ->latestOfMany();
    }


    public function scopeOperational(Builder $query): Builder
    {
        return $query->where('verification_status', '!=', self::STATUS_DRAFT);
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('reporter_user_id', $user->id);
    }

    public function isEditableByCitizen(): bool
    {
        return in_array($this->verification_status, [
            self::STATUS_DRAFT,
            self::STATUS_NEEDS_INFORMATION,
        ], true);
    }

    public function hasActiveReviewClaim(): bool
    {
        return $this->reviewed_by !== null
            && $this->review_claim_expires_at?->isFuture();
    }

    public function reviewClaimIsOwnedBy(User $user): bool
    {
        return $this->hasActiveReviewClaim()
            && (int) $this->reviewed_by === (int) $user->id;
    }
}
