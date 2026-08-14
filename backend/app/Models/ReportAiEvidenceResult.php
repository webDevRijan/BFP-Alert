<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAiEvidenceResult extends Model
{
    protected $fillable = [
        'report_ai_assessment_id',
        'report_media_id',
        'status',
        'fire_confidence',
        'smoke_confidence',
        'max_detection_confidence',
        'detection_count',
        'image_width',
        'image_height',
        'inference_time_ms',
        'detections',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'fire_confidence' => 'float',
            'smoke_confidence' => 'float',
            'max_detection_confidence' => 'float',
            'detections' => 'array',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(
            ReportAiAssessment::class,
            'report_ai_assessment_id',
        );
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(ReportMedia::class, 'report_media_id');
    }
}
