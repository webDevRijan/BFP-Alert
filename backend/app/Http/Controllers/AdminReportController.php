<?php

namespace App\Http\Controllers;

use App\Http\Resources\ReportResource;
use App\Models\Incident;
use App\Models\Report;
use App\Services\ReportWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly ReportWorkflowService $workflow,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Report::query()
            ->operational()
            ->with(['media', 'currentAiAssessment', 'reviewer.station', 'decisionMaker.station'])
            ->latest('submitted_at');

        foreach ([
            'status' => 'verification_status',
            'type' => 'incident_type',
            'source' => 'source',
        ] as $parameter => $column) {
            if ($request->filled($parameter)) {
                $query->where($column, $request->input($parameter));
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('barangay', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $page = $query->paginate(
            min(max((int) $request->input('per_page', 25), 5), 100)
        );

        return response()->json([
            'reports' => ReportResource::collection(
                $page->getCollection()
            )->resolve($request),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
            'counts' => [
                'pending' => Report::query()
                    ->where('verification_status', Report::STATUS_PENDING)
                    ->count(),
                'under_review' => Report::query()
                    ->where('verification_status', Report::STATUS_UNDER_REVIEW)
                    ->count(),
                'needs_information' => Report::query()
                    ->where('verification_status', Report::STATUS_NEEDS_INFORMATION)
                    ->count(),
                'verified' => Report::query()
                    ->where('verification_status', Report::STATUS_VERIFIED)
                    ->count(),
                'rejected' => Report::query()
                    ->where('verification_status', Report::STATUS_REJECTED)
                    ->count(),
                'duplicate' => Report::query()
                    ->where('verification_status', Report::STATUS_DUPLICATE)
                    ->count(),
            ],
        ]);
    }

    public function show(
        Request $request,
        Report $report,
    ): JsonResponse {
        abort_if(
            $report->verification_status === Report::STATUS_DRAFT,
            404,
        );

        $report->load([
            'media',
            'reviewer',
            'verifier',
            'decisionMaker.station',
            'statusHistory.actor',
            'currentAiAssessment',
        ]);

        return response()->json([
            'report' => (new ReportResource($report))->resolve($request),
            'duplicate_suggestions' => $this->workflow
                ->duplicateSuggestions($report),
        ]);
    }

    public function startReview(
        Request $request,
        Report $report,
    ): JsonResponse {
        $report = $this->workflow->startReview(
            $request,
            $report,
            $request->user(),
        );

        return response()->json([
            'message' => 'Report is now under review.',
            'report' => (new ReportResource($report))->resolve($request),
        ]);
    }

    public function releaseReview(Request $request, Report $report): JsonResponse
    {
        $report = $this->workflow->releaseReview($request, $report, $request->user());
        return response()->json(['message'=>'Report returned to the provincial verification queue.','report'=>(new ReportResource($report))->resolve($request)]);
    }

    public function takeOverReview(Request $request, Report $report): JsonResponse
    {
        $validated = $request->validate(['reason'=>['required','string','min:5','max:1000']]);
        $report = $this->workflow->takeOverReview($request,$report,$request->user(),$validated['reason']);
        return response()->json(['message'=>'Review ownership transferred to the provincial supervisor.','report'=>(new ReportResource($report))->resolve($request)]);
    }

    public function requestInformation(
        Request $request,
        Report $report,
    ): JsonResponse {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $report = $this->workflow->requestInformation(
            $request,
            $report,
            $request->user(),
            $validated['message'],
        );

        return response()->json([
            'message' => 'Additional information requested.',
            'report' => (new ReportResource($report))->resolve($request),
        ]);
    }

    public function reject(
        Request $request,
        Report $report,
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $report = $this->workflow->reject(
            $request,
            $report,
            $request->user(),
            $validated['reason'],
        );

        return response()->json([
            'message' => 'Report rejected.',
            'report' => (new ReportResource($report))->resolve($request),
        ]);
    }

    public function verify(
        Request $request,
        Report $report,
    ): JsonResponse {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'priority' => [
                'nullable',
                Rule::in(['low', 'medium', 'high', 'critical']),
            ],
            'severity' => [
                'nullable',
                Rule::in(['low', 'medium', 'high', 'critical']),
            ],
        ]);

        $incident = $this->workflow->verifyAndCreateIncident(
            $request,
            $report,
            $request->user(),
            $validated,
        );

        return response()->json([
            'message' => 'Report verified and official incident created.',
            'incident_id' => $incident->id,
            'incident_number' => $incident->incident_number,
        ], 201);
    }

    public function attach(
        Request $request,
        Report $report,
    ): JsonResponse {
        $validated = $request->validate([
            'incident_id' => ['required', 'integer', 'exists:incidents,id'],
            'duplicate_report_id' => [
                'nullable',
                'integer',
                'exists:reports,id',
            ],
        ]);

        $incident = Incident::query()->findOrFail(
            $validated['incident_id']
        );

        $duplicate = isset($validated['duplicate_report_id'])
            ? Report::query()->find($validated['duplicate_report_id'])
            : null;

        $report = $this->workflow->attachToIncident(
            $request,
            $report,
            $incident,
            $request->user(),
            $duplicate,
        );

        return response()->json([
            'message' => "Report linked to {$incident->incident_number}.",
            'report' => (new ReportResource($report))->resolve($request),
        ]);
    }

    public function storeManual(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source' => [
                'required',
                Rule::in([
                    '911',
                    'station_call',
                    'radio',
                    'walk_in',
                    'barangay_official',
                    'agency',
                    'bfp_manual',
                ]),
            ],
            'reporter_name' => ['nullable', 'string', 'max:255'],
            'reporter_phone' => ['nullable', 'string', 'max:40'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'incident_type' => [
                'required',
                Rule::in(['fire', 'smoke', 'chemical', 'other']),
            ],
            'description' => [
                'required',
                'string',
                'min:10',
                'max:4000',
            ],
            'severity_reported' => [
                'required',
                Rule::in(['low', 'medium', 'high', 'critical']),
            ],
            'people_at_risk' => ['nullable', 'boolean'],
            'people_at_risk_details' => [
                'nullable',
                'string',
                'max:500',
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:500'],
            'barangay' => ['nullable', 'string', 'max:150'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'original_reported_at' => ['nullable', 'date'],
            'media' => ['nullable', 'array', 'max:5'],
            'media.*' => [
                'file',
                'max:25600',
                'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime',
            ],
        ]);

        $report = $this->workflow->create(
            $request,
            $validated,
            null,
            false,
            $request->user(),
        );

        return response()->json([
            'message' => 'External report encoded and added to the verification queue.',
            'report' => (new ReportResource($report))->resolve($request),
        ], 201);
    }
}
