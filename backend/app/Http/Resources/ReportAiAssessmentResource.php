<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportAiAssessmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'report_id' => $this->report_id,
            'status' => $this->status,
            'is_current' => $this->is_current,
            'trigger' => $this->trigger,

            'model' => [
                'name' => $this->model_name,
                'version' => $this->model_version,
                'license' => $this->model_license,
                'source' => $this->model_source,
                'confidence_threshold' => $this->confidence_threshold,
            ],

            'overall_confidence' => $this->overall_confidence,
            'fire_confidence' => $this->fire_confidence,
            'smoke_confidence' => $this->smoke_confidence,
            'suggested_priority' => $this->suggested_priority,
            'evidence_count' => $this->evidence_count,
            'positive_evidence_count' => $this->positive_evidence_count,
            'reasons' => $this->reasons ?? [],
            'analysis_summary' => $this->analysis_summary,

            'error' => $this->error_code || $this->error_message
                ? [
                    'code' => $this->error_code,
                    'message' => $this->error_message,
                ]
                : null,

            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'processing_time_ms' => $this->processing_time_ms,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            'report' => $this->whenLoaded('report', function () {
                return [
                    'id' => $this->report->id,
                    'reference_number' => $this->report->reference_number,
                    'title' => $this->report->title,
                    'incident_type' => $this->report->incident_type,
                    'severity_reported' => $this->report->severity_reported,
                    'people_at_risk' => $this->report->people_at_risk,
                    'verification_status' => $this->report->verification_status,
                    'submitted_at' => $this->report->submitted_at?->toISOString(),
                    'location' => [
                        'barangay' => $this->report->barangay,
                        'address' => $this->report->address,
                    ],
                    'media_count' => $this->report->relationLoaded('media')
                        ? $this->report->media->count()
                        : null,
                ];
            }),

            'evidence' => $this->whenLoaded('evidenceResults', function () {
                return $this->evidenceResults->map(function ($result) {
                    return [
                        'id' => $result->id,
                        'report_media_id' => $result->report_media_id,
                        'status' => $result->status,
                        'fire_confidence' => $result->fire_confidence,
                        'smoke_confidence' => $result->smoke_confidence,
                        'max_detection_confidence' => $result->max_detection_confidence,
                        'detection_count' => $result->detection_count,
                        'image_width' => $result->image_width,
                        'image_height' => $result->image_height,
                        'inference_time_ms' => $result->inference_time_ms,
                        'detections' => $result->detections ?? [],
                        'error_message' => $result->error_message,
                        'media' => $result->relationLoaded('media') && $result->media
                            ? [
                                'id' => $result->media->id,
                                'type' => $result->media->media_type,
                                'mime_type' => $result->media->mime_type,
                                'size_bytes' => $result->media->size_bytes,
                                'original_name' => $result->media->original_name,
                                'endpoint' => '/report-media/'.$result->media->id,
                            ]
                            : null,
                    ];
                })->values();
            }),
        ];
    }
}
