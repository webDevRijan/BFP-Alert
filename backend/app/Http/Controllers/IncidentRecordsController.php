<?php

namespace App\Http\Controllers;

use App\Models\FireTruck;
use App\Models\Incident;
use App\Models\IncidentStatusHistory;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IncidentRecordsController extends Controller
{
    private const EXPORT_LIMIT = 1000;

    public function index(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isBfpOperationalUser(), 403);

        $filters = $this->filters($request);
        $stations = $this->availableStations($actor)->get();
        // The register is intentionally summary-only. Full report, personnel,
        // dispatch actor, and timeline relationships belong to show()/export().
        // Keeping the index lean avoids hydrating large relationship graphs for
        // every row when the UI only needs counts and station/truck summaries.
        $query = $this->recordQuery($actor, $stations, $filters)
            ->select([
                'incidents.id',
                'incidents.incident_number',
                'incidents.title',
                'incidents.incident_type',
                'incidents.severity',
                'incidents.status',
                'incidents.barangay',
                'incidents.station_id',
                'incidents.verified_at',
                'incidents.resolved_at',
            ])
            ->with([
                'station:id,name,municipality_city',
                'stationAssignments:id,incident_id,station_id,assignment_type,truck_ids',
                'stationAssignments.station:id,name,municipality_city',
            ])
            ->withCount(['reports', 'assignments'])
            ->latest('verified_at')
            ->latest('id');

        $page = $query->paginate($filters['per_page'])->withQueryString();

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'scope' => $this->scope($actor, $stations),
            'filters' => $filters,
            'filter_options' => $this->filterOptions($stations),
            'records' => $page->getCollection()->map(fn (Incident $incident) => $this->summary($incident))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
        ]);
    }

    public function show(Request $request, Incident $incident): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isBfpOperationalUser(), 403);

        $stations = $this->availableStations($actor)->get();
        $record = $this->recordQuery($actor, $stations, $this->filters($request, false), false)
            ->whereKey($incident->id)
            ->firstOrFail();

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'record' => $this->detail($record),
        ]);
    }

    public function export(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isBfpOperationalUser(), 403);

        $filters = $this->filters($request);
        $stations = $this->availableStations($actor)->get();
        $base = $this->recordQuery($actor, $stations, $filters);
        $total = (clone $base)->count();
        $records = $base->latest('verified_at')->latest('id')->limit(self::EXPORT_LIMIT)->get();
        $records->load($this->detailRelations());
        $truckIds = $records->flatMap(fn (Incident $record) => $record->stationAssignments->flatMap(fn ($assignment) => $assignment->truck_ids ?: []))->unique();
        $personIds = $records->flatMap(fn (Incident $record) => $record->stationAssignments->flatMap(fn ($assignment) => array_merge($assignment->personnel_ids ?: [], $assignment->declined_by ? [$assignment->declined_by] : [])))->unique();
        $trucks = FireTruck::query()->with('station:id,name')->whereIn('id', $truckIds)->get()->keyBy('id');
        $people = User::query()->whereIn('id', $personIds)->get()->keyBy('id');

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'scope' => $this->scope($actor, $stations),
            'filters' => $filters,
            'total_matching' => $total,
            'exported_count' => $records->count(),
            'truncated' => $total > self::EXPORT_LIMIT,
            'limit' => self::EXPORT_LIMIT,
            'records' => $records->map(fn (Incident $incident) => $this->detail($incident, $trucks, $people))->values(),
        ]);
    }

    private function filters(Request $request, bool $paginate = true): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in($this->incidentStatuses())],
            'severity' => ['nullable', Rule::in(['low', 'medium', 'high', 'critical'])],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'municipality' => ['nullable', 'string', 'max:160'],
            'per_page' => $paginate ? ['nullable', 'integer', 'min:10', 'max:100'] : ['nullable'],
        ]);

        $filters = array_merge([
            'search' => null,
            'from' => now()->subYear()->toDateString(),
            'to' => now()->toDateString(),
            'status' => null,
            'severity' => null,
            'station_id' => null,
            'municipality' => null,
            'per_page' => 20,
        ], array_filter($validated, fn ($value) => $value !== null && $value !== ''));

        if (Carbon::parse($filters['from'])->diffInDays(Carbon::parse($filters['to'])) > 3653) {
            throw ValidationException::withMessages(['from' => ['Incident record date range cannot exceed 10 years.']]);
        }

        return $filters;
    }

    private function recordQuery(User $actor, Collection $stations, array $filters, bool $applyDate = true): Builder
    {
        if ($filters['station_id'] && !$stations->contains('id', (int) $filters['station_id'])) {
            throw ValidationException::withMessages(['station_id' => ['The selected station is outside your operational scope.']]);
        }

        $selected = $stations
            ->when($filters['station_id'], fn (Collection $items, $id) => $items->where('id', (int) $id))
            ->when($filters['municipality'], fn (Collection $items, $municipality) => $items->where('municipality_city', $municipality));
        $stationIds = $selected->pluck('id')->map(fn ($id) => (int) $id)->all();
        $provinceWide = $actor->isProvincialBfpAdministrator() || $actor->isProvincialOperationsAdmin();
        $explicitStationFilter = filled($filters['station_id']) || filled($filters['municipality']);

        return Incident::query()
            ->when($applyDate, fn (Builder $query) => $query->whereBetween('verified_at', [
                Carbon::parse($filters['from'])->startOfDay(),
                Carbon::parse($filters['to'])->endOfDay(),
            ]))
            ->when(!$provinceWide || $explicitStationFilter || filled($actor->province), function (Builder $query) use ($stationIds, $provinceWide, $explicitStationFilter) {
                if ($stationIds === []) return $query->whereRaw('1 = 0');
                return $query->where(function (Builder $scope) use ($stationIds, $provinceWide, $explicitStationFilter) {
                    $scope->whereIn('station_id', $stationIds)
                        ->orWhereHas('stationAssignments', fn (Builder $assignments) => $assignments->whereIn('station_id', $stationIds));
                    if ($provinceWide && !$explicitStationFilter) {
                        $scope->orWhere(fn (Builder $unassigned) => $unassigned
                            ->whereNull('station_id')
                            ->whereDoesntHave('stationAssignments'));
                    }
                });
            })
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['severity'], fn (Builder $query, string $severity) => $query->where('severity', $severity))
            ->when($filters['search'], function (Builder $query, string $search) {
                $term = trim($search);
                $query->where(function (Builder $scope) use ($term) {
                    $scope->where('incident_number', 'like', "%{$term}%")
                        ->orWhere('title', 'like', "%{$term}%")
                        ->orWhere('address', 'like', "%{$term}%")
                        ->orWhere('barangay', 'like', "%{$term}%")
                        ->orWhereHas('reports', fn (Builder $reports) => $reports
                            ->where('reference_number', 'like', "%{$term}%")
                            ->orWhere('reporter_name', 'like', "%{$term}%"))
                        ->orWhereHas('stationAssignments.station', fn (Builder $stations) => $stations
                            ->where('name', 'like', "%{$term}%"));
                });
            });
    }

    private function availableStations(User $actor): Builder
    {
        return Station::query()
            ->select([
                'id',
                'code',
                'name',
                'address',
                'municipality_city',
                'province',
            ])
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

    private function detail(Incident $incident, ?Collection $truckMap = null, ?Collection $peopleMap = null): array
    {
        $incident->loadMissing($this->detailRelations());

        $truckIds = $incident->stationAssignments->flatMap(fn ($assignment) => $assignment->truck_ids ?: [])->unique()->values();
        $personnelIds = $incident->stationAssignments->flatMap(fn ($assignment) => $assignment->personnel_ids ?: [])->unique()->values();
        $declinerIds = $incident->stationAssignments->pluck('declined_by')->filter()->unique()->values();
        $trucks = $truckMap ?? FireTruck::query()->with('station:id,name')->whereIn('id', $truckIds)->get()->keyBy('id');
        $people = $peopleMap ?? User::query()->whereIn('id', $personnelIds->merge($declinerIds)->unique())->get()->keyBy('id');

        $stationAssignments = $incident->stationAssignments->map(function ($assignment) use ($trucks, $people) {
            return [
                'id' => $assignment->id,
                'station' => $this->station($assignment->station),
                'assignment_type' => $assignment->assignment_type,
                'status' => $assignment->status,
                'selected_by' => $this->actor($assignment->assigner),
                'selected_at' => $this->date($assignment->assigned_at),
                'accepted_by' => $this->actor($assignment->accepter),
                'accepted_at' => $this->date($assignment->accepted_at),
                'declined_by' => $this->actor($people->get($assignment->declined_by)),
                'declined_at' => $this->date($assignment->declined_at),
                'decline_reason' => $assignment->decline_reason,
                'commander' => $this->actor($assignment->commander),
                'notes' => $assignment->notes,
                'trucks' => collect($assignment->truck_ids ?: [])->map(function ($id) use ($trucks) {
                    $truck = $trucks->get($id);
                    return $truck ? [
                        'id' => $truck->id,
                        'unit_code' => $truck->unit_code,
                        'name' => $truck->name,
                        'type' => $truck->type,
                        'water_capacity_liters' => $truck->water_capacity_liters,
                        'station' => $truck->station?->name,
                    ] : ['id' => (int) $id, 'unit_code' => "Truck #{$id}", 'name' => 'Archived truck record'];
                })->values(),
                'personnel' => collect($assignment->personnel_ids ?: [])->map(function ($id) use ($people) {
                    $person = $people->get($id);
                    return $person ? $this->actor($person) : ['id' => (int) $id, 'name' => "Personnel #{$id}", 'role_label' => 'Archived personnel record'];
                })->values(),
            ];
        })->values();

        $dispatchClaims = $incident->statusHistory
            ->filter(fn (IncidentStatusHistory $history) => str_contains(strtolower($history->title), 'dispatch coordination'))
            ->map(fn (IncidentStatusHistory $history) => [
                'action' => str_contains(strtolower($history->title), 'taken over') ? 'taken_over' : 'claimed',
                'title' => $history->title,
                'description' => $history->description,
                'actor' => $this->historyActor($history),
                'occurred_at' => $this->date($history->occurred_at),
            ])->values();

        return [
            'incident' => array_merge($this->summary($incident), [
                'priority' => $incident->priority,
                'address' => $incident->address,
                'landmark' => $incident->landmark,
                'latitude' => $incident->latitude,
                'longitude' => $incident->longitude,
                'cancellation_reason' => $incident->cancellation_reason,
                'commander' => $this->actor($incident->commander),
                'verifier' => $this->snapshotActor(
                    $incident->verifier,
                    $incident->verifier_name_snapshot,
                    $incident->verifier_role_snapshot,
                    $incident->verifier_position_snapshot,
                ),
                'timestamps' => [
                    'verified_at' => $this->date($incident->verified_at),
                    'assigned_at' => $this->date($incident->assigned_at),
                    'responding_at' => $this->date($incident->responding_at),
                    'on_scene_at' => $this->date($incident->on_scene_at),
                    'contained_at' => $this->date($incident->contained_at),
                    'resolved_at' => $this->date($incident->resolved_at),
                    'cancelled_at' => $this->date($incident->cancelled_at),
                ],
            ]),
            'dispatch' => [
                'current_claim_owner' => $this->actor($incident->dispatchClaimOwner),
                'claimed_at' => $this->date($incident->dispatch_claimed_at),
                'claim_history' => $dispatchClaims,
                'station_assignments' => $stationAssignments,
            ],
            'reports' => $incident->reports->map(fn ($report) => [
                'id' => $report->id,
                'reference_number' => $report->reference_number,
                'is_primary' => (bool) $report->is_primary,
                'source' => $report->source,
                'reporter' => [
                    'user_id' => $report->reporter_user_id,
                    'name' => $report->reporter_name ?: $report->reporter?->name ?: 'Anonymous/Not recorded',
                    'phone' => $report->reporter_phone ?: $report->reporter?->phone,
                    'email' => $report->reporter_email ?: $report->reporter?->email,
                ],
                'title' => $report->title,
                'incident_type' => $report->incident_type,
                'description' => $report->description,
                'severity_reported' => $report->severity_reported,
                'people_at_risk' => (bool) $report->people_at_risk,
                'people_at_risk_details' => $report->people_at_risk_details,
                'location' => [
                    'address' => $report->address,
                    'barangay' => $report->barangay,
                    'landmark' => $report->landmark,
                    'latitude' => $report->latitude,
                    'longitude' => $report->longitude,
                ],
                'verification_status' => $report->verification_status,
                'reviewer' => $this->snapshotActor($report->reviewer, $report->review_name_snapshot, $report->review_role_snapshot, $report->review_position_snapshot),
                'reviewed_at' => $this->date($report->reviewed_at),
                'decision' => [
                    'action' => $report->decision_action,
                    'actor' => $this->snapshotActor($report->decisionMaker ?: $report->verifier, $report->decision_name_snapshot, $report->decision_role_snapshot, $report->decision_position_snapshot),
                    'at' => $this->date($report->decision_at ?: $report->verified_at),
                    'rejection_reason' => $report->rejection_reason,
                    'information_request' => $report->information_request,
                ],
                'submitted_at' => $this->date($report->submitted_at),
                'original_reported_at' => $this->date($report->original_reported_at),
                'timeline' => $report->statusHistory->map(fn ($history) => [
                    'status' => $history->status,
                    'title' => $history->title,
                    'description' => $history->description,
                    'actor' => $this->historyActor($history),
                    'occurred_at' => $this->date($history->occurred_at),
                ])->values(),
            ])->values(),
            'personnel_assignments' => $incident->assignments->map(fn ($assignment) => [
                'id' => $assignment->id,
                'personnel' => $this->actor($assignment->personnel),
                'station' => $this->station($assignment->station),
                'assigned_by' => $this->actor($assignment->assigner),
                'role_on_incident' => $assignment->role_on_incident,
                'status' => $assignment->status,
                'assigned_at' => $this->date($assignment->assigned_at),
                'accepted_at' => $this->date($assignment->accepted_at),
                'departed_at' => $this->date($assignment->departed_at),
                'arrived_at' => $this->date($assignment->arrived_at),
                'released_at' => $this->date($assignment->released_at),
                'notes' => $assignment->notes,
            ])->values(),
            'incident_timeline' => $incident->statusHistory->map(fn (IncidentStatusHistory $history) => [
                'status' => $history->status,
                'title' => $history->title,
                'description' => $history->description,
                'actor' => $this->historyActor($history),
                'occurred_at' => $this->date($history->occurred_at),
            ])->values(),
        ];
    }

    private function detailRelations(): array
    {
        return [
            'station:id,name,code,address,municipality_city,province',
            'commander:id,name,email,role,rank,position,station_id',
            'verifier:id,name,email,role,rank,position,station_id',
            'dispatchClaimOwner:id,name,email,role,rank,position,station_id',
            'reports.reporter:id,name,email,phone',
            'reports.reviewer:id,name,email,role,rank,position,station_id',
            'reports.verifier:id,name,email,role,rank,position,station_id',
            'reports.decisionMaker:id,name,email,role,rank,position,station_id',
            'reports.statusHistory.actor:id,name,email,role,rank,position,station_id',
            'stationAssignments.station:id,name,code,address,municipality_city,province',
            'stationAssignments.assigner:id,name,email,role,rank,position,station_id',
            'stationAssignments.accepter:id,name,email,role,rank,position,station_id',
            'stationAssignments.commander:id,name,email,role,rank,position,station_id',
            'assignments.personnel:id,name,email,role,rank,position,station_id',
            'assignments.station:id,name,code,municipality_city',
            'assignments.assigner:id,name,email,role,rank,position,station_id',
            'statusHistory.actor:id,name,email,role,rank,position,station_id',
        ];
    }

    private function summary(Incident $incident): array
    {
        $stations = $incident->relationLoaded('stationAssignments')
            ? $incident->stationAssignments->pluck('station.name')->filter()->unique()->values()
            : collect();

        return [
            'id' => $incident->id,
            'incident_number' => $incident->incident_number,
            'title' => $incident->title,
            'incident_type' => $incident->incident_type,
            'severity' => $incident->severity,
            'status' => $incident->status,
            'barangay' => $incident->barangay,
            'municipality' => $incident->station?->municipality_city ?: $incident->stationAssignments->first()?->station?->municipality_city,
            'primary_station' => $incident->station?->name ?: $incident->stationAssignments->firstWhere('assignment_type', 'primary')?->station?->name,
            'stations' => $stations,
            'report_count' => $incident->reports_count ?? ($incident->relationLoaded('reports') ? $incident->reports->count() : null),
            'personnel_count' => $incident->assignments_count ?? ($incident->relationLoaded('assignments') ? $incident->assignments->count() : null),
            'truck_count' => $incident->relationLoaded('stationAssignments')
                ? $incident->stationAssignments->flatMap(fn ($assignment) => $assignment->truck_ids ?: [])->unique()->count()
                : null,
            'verified_at' => $this->date($incident->verified_at),
            'resolved_at' => $this->date($incident->resolved_at),
        ];
    }

    private function filterOptions(Collection $stations): array
    {
        return [
            'stations' => $stations->map(fn (Station $station) => $this->station($station))->values(),
            'municipalities' => $stations->pluck('municipality_city')->filter()->unique()->sort()->values(),
            'statuses' => $this->incidentStatuses(),
            'severities' => ['low', 'medium', 'high', 'critical'],
        ];
    }

    private function scope(User $actor, Collection $stations): array
    {
        $provincial = $actor->isProvincialBfpAdministrator() || $actor->isProvincialOperationsAdmin();
        return [
            'type' => $provincial ? 'province' : 'station',
            'label' => $provincial ? ($actor->province ?: 'Provincial operational scope') : ($stations->first()?->name ?: 'Assigned station'),
            'read_only' => true,
        ];
    }

    private function actor(?User $user): ?array
    {
        if (!$user) return null;
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => is_string($user->role) ? Roles::label($user->role) : 'Unknown Role',
            'rank' => $user->rank,
            'position' => $user->position,
            'station_id' => $user->station_id,
        ];
    }

    private function snapshotActor(?User $user, ?string $name, ?string $role, ?string $position): ?array
    {
        if (!$user && !$name && !$role && !$position) return null;
        return [
            'id' => $user?->id,
            'name' => $name ?: $user?->name ?: 'Unknown user',
            'email' => $user?->email,
            'role' => $role ?: $user?->role,
            'role_label' => ($role ?: $user?->role) ? Roles::label($role ?: $user->role) : 'Unknown Role',
            'rank' => $user?->rank,
            'position' => $position ?: $user?->position,
            'station_id' => $user?->station_id,
        ];
    }

    private function historyActor($history): ?array
    {
        $metadata = is_array($history->metadata) ? $history->metadata : [];
        return $this->snapshotActor(
            $history->actor,
            $metadata['actor_name'] ?? null,
            $metadata['actor_role'] ?? null,
            $metadata['actor_position'] ?? null,
        );
    }

    private function station(?Station $station): ?array
    {
        if (!$station) return null;
        return [
            'id' => $station->id,
            'code' => $station->code,
            'name' => $station->name,
            'address' => $station->address,
            'municipality_city' => $station->municipality_city,
            'province' => $station->province,
        ];
    }

    private function date($value): ?string
    {
        return $value?->toIso8601String();
    }

    private function incidentStatuses(): array
    {
        return [
            Incident::STATUS_VERIFIED,
            Incident::STATUS_DISPATCHING,
            Incident::STATUS_ASSIGNED,
            Incident::STATUS_RESPONDING,
            Incident::STATUS_ON_SCENE,
            Incident::STATUS_CONTAINED,
            Incident::STATUS_RESOLVED,
            Incident::STATUS_CANCELLED,
        ];
    }
}
