<?php

namespace App\Http\Controllers;

use App\Http\Resources\ReportResource;
use App\Models\Incident;
use App\Models\Report;
use App\Services\ReportWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    public function verifyExternal(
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
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $incident = $this->workflow->verifyExternalReport(
            $request,
            $report,
            $request->user(),
            $validated,
        );

        return response()->json([
            'message' => 'External report verified and municipal station dispatched.',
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
        $manualSources = [
            '911',
            'station_call',
            'radio',
            'walk_in',
            'barangay_official',
            'agency',
            'bfp_manual',
        ];

        $validated = $request->validate([
            'source' => ['required', Rule::in($manualSources)],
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
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
                'required_with:longitude',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
                'required_with:latitude',
            ],
            'province' => ['nullable', 'string', 'max:120'],
            'municipality_city' => ['nullable', 'string', 'max:150'],
            'municipality_psgc_code' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'barangay' => ['nullable', 'string', 'max:150'],
            'barangay_psgc_code' => ['nullable', 'string', 'max:30'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'original_reported_at' => ['nullable', 'date'],
            'client_submission_id' => ['nullable', 'uuid'],
            'offline_created_at' => ['nullable', 'date'],
            'media' => ['nullable', 'array', 'max:5'],
            'media.*' => [
                'file',
                'max:25600',
                'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime',
            ],
        ]);

        $hasCoordinates =
            isset($validated['latitude'], $validated['longitude']);

        $hasAdministrativeArea =
            filled($validated['municipality_city'] ?? null)
            && filled($validated['barangay'] ?? null);

        if (!$hasCoordinates && !$hasAdministrativeArea) {
            throw ValidationException::withMessages([
                'location' => [
                    'Pin the incident on the map, or provide both municipality/city and barangay when encoding offline.',
                ],
            ]);
        }
        $actor = $request->user();
        if (filled($validated['client_submission_id'] ?? null)) {
            $existing = Report::query()
                ->where(
                    'client_submission_id',
                    $validated['client_submission_id'],
                )
                ->first();

            if ($existing) {
                if (!in_array($existing->source, $manualSources, true)) {
                    throw ValidationException::withMessages([
                        'client_submission_id' => [
                            'This upload identifier is already assigned to another report.',
                        ],
                    ]);
                }

                if ($actor?->isMunicipalBfpAdministrator()) {
                    abort_unless(
                        $actor->station_id !== null
                            && $actor->canManageStation($actor->station_id),
                        403,
                        'You are not assigned to a valid fire station.',
                    );

                    abort_unless(
                        $existing->station_id !== null
                            && (int) $existing->station_id === (int) $actor->station_id,
                        403,
                        'You can only retry external reports assigned to your own station.',
                    );
                }

                $existing->load([
                    'media',
                    'reviewer',
                    'verifier',
                    'decisionMaker.station',
                    'statusHistory.actor',
                    'currentAiAssessment',
                ]);

                return response()->json([
                    'message' => 'This external report was already received.',
                    'already_received' => true,
                    'report' => (new ReportResource($existing))->resolve($request),
                ]);
            }
        }

        $report = $this->workflow->create(
            $request,
            $validated,
            null,
            false,
            $actor,
        );

        if ($actor && $actor->isMunicipalBfpAdministrator()) {
            $incident = $this->workflow->verifyExternalReport(
                $request,
                $report,
                $actor,
                [
                    'title' => $report->title,
                    'priority' => $this->workflow->priorityFromSeverity($report->severity_reported),
                    'severity' => $report->severity_reported,
                    'notes' => 'Municipal BFP encoded and verified this external report for immediate dispatch.',
                ],
            );

            $report->refresh();

            return response()->json([
                'message' => 'External report encoded and verified by the municipal station.',
                'already_received' => false,
                'incident_id' => $incident->id,
                'incident_number' => $incident->incident_number,
                'report' => (new ReportResource($report))->resolve($request),
            ], 201);
        }

        return response()->json([
            'message' => filled($validated['offline_created_at'] ?? null)
                ? 'Offline external report synchronized and added to the verification queue.'
                : 'External report encoded and added to the verification queue.',
            'already_received' => false,
            'report' => (new ReportResource($report))->resolve($request),
        ], 201);
    }
}
