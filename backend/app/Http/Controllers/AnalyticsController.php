<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Report;
use App\Models\ReportAiAssessment;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AnalyticsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isBfpOperationalUser(), 403);

        $filters = $this->filters($request);
        [$from, $to] = [Carbon::parse($filters['from'])->startOfDay(), Carbon::parse($filters['to'])->endOfDay()];

        $availableStations = $this->availableStations($actor)->get();
        $selectedStations = $this->selectedStations($availableStations, $filters);
        $stationIds = $selectedStations->pluck('id')->map(fn ($id) => (int) $id)->all();

        $stationScopeRequired = $actor->isMunicipalBfpAdministrator()
            || $actor->isBfpPersonnel()
            || filled($actor->province)
            || filled($filters['station_id'])
            || filled($filters['municipality']);

        $includeUnassigned = in_array($actor->role, [
            Roles::PROVINCIAL_OPERATIONS_ADMIN,
            Roles::PROVINCIAL_BFP_ADMINISTRATOR,
        ], true) && blank($filters['station_id']) && blank($filters['municipality']);

        $incidents = Incident::query()
            ->select([
                'id', 'station_id', 'incident_number', 'title', 'incident_type',
                'severity', 'priority', 'status', 'barangay', 'created_at',
                'verified_at', 'assigned_at', 'responding_at', 'on_scene_at', 'resolved_at',
            ])
            ->with([
                'station:id,name,municipality_city',
                'stationAssignments:id,incident_id,station_id,status,assigned_at,accepted_at',
                'stationAssignments.station:id,name,municipality_city',
            ])
            ->whereBetween('created_at', [$from, $to])
            ->when($stationScopeRequired, fn (Builder $query) => $this->scopeIncidents($query, $stationIds, $includeUnassigned))
            ->when($filters['incident_status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['severity'], fn (Builder $query, string $severity) => $query->where('severity', $severity))
            ->orderByDesc('created_at')
            ->get();

        $reports = Report::query()
            ->select([
                'id', 'incident_id', 'verification_status', 'source', 'severity_reported',
                'submitted_at', 'decision_at', 'people_at_risk',
            ])
            ->operational()
            ->whereBetween('submitted_at', [$from, $to])
            ->when($stationScopeRequired, fn (Builder $query) => $this->scopeReports($query, $stationIds, $includeUnassigned))
            ->when($filters['report_status'], fn (Builder $query, string $status) => $query->where('verification_status', $status))
            ->when($filters['severity'], fn (Builder $query, string $severity) => $query->where(function (Builder $scope) use ($severity) {
                $scope->where('severity_reported', $severity)
                    ->orWhereHas('incident', fn (Builder $incident) => $incident->where('severity', $severity));
            }))
            ->orderByDesc('submitted_at')
            ->get();

        $assessments = $reports->isEmpty()
            ? collect()
            : ReportAiAssessment::query()
                ->select([
                    'id', 'report_id', 'status', 'overall_confidence',
                    'positive_evidence_count', 'processing_time_ms', 'suggested_priority',
                ])
                ->where('is_current', true)
                ->whereIn('report_id', $reports->pluck('id'))
                ->get();

        $stationAnalytics = $this->stationAnalytics($selectedStations, $incidents);

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'scope' => [
                'type' => $actor->isProvincialBfpAdministrator() || $actor->isProvincialOperationsAdmin()
                    ? 'province'
                    : 'station',
                'label' => $this->scopeLabel($actor, $selectedStations, $filters),
                'read_only' => true,
            ],
            'filters' => $filters,
            'filter_options' => [
                'stations' => $availableStations->map(fn (Station $station) => [
                    'id' => $station->id,
                    'name' => $station->name,
                    'municipality_city' => $station->municipality_city,
                ])->values(),
                'municipalities' => $availableStations->pluck('municipality_city')->filter()->unique()->sort()->values(),
                'incident_statuses' => [
                    Incident::STATUS_VERIFIED, Incident::STATUS_DISPATCHING, Incident::STATUS_ASSIGNED,
                    Incident::STATUS_RESPONDING, Incident::STATUS_ON_SCENE, Incident::STATUS_CONTAINED,
                    Incident::STATUS_RESOLVED, Incident::STATUS_CANCELLED,
                ],
                'report_statuses' => [
                    Report::STATUS_PENDING, Report::STATUS_UNDER_REVIEW, Report::STATUS_NEEDS_INFORMATION,
                    Report::STATUS_VERIFIED, Report::STATUS_REJECTED, Report::STATUS_DUPLICATE,
                ],
                'severities' => ['low', 'medium', 'high', 'critical'],
            ],
            'summary' => $this->summary($reports, $incidents, $stationAnalytics),
            'trends' => $this->trends($reports, $incidents, $from, $to, $filters['group_by']),
            'breakdowns' => [
                'report_status' => $this->breakdown($reports, 'verification_status'),
                'report_source' => $this->breakdown($reports, 'source'),
                'incident_status' => $this->breakdown($incidents, 'status'),
                'severity' => $this->breakdown($incidents, 'severity'),
                'incident_type' => $this->breakdown($incidents, 'incident_type'),
                'municipality' => $this->incidentLocationBreakdown($incidents, 'municipality_city'),
                'barangay' => $this->incidentLocationBreakdown($incidents, 'barangay')->take(12)->values(),
            ],
            'ai' => $this->aiAnalytics($assessments),
            'stations' => $stationAnalytics->values(),
            'incidents' => $incidents->take(100)->map(fn (Incident $incident) => [
                'id' => $incident->id,
                'incident_number' => $incident->incident_number,
                'title' => $incident->title,
                'incident_type' => $incident->incident_type,
                'severity' => $incident->severity,
                'priority' => $incident->priority,
                'status' => $incident->status,
                'barangay' => $incident->barangay,
                'municipality' => $this->incidentMunicipality($incident),
                'station' => $incident->station?->name ?? $incident->stationAssignments->first()?->station?->name,
                'verified_at' => $incident->verified_at?->toIso8601String(),
                'assigned_at' => $incident->assigned_at?->toIso8601String(),
                'responding_at' => $incident->responding_at?->toIso8601String(),
                'on_scene_at' => $incident->on_scene_at?->toIso8601String(),
                'resolved_at' => $incident->resolved_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    private function filters(Request $request): array
    {
        $defaults = [
            'from' => now()->subDays(29)->toDateString(),
            'to' => now()->toDateString(),
            'group_by' => 'day',
            'station_id' => null,
            'municipality' => null,
            'incident_status' => null,
            'report_status' => null,
            'severity' => null,
        ];

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'group_by' => ['nullable', Rule::in(['day', 'week', 'month'])],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'municipality' => ['nullable', 'string', 'max:160'],
            'incident_status' => ['nullable', Rule::in([
                Incident::STATUS_VERIFIED, Incident::STATUS_DISPATCHING, Incident::STATUS_ASSIGNED,
                Incident::STATUS_RESPONDING, Incident::STATUS_ON_SCENE, Incident::STATUS_CONTAINED,
                Incident::STATUS_RESOLVED, Incident::STATUS_CANCELLED,
            ])],
            'report_status' => ['nullable', Rule::in([
                Report::STATUS_PENDING, Report::STATUS_UNDER_REVIEW, Report::STATUS_NEEDS_INFORMATION,
                Report::STATUS_VERIFIED, Report::STATUS_REJECTED, Report::STATUS_DUPLICATE,
            ])],
            'severity' => ['nullable', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);

        $filters = array_merge($defaults, array_filter($validated, fn ($value) => $value !== null && $value !== ''));
        $from = Carbon::parse($filters['from']);
        $to = Carbon::parse($filters['to']);

        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages(['from' => ['Analytics date range cannot exceed 366 days.']]);
        }

        return $filters;
    }

    private function availableStations(User $actor): Builder
    {
        return Station::query()
            ->select([
                'id', 'code', 'name', 'municipality_city', 'province',
                'operating_status', 'is_active',
            ])
            ->withCount([
                'personnel as active_personnel_count' => fn (Builder $query) => $query->where('is_active', true),
                'personnel as available_personnel_count' => fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->where('availability_status', 'available'),
                'fireTrucks as active_trucks_count' => fn (Builder $query) => $query->where('is_active', true),
                'fireTrucks as available_trucks_count' => fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->where('status', 'available'),
                'resources as resource_shortages_count' => fn (Builder $query) => $query->where(function (Builder $resource) {
                    $resource->where('quantity_available', 0)
                        ->orWhere('condition_status', '!=', 'serviceable');
                }),
            ])
            ->where('is_active', true)
            ->when(
                $actor->isMunicipalBfpAdministrator() || $actor->isBfpPersonnel(),
                fn (Builder $query) => $query->whereKey($actor->station_id),
            )
            ->when(
                ($actor->isProvincialBfpAdministrator() || $actor->isProvincialOperationsAdmin()) && $actor->province,
                fn (Builder $query) => $query->where('province', $actor->province),
            )
            ->orderBy('municipality_city')
            ->orderBy('name');
    }

    private function selectedStations(Collection $available, array $filters): Collection
    {
        if ($filters['station_id'] && !$available->contains('id', (int) $filters['station_id'])) {
            throw ValidationException::withMessages(['station_id' => ['The selected station is outside your operational scope.']]);
        }

        return $available
            ->when($filters['station_id'], fn (Collection $items, $id) => $items->where('id', (int) $id))
            ->when($filters['municipality'], fn (Collection $items, $municipality) => $items->where('municipality_city', $municipality))
            ->values();
    }

    private function scopeIncidents(Builder $query, array $stationIds, bool $includeUnassigned): Builder
    {
        if ($stationIds === []) return $query->whereRaw('1 = 0');

        return $query->where(function (Builder $scope) use ($stationIds, $includeUnassigned) {
            $scope->whereIn('station_id', $stationIds)
                ->orWhereHas('stationAssignments', fn (Builder $assignment) => $assignment->whereIn('station_id', $stationIds));
            if ($includeUnassigned) {
                $scope->orWhere(fn (Builder $unassigned) => $unassigned
                    ->whereNull('station_id')
                    ->whereDoesntHave('stationAssignments'));
            }
        });
    }

    private function scopeReports(Builder $query, array $stationIds, bool $includeUnassigned): Builder
    {
        if ($stationIds === []) return $query->whereRaw('1 = 0');

        return $query->where(function (Builder $scope) use ($stationIds, $includeUnassigned) {
            $scope->whereHas('incident', fn (Builder $incident) => $this->scopeIncidents($incident, $stationIds, false));
            if ($includeUnassigned) $scope->orWhereNull('incident_id');
        });
    }

    private function summary(Collection $reports, Collection $incidents, Collection $stations): array
    {
        $verifiedReports = $reports->where('verification_status', Report::STATUS_VERIFIED)->count();
        $decidedReports = $reports->whereIn('verification_status', [
            Report::STATUS_VERIFIED, Report::STATUS_REJECTED, Report::STATUS_DUPLICATE,
        ])->count();

        return [
            'total_reports' => $reports->count(),
            'pending_reports' => $reports->whereIn('verification_status', [
                Report::STATUS_PENDING, Report::STATUS_UNDER_REVIEW, Report::STATUS_NEEDS_INFORMATION,
            ])->count(),
            'verified_reports' => $verifiedReports,
            'rejected_reports' => $reports->where('verification_status', Report::STATUS_REJECTED)->count(),
            'verification_rate' => $decidedReports ? round(($verifiedReports / $decidedReports) * 100, 1) : 0,
            'average_verification_minutes' => $this->averageMinutes($reports, 'submitted_at', 'decision_at'),
            'people_at_risk_reports' => $reports->where('people_at_risk', true)->count(),
            'total_incidents' => $incidents->count(),
            'active_incidents' => $incidents->whereNotIn('status', [Incident::STATUS_RESOLVED, Incident::STATUS_CANCELLED])->count(),
            'resolved_incidents' => $incidents->where('status', Incident::STATUS_RESOLVED)->count(),
            'average_dispatch_minutes' => $this->averageMinutes($incidents, 'verified_at', 'assigned_at'),
            'average_arrival_minutes' => $this->averageMinutes($incidents, 'verified_at', 'on_scene_at'),
            'stations_reporting' => $stations->count(),
            'available_personnel' => $stations->sum('available_personnel'),
            'available_trucks' => $stations->sum('available_trucks'),
        ];
    }

    private function trends(Collection $reports, Collection $incidents, Carbon $from, Carbon $to, string $group): array
    {
        $buckets = collect();
        $cursor = $this->bucketStart($from->copy(), $group);
        $last = $this->bucketStart($to->copy(), $group);

        while ($cursor->lte($last)) {
            $key = $cursor->toDateString();
            $buckets->put($key, [
                'key' => $key,
                'label' => $group === 'month' ? $cursor->format('M Y') : $cursor->format('M j'),
                'reports' => 0,
                'verified' => 0,
                'rejected' => 0,
                'incidents' => 0,
            ]);
            $cursor = match ($group) {
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }

        foreach ($reports as $report) {
            if (!$report->submitted_at) continue;
            $key = $this->bucketStart($report->submitted_at->copy(), $group)->toDateString();
            if (!$buckets->has($key)) continue;
            $row = $buckets->get($key);
            $row['reports']++;
            if ($report->verification_status === Report::STATUS_VERIFIED) $row['verified']++;
            if ($report->verification_status === Report::STATUS_REJECTED) $row['rejected']++;
            $buckets->put($key, $row);
        }

        foreach ($incidents as $incident) {
            $key = $this->bucketStart($incident->created_at->copy(), $group)->toDateString();
            if (!$buckets->has($key)) continue;
            $row = $buckets->get($key);
            $row['incidents']++;
            $buckets->put($key, $row);
        }

        return $buckets->values()->all();
    }

    private function stationAnalytics(Collection $stations, Collection $incidents): Collection
    {
        return $stations->map(function (Station $station) use ($incidents) {
            $stationIncidents = $incidents->filter(fn (Incident $incident) =>
                (int) $incident->station_id === (int) $station->id
                || $incident->stationAssignments->contains('station_id', $station->id)
            );
            $assignments = $stationIncidents->flatMap(fn (Incident $incident) =>
                $incident->stationAssignments->where('station_id', $station->id)
            );
            $totalPersonnel = (int) ($station->active_personnel_count ?? 0);
            $totalTrucks = (int) ($station->active_trucks_count ?? 0);
            $availablePersonnel = (int) ($station->available_personnel_count ?? 0);
            $availableTrucks = (int) ($station->available_trucks_count ?? 0);
            $shortages = (int) ($station->resource_shortages_count ?? 0);

            return [
                'id' => $station->id,
                'code' => $station->code,
                'name' => $station->name,
                'municipality_city' => $station->municipality_city,
                'readiness' => $this->readiness($station, $availablePersonnel, $availableTrucks, $shortages),
                'total_personnel' => $totalPersonnel,
                'available_personnel' => $availablePersonnel,
                'total_trucks' => $totalTrucks,
                'available_trucks' => $availableTrucks,
                'resource_shortages' => $shortages,
                'incident_workload' => $stationIncidents->count(),
                'active_incidents' => $stationIncidents->whereNotIn('status', [Incident::STATUS_RESOLVED, Incident::STATUS_CANCELLED])->count(),
                'average_acceptance_minutes' => $this->averageMinutes($assignments, 'assigned_at', 'accepted_at'),
            ];
        });
    }

    private function aiAnalytics(Collection $assessments): array
    {
        $completed = $assessments->where('status', ReportAiAssessment::STATUS_COMPLETED);
        $confidence = $completed->pluck('overall_confidence')->filter(fn ($value) => $value !== null)->map(fn ($value) => (float) $value);

        return [
            'summary' => [
                'total' => $assessments->count(),
                'completed' => $completed->count(),
                'pending' => $assessments->whereIn('status', [ReportAiAssessment::STATUS_QUEUED, ReportAiAssessment::STATUS_PROCESSING])->count(),
                'failed' => $assessments->whereIn('status', [ReportAiAssessment::STATUS_FAILED, ReportAiAssessment::STATUS_MODEL_UNAVAILABLE])->count(),
                'positive_visual_evidence' => $completed->filter(fn ($assessment) => (int) $assessment->positive_evidence_count > 0)->count(),
                'average_confidence' => $confidence->isEmpty() ? 0 : round($confidence->avg() * 100, 1),
                'average_processing_ms' => $completed->whereNotNull('processing_time_ms')->avg('processing_time_ms')
                    ? round((float) $completed->whereNotNull('processing_time_ms')->avg('processing_time_ms'))
                    : 0,
            ],
            'status' => $this->breakdown($assessments, 'status'),
            'suggested_priority' => $this->breakdown($completed, 'suggested_priority'),
            'confidence_bands' => collect([
                ['label' => 'Low (0–39%)', 'count' => $confidence->filter(fn ($value) => $value < .4)->count()],
                ['label' => 'Moderate (40–69%)', 'count' => $confidence->filter(fn ($value) => $value >= .4 && $value < .7)->count()],
                ['label' => 'High (70–100%)', 'count' => $confidence->filter(fn ($value) => $value >= .7)->count()],
            ]),
        ];
    }

    private function breakdown(Collection $items, string $field): Collection
    {
        return $items->groupBy(fn ($item) => data_get($item, $field) ?: 'Not recorded')
            ->map(fn (Collection $group, string $label) => ['label' => $label, 'count' => $group->count()])
            ->sortByDesc('count')
            ->values();
    }

    private function incidentLocationBreakdown(Collection $incidents, string $field): Collection
    {
        return $incidents->groupBy(fn (Incident $incident) => $field === 'barangay'
            ? ($incident->barangay ?: 'Not recorded')
            : $this->incidentMunicipality($incident))
            ->map(fn (Collection $group, string $label) => ['label' => $label, 'count' => $group->count()])
            ->sortByDesc('count')
            ->values();
    }

    private function incidentMunicipality(Incident $incident): string
    {
        return $incident->station?->municipality_city
            ?? $incident->stationAssignments->first()?->station?->municipality_city
            ?? 'Unassigned';
    }

    private function averageMinutes(Collection $items, string $start, string $end): float
    {
        $durations = $items->map(function ($item) use ($start, $end) {
            $started = data_get($item, $start);
            $finished = data_get($item, $end);
            if (!$started || !$finished) return null;
            return Carbon::parse($started)->diffInSeconds(Carbon::parse($finished), false) / 60;
        })->filter(fn ($minutes) => $minutes !== null && $minutes >= 0);

        return $durations->isEmpty() ? 0 : round((float) $durations->avg(), 1);
    }

    private function bucketStart(CarbonInterface $date, string $group): CarbonInterface
    {
        return match ($group) {
            'week' => $date->startOfWeek(),
            'month' => $date->startOfMonth(),
            default => $date->startOfDay(),
        };
    }

    private function readiness(Station $station, int $personnel, int $trucks, int $shortages): string
    {
        if (!$station->is_active || $station->operating_status === 'offline') return 'offline';
        if ($trucks < 1 || $personnel < 2) return 'unavailable';
        if ($personnel < 4 || $shortages > 0) return 'limited';
        return 'ready';
    }

    private function scopeLabel(User $actor, Collection $stations, array $filters): string
    {
        if ($filters['station_id']) return $stations->first()?->name ?? 'Selected station';
        if ($filters['municipality']) return $filters['municipality'];
        if ($actor->isMunicipalBfpAdministrator() || $actor->isBfpPersonnel()) {
            return $stations->first()?->name ?? 'Assigned station';
        }
        return $actor->province ?: 'All authorized stations';
    }
}
