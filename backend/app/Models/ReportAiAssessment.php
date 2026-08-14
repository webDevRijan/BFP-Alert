<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportAiAssessment extends Model
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_NO_VISUAL_EVIDENCE = 'no_visual_evidence';
    public const STATUS_MODEL_UNAVAILABLE = 'model_unavailable';

    protected $fillable = [
        'report_id',
        'status',
        'is_current',
        'trigger',
        'requested_by',
        'model_name',
        'model_version',
        'model_license',
        'model_source',
        'confidence_threshold',
        'overall_confidence',
        'fire_confidence',
        'smoke_confidence',
        'suggested_priority',
        'evidence_count',
        'positive_evidence_count',
        'reasons',
        'analysis_summary',
        'metadata',
        'error_code',
        'error_message',
        'started_at',
        'completed_at',
        'processing_time_ms',
    ];

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'confidence_threshold' => 'float',
            'overall_confidence' => 'float',
            'fire_confidence' => 'float',
            'smoke_confidence' => 'float',
            'reasons' => 'array',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function evidenceResults(): HasMany
    {
        return $this->hasMany(ReportAiEvidenceResult::class)
            ->orderBy('id');
    }

    public function isPending(): bool
    {
        return in_array($this->status, [
            self::STATUS_QUEUED,
            self::STATUS_PROCESSING,
        ], true);
    }
}
