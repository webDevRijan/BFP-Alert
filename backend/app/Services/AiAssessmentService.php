<?php

namespace App\Services;

use App\Events\OperationsReportUpdated;
use App\Exceptions\AiModuleException;
use App\Jobs\AnalyzeReportEvidence;
use App\Models\Report;
use App\Models\ReportAiAssessment;
use App\Models\ReportAiEvidenceResult;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class AiAssessmentService
{
    public function __construct(
        private readonly AiModuleClient $client,
        private readonly RealtimeService $realtime,
    ) {
    }

    public function queueForReport(
        Report $report,
        ?User $requestedBy = null,
        bool $force = false,
        string $trigger = 'automatic',
    ): ReportAiAssessment {
        $report = Report::query()
            ->with('media')
            ->findOrFail($report->id);

        $images = $this->imageMedia($report);

        $current = ReportAiAssessment::query()
            ->where('report_id', $report->id)
            ->where('is_current', true)
            ->with('evidenceResults')
            ->latest('id')
            ->first();

        if (!$force && $current) {
            if ($current->isPending()) {
                return $current;
            }

            if ($images->isEmpty() && $current->status === ReportAiAssessment::STATUS_NO_VISUAL_EVIDENCE) {
                return $current;
            }

            if ($images->isNotEmpty() && $current->status === ReportAiAssessment::STATUS_COMPLETED) {
                $analyzedMediaIds = $current->evidenceResults
                    ->pluck('report_media_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $newImageExists = $images->contains(
                    fn ($media) => !in_array((int) $media->id, $analyzedMediaIds, true)
                );

                if (!$newImageExists) {
                    return $current;
                }
            }

            if (
                $images->isNotEmpty()
                && in_array($current->status, [
                    ReportAiAssessment::STATUS_FAILED,
                    ReportAiAssessment::STATUS_MODEL_UNAVAILABLE,
                ], true)
            ) {
                $knownMediaIds = $current->evidenceResults
                    ->pluck('report_media_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $newImageExists = $images->contains(
                    fn ($media) => !in_array((int) $media->id, $knownMediaIds, true)
                );

                if (!$newImageExists) {
                    return $current;
                }
            }
        }

        $assessment = DB::transaction(function () use (
            $report,
            $requestedBy,
            $images,
            $trigger,
        ) {
            ReportAiAssessment::query()
                ->where('report_id', $report->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            if ($images->isEmpty()) {
                return ReportAiAssessment::query()->create([
                    'report_id' => $report->id,
                    'status' => ReportAiAssessment::STATUS_NO_VISUAL_EVIDENCE,
                    'is_current' => true,
                    'trigger' => $trigger,
                    'requested_by' => $requestedBy?->id,
                    'model_name' => config('ai.model.name'),
                    'model_version' => config('ai.model.version'),
                    'model_license' => config('ai.model.license'),
                    'model_source' => config('ai.model.source'),
                    'evidence_count' => 0,
                    'analysis_summary' => 'No compatible image evidence was submitted. Video evidence is not analyzed in Sprint 1.',
                    'completed_at' => now(),
                ]);
            }

            return ReportAiAssessment::query()->create([
                'report_id' => $report->id,
                'status' => ReportAiAssessment::STATUS_QUEUED,
                'is_current' => true,
                'trigger' => $trigger,
                'requested_by' => $requestedBy?->id,
                'model_name' => config('ai.model.name'),
                'model_version' => config('ai.model.version'),
                'model_license' => config('ai.model.license'),
                'model_source' => config('ai.model.source'),
                'evidence_count' => $images->count(),
            ]);
        });

        if ($assessment->status === ReportAiAssessment::STATUS_QUEUED) {
            AnalyzeReportEvidence::dispatchAfterResponse($assessment->id);
        } else {
            $this->dispatchReportUpdate($report, 'ai_no_visual_evidence');
        }

        return $assessment->fresh();
    }

    public function process(int $assessmentId): void
    {
        $assessment = ReportAiAssessment::query()
            ->with(['report.media', 'evidenceResults'])
            ->find($assessmentId);

        if (!$assessment || !$assessment->is_current) {
            return;
        }

        if (!in_array($assessment->status, [
            ReportAiAssessment::STATUS_QUEUED,
            ReportAiAssessment::STATUS_PROCESSING,
        ], true)) {
            return;
        }

        $report = $assessment->report;
        $images = $this->imageMedia($report);

        if ($images->isEmpty()) {
            $assessment->update([
                'status' => ReportAiAssessment::STATUS_NO_VISUAL_EVIDENCE,
                'analysis_summary' => 'No compatible image evidence was available when the assessment ran.',
                'evidence_count' => 0,
                'completed_at' => now(),
            ]);

            $this->dispatchReportUpdate($report, 'ai_no_visual_evidence');
            return;
        }

        $started = microtime(true);

        $assessment->update([
            'status' => ReportAiAssessment::STATUS_PROCESSING,
            'started_at' => now(),
            'error_code' => null,
            'error_message' => null,
        ]);

        $this->dispatchReportUpdate($report, 'ai_processing');

        try {
            $payload = $this->client->analyze($report, $images);
            $overall = $payload['overall'] ?? [];
            $model = $payload['model'] ?? [];
            $evidence = $payload['evidence'] ?? [];

            DB::transaction(function () use (
                $assessment,
                $report,
                $images,
                $overall,
                $model,
                $evidence,
                $started,
            ) {
                $assessment->evidenceResults()->delete();

                foreach ($evidence as $index => $item) {
                    $media = $images->values()->get((int) ($item['index'] ?? $index));

                    if (!$media) {
                        continue;
                    }

                    ReportAiEvidenceResult::query()->create([
                        'report_ai_assessment_id' => $assessment->id,
                        'report_media_id' => $media->id,
                        'status' => (string) ($item['status'] ?? 'completed'),
                        'fire_confidence' => $this->confidence($item['fire_confidence'] ?? 0),
                        'smoke_confidence' => $this->confidence($item['smoke_confidence'] ?? 0),
                        'max_detection_confidence' => $this->confidence($item['max_detection_confidence'] ?? 0),
                        'detection_count' => (int) ($item['detection_count'] ?? 0),
                        'image_width' => isset($item['width']) ? (int) $item['width'] : null,
                        'image_height' => isset($item['height']) ? (int) $item['height'] : null,
                        'inference_time_ms' => isset($item['inference_time_ms'])
                            ? (int) round((float) $item['inference_time_ms'])
                            : null,
                        'detections' => is_array($item['detections'] ?? null)
                            ? $item['detections']
                            : [],
                        'error_message' => $item['error_message'] ?? null,
                    ]);
                }

                $assessment->update([
                    'status' => ReportAiAssessment::STATUS_COMPLETED,
                    'model_name' => $model['name'] ?? $assessment->model_name,
                    'model_version' => $model['version'] ?? $assessment->model_version,
                    'model_license' => $model['license'] ?? $assessment->model_license,
                    'model_source' => $model['source'] ?? $assessment->model_source,
                    'confidence_threshold' => $this->nullableConfidence(
                        $model['confidence_threshold'] ?? null
                    ),
                    'overall_confidence' => $this->confidence(
                        $overall['visual_confidence'] ?? 0
                    ),
                    'fire_confidence' => $this->confidence(
                        $overall['fire_confidence'] ?? 0
                    ),
                    'smoke_confidence' => $this->confidence(
                        $overall['smoke_confidence'] ?? 0
                    ),
                    'suggested_priority' => $overall['suggested_priority'] ?? null,
                    'evidence_count' => count($evidence),
                    'positive_evidence_count' => (int) (
                        $overall['positive_evidence_count'] ?? 0
                    ),
                    'reasons' => is_array($overall['reasons'] ?? null)
                        ? $overall['reasons']
                        : [],
                    'analysis_summary' => $overall['summary'] ?? null,
                    'metadata' => [
                        'reported_severity' => $report->severity_reported,
                        'people_at_risk' => (bool) $report->people_at_risk,
                        'score_definition' => 'Strongest relevant fire/smoke detection confidence across compatible images. This is not a calibrated probability of an incident.',
                    ],
                    'error_code' => null,
                    'error_message' => null,
                    'processing_time_ms' => (int) round(
                        (microtime(true) - $started) * 1000
                    ),
                    'completed_at' => now(),
                ]);

                ReportStatusHistory::query()->create([
                    'report_id' => $report->id,
                    'status' => $report->verification_status,
                    'title' => 'AI visual assessment completed',
                    'description' => 'BFP-Alert analyzed compatible image evidence to assist BFP review. The AI result is advisory and does not verify the report.',
                    'changed_by' => null,
                    'metadata' => [
                        'ai_assessment_id' => $assessment->id,
                    ],
                    'occurred_at' => now(),
                ]);
            });

            $this->dispatchReportUpdate(
                $report->fresh(),
                'ai_assessment_completed',
            );
        } catch (AiModuleException $error) {
            $status = in_array($error->errorCode, [
                'model_not_configured',
                'model_load_failed',
                'model_classes_invalid',
            ], true)
                ? ReportAiAssessment::STATUS_MODEL_UNAVAILABLE
                : ReportAiAssessment::STATUS_FAILED;

            $assessment->update([
                'status' => $status,
                'error_code' => $error->errorCode,
                'error_message' => $error->getMessage(),
                'processing_time_ms' => (int) round(
                    (microtime(true) - $started) * 1000
                ),
                'completed_at' => now(),
            ]);

            $this->dispatchReportUpdate(
                $report->fresh(),
                'ai_assessment_failed',
            );
        } catch (Throwable $error) {
            report($error);

            $assessment->update([
                'status' => ReportAiAssessment::STATUS_FAILED,
                'error_code' => 'unexpected_error',
                'error_message' => 'The assessment failed unexpectedly. Check the Laravel and AI service logs.',
                'processing_time_ms' => (int) round(
                    (microtime(true) - $started) * 1000
                ),
                'completed_at' => now(),
            ]);

            $this->dispatchReportUpdate(
                $report->fresh(),
                'ai_assessment_failed',
            );
        }
    }

    private function imageMedia(Report $report): Collection
    {
        if (!$report->relationLoaded('media')) {
            $report->load('media');
        }

        return $report->media
            ->filter(function ($media) {
                if ($media->media_type !== 'image') {
                    return false;
                }

                return in_array($media->mime_type, [
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                ], true);
            })
            ->sortBy('id')
            ->values();
    }

    private function confidence(mixed $value): float
    {
        return max(0, min(1, round((float) $value, 4)));
    }

    private function nullableConfidence(mixed $value): ?float
    {
        return $value === null ? null : $this->confidence($value);
    }

    private function dispatchReportUpdate(Report $report, string $action): void
    {
        try {
            $this->realtime->dispatch(
                new OperationsReportUpdated($report, $action)
            );
        } catch (Throwable $error) {
            report($error);
        }
    }
}
