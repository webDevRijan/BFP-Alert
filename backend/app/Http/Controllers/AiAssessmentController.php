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
                'report' => fn ($reportQuery) => $reportQuery->with('media'),
            ]);

        $this->applyFilters($query, $request);

        match ($request->string('sort')->toString()) {
            'confidence_high' => $query
                ->orderByRaw('overall_confidence IS NULL')
                ->orderByDesc('overall_confidence'),
            'confidence_low' => $query
                ->orderByRaw('overall_confidence IS NULL')
                ->orderBy('overall_confidence'),
            default => $query->latest('updated_at'),
        };

        $perPage = min(max((int) $request->input('per_page', 20), 5), 100);
        $page = $query->paginate($perPage);

        $counts = ReportAiAssessment::query()
            ->where('is_current', true)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($value) => (int) $value)
            ->all();

        $currentBase = ReportAiAssessment::query()
            ->where('is_current', true);

        return response()->json([
            'assessments' => ReportAiAssessmentResource::collection(
                $page->getCollection()
            )->resolve($request),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
            'counts' => [
                'total' => (clone $currentBase)->count(),
                'queued' => $counts[ReportAiAssessment::STATUS_QUEUED] ?? 0,
                'processing' => $counts[ReportAiAssessment::STATUS_PROCESSING] ?? 0,
                'completed' => $counts[ReportAiAssessment::STATUS_COMPLETED] ?? 0,
                'no_visual_evidence' => $counts[ReportAiAssessment::STATUS_NO_VISUAL_EVIDENCE] ?? 0,
                'model_unavailable' => $counts[ReportAiAssessment::STATUS_MODEL_UNAVAILABLE] ?? 0,
                'failed' => $counts[ReportAiAssessment::STATUS_FAILED] ?? 0,
            ],
        ]);
    }

    public function show(
        Request $request,
        ReportAiAssessment $assessment,
    ): JsonResponse {
        $assessment->load([
            'report.media',
            'requester',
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
}
