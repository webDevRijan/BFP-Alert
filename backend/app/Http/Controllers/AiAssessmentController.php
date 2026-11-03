<?php

namespace App\Http\Controllers;

use App\Http\Resources\ReportAiAssessmentResource;
use App\Models\Report;
use App\Models\ReportAiAssessment;
use App\Services\AiAssessmentService;
use App\Services\AiModuleClient;
use App\Services\SecurityLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAssessmentController extends Controller
{
    public function __construct(
        private readonly AiAssessmentService $assessments,
        private readonly AiModuleClient $client,
        private readonly SecurityLogService $securityLogService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = ReportAiAssessment::query()
            ->where('is_current', true)
            ->with([
                'report' => function ($reportQuery) {
                    $reportQuery
                        ->select([
                            'id',
                            'reference_number',
                            'title',
                            'incident_type',
                            'severity_reported',
                            'verification_status',
                            'submitted_at',
                            'barangay',
                            'address',
                        ])
                        ->withCount('media');
                },
            ]);

        $this->applyFilters($query, $request);

        match ($request->string('sort')->toString()) {
            'confidence_high' => $query
                ->orderByRaw('overall_confidence IS NULL')
                ->orderByDesc('overall_confidence')
                ->latest('updated_at')
                ->latest('id'),
            'confidence_low' => $query
                ->orderByRaw('overall_confidence IS NULL')
                ->orderBy('overall_confidence')
                ->latest('updated_at')
                ->latest('id'),
            default => $query
                ->latest('updated_at')
                ->latest('id'),
        };

        $perPage = min(max((int) $request->input('per_page', 20), 5), 100);
        $page = $query->paginate($perPage)->withQueryString();

        $counts = ReportAiAssessment::query()
            ->where('is_current', true)
            ->selectRaw(
                <<<'SQL'
COUNT(*) AS total,
SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS queued,
SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS processing,
SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed,
SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS no_visual_evidence,
SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS model_unavailable,
SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS failed
SQL,
                [
                    ReportAiAssessment::STATUS_QUEUED,
                    ReportAiAssessment::STATUS_PROCESSING,
                    ReportAiAssessment::STATUS_COMPLETED,
                    ReportAiAssessment::STATUS_NO_VISUAL_EVIDENCE,
                    ReportAiAssessment::STATUS_MODEL_UNAVAILABLE,
                    ReportAiAssessment::STATUS_FAILED,
                ],
            )
            ->first();

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'assessments' => $page->getCollection()
                ->map(fn (ReportAiAssessment $assessment) =>
                    $this->serializeQueueAssessment($assessment)
                )
                ->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
            'counts' => [
                'total' => (int) ($counts->total ?? 0),
                'queued' => (int) ($counts->queued ?? 0),
                'processing' => (int) ($counts->processing ?? 0),
                'completed' => (int) ($counts->completed ?? 0),
                'no_visual_evidence' => (int) ($counts->no_visual_evidence ?? 0),
                'model_unavailable' => (int) ($counts->model_unavailable ?? 0),
                'failed' => (int) ($counts->failed ?? 0),
            ],
        ]);
    }

    public function show(
        Request $request,
        ReportAiAssessment $assessment,
    ): JsonResponse {
        $assessment->load([
            'report',
            'evidenceResults.media',
        ]);

        return response()->json([
            'assessment' => (new ReportAiAssessmentResource($assessment))
                ->resolve($request),
        ]);
    }

    public function showForReport(
        Request $request,
        Report $report,
    ): JsonResponse {
        abort_if($report->verification_status === Report::STATUS_DRAFT, 404);

        $assessment = ReportAiAssessment::query()
            ->where('report_id', $report->id)
            ->where('is_current', true)
            ->latest('id')
            ->first();

        return response()->json([
            'assessment' => $assessment
                ? (new ReportAiAssessmentResource($assessment))
                    ->resolve($request)
                : null,
        ]);
    }

    public function reanalyze(
        Request $request,
        Report $report,
    ): JsonResponse {
        abort_if($report->verification_status === Report::STATUS_DRAFT, 422);

        $assessment = $this->assessments->queueForReport(
            $report,
            $request->user(),
            force: true,
            trigger: 'manual_reanalysis',
        );

        $this->securityLogService->audit(
            $request,
            scope: 'operations',
            action: 'ai_assessment_reanalysis_requested',
            description: "{$request->user()->email} requested AI re-analysis for {$report->reference_number}.",
            actor: $request->user(),
            auditable: $report,
            metadata: [
                'ai_assessment_id' => $assessment->id,
                'status' => $assessment->status,
            ],
        );

        return response()->json([
            'message' => $assessment->status === ReportAiAssessment::STATUS_NO_VISUAL_EVIDENCE
                ? 'No compatible image evidence is available for AI analysis.'
                : 'AI assessment was queued.',
            'assessment' => (new ReportAiAssessmentResource($assessment))
                ->resolve($request),
        ], 202);
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'service' => $this->client->health(),
            'configured_model' => config('ai.model'),
        ]);
    }

    private function applyFilters(
        Builder $query,
        Request $request,
    ): void {
        $status = $request->string('status')->toString();

        if (in_array($status, [
            ReportAiAssessment::STATUS_QUEUED,
            ReportAiAssessment::STATUS_PROCESSING,
            ReportAiAssessment::STATUS_COMPLETED,
            ReportAiAssessment::STATUS_FAILED,
            ReportAiAssessment::STATUS_NO_VISUAL_EVIDENCE,
            ReportAiAssessment::STATUS_MODEL_UNAVAILABLE,
        ], true)) {
            $query->where('status', $status);
        }

        $priority = $request->string('priority')->toString();
        if (in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
            $query->where('suggested_priority', $priority);
        }

        if ($request->filled('min_confidence')) {
            $minimum = max(0, min(1, (float) $request->input('min_confidence')));
            $query->where('overall_confidence', '>=', $minimum);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->whereHas('report', function (Builder $reportQuery) use ($search) {
                $reportQuery->where(function (Builder $inner) use ($search) {
                    $inner
                        ->where('reference_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('barangay', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            });
        }
    }

    private function serializeQueueAssessment(
        ReportAiAssessment $assessment,
    ): array {
        $report = $assessment->report;

        return [
            'id' => $assessment->id,
            'report_id' => $assessment->report_id,
            'status' => $assessment->status,
            'overall_confidence' => $assessment->overall_confidence,
            'fire_confidence' => $assessment->fire_confidence,
            'smoke_confidence' => $assessment->smoke_confidence,
            'suggested_priority' => $assessment->suggested_priority,
            'evidence_count' => (int) ($assessment->evidence_count ?? 0),
            'positive_evidence_count' => (int) ($assessment->positive_evidence_count ?? 0),
            'analysis_summary' => $assessment->analysis_summary,
            'error' => $assessment->error_code || $assessment->error_message
                ? [
                    'code' => $assessment->error_code,
                    'message' => $assessment->error_message,
                ]
                : null,
            'started_at' => $assessment->started_at?->toISOString(),
            'completed_at' => $assessment->completed_at?->toISOString(),
            'processing_time_ms' => $assessment->processing_time_ms,
            'updated_at' => $assessment->updated_at?->toISOString(),
            'report' => $report
                ? [
                    'id' => $report->id,
                    'reference_number' => $report->reference_number,
                    'title' => $report->title,
                    'incident_type' => $report->incident_type,
                    'severity_reported' => $report->severity_reported,
                    'verification_status' => $report->verification_status,
                    'submitted_at' => $report->submitted_at?->toISOString(),
                    'location' => [
                        'barangay' => $report->barangay,
                        'address' => $report->address,
                    ],
                    'media_count' => (int) ($report->media_count ?? 0),
                ]
                : null,
        ];
    }
}
