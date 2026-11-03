<?php

namespace App\Http\Controllers;

use App\Models\FireTruck;
use App\Models\IncidentStationAssignment;
use App\Models\Station;
use App\Models\StationResource;
use App\Models\User;
use App\Services\StationReadinessService;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StationOperationsController extends Controller
{
    public function __construct(private readonly StationReadinessService $readiness) {}

    public function index(Request $request): JsonResponse
    {
        /*
         * The readiness board only needs aggregate operational counts.
         * Avoid loading every personnel, truck, and resource row for every
         * station and avoid one active-incident count query per station.
         */
        $query = Station::query()
            ->with([
                'municipalAdmin:id,name,rank,position',
            ])
            ->withCount([
                'personnel as readiness_personnel_total' => fn ($query) =>
                    $query->where('is_active', true),
                'personnel as readiness_personnel_available' => fn ($query) =>
                    $query->where('is_active', true)
                        ->where('availability_status', 'available'),
                'personnel as readiness_personnel_assigned' => fn ($query) =>
                    $query->where('is_active', true)
                        ->where('availability_status', 'assigned'),
                'personnel as readiness_personnel_off_duty' => fn ($query) =>
                    $query->where('is_active', true)
                        ->where('availability_status', 'off_duty'),

                'fireTrucks as readiness_trucks_total' => fn ($query) =>
                    $query->where('is_active', true),
                'fireTrucks as readiness_trucks_available' => fn ($query) =>
                    $query->where('is_active', true)
                        ->where('status', 'available'),
                'fireTrucks as readiness_trucks_responding' => fn ($query) =>
                    $query->where('is_active', true)
                        ->where('status', 'responding'),
                'fireTrucks as readiness_trucks_maintenance' => fn ($query) =>
                    $query->where('is_active', true)
                        ->where('status', 'maintenance'),

                'resources as readiness_resource_shortages' => fn ($query) =>
                    $query->where(function ($resourceQuery) {
                        $resourceQuery
                            ->where('quantity_available', 0)
                            ->orWhere('condition_status', '!=', 'serviceable');
                    }),

                'incidentAssignments as readiness_active_incidents' => fn ($query) =>
                    $query->whereIn('status', ['assigned', 'accepted', 'deployed']),
            ])
            ->orderBy('municipality_city')
            ->orderBy('name');

        if ($request->filled('province')) {
            $query->where('province', $request->string('province'));
        }

        if ($request->boolean('active_only', true)) {
            $query->where('is_active', true);
        }

        return response()->json([
            'stations' => $this->readiness->forStations($query->get()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isProvincialBfpAdministrator(), 403);

        $data = $this->validateStation($request);
        $this->ensureProvince($request->user(), $data['province']);

        $station = DB::transaction(function () use ($data) {
            $station = Station::query()->create($data);
            $this->syncMunicipalAdministrator($station);

            return $station;
        });

        return response()->json([
            'message' => 'Station created.',
            'station' => $this->readiness->forStation($station),
        ], 201);
    }

    public function update(Request $request, Station $station): JsonResponse
    {
        abort_unless($request->user()->isProvincialBfpAdministrator(), 403);

        $data = $this->validateStation($request, $station);
        $this->ensureProvince($request->user(), $data['province']);

        DB::transaction(function () use ($station, $data) {
            $station->update($data);
            $this->syncMunicipalAdministrator($station);
        });

        return response()->json([
            'message' => 'Station updated.',
            'station' => $this->readiness->forStation($station->fresh()),
        ]);
    }

    public function personnel(Request $request, Station $station): JsonResponse
    {
        abort_unless($request->user()->isBfpOperationalUser(), 403);

        return response()->json([
            'personnel' => $station->personnel()
                ->whereIn('role', [
                    Roles::BFP_PERSONNEL,
                    Roles::MUNICIPAL_BFP_ADMINISTRATOR,
                ])
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'email',
                    'phone',
                    'rank',
                    'position',
                    'role',
                    'availability_status',
                    'is_active',
                    'station_id',
                ]),
        ]);
    }

    public function assignments(Request $request): JsonResponse
    {
        $actor = $request->user();

        abort_unless(
            $actor->isMunicipalBfpAdministrator()
                || $actor->isProvincialBfpAdministrator(),
            403,
        );

        $stationId = $actor->isProvincialBfpAdministrator()
            && $request->filled('station_id')
                ? (int) $request->input('station_id')
                : (int) $actor->station_id;

        abort_if(!$stationId, 422, 'A station must be selected.');

        $assignments = IncidentStationAssignment::query()
            ->where('station_id', $stationId)
            ->whereIn('status', ['assigned', 'accepted', 'deployed'])
            ->with(['incident', 'station'])
            ->latest('assigned_at')
            ->get();

        $station = Station::query()
            ->with([
                'fireTrucks' => fn ($query) =>
                    $query->where('is_active', true),
                'personnel' => fn ($query) =>
                    $query->where('is_active', true)
                        ->where('role', Roles::BFP_PERSONNEL),
            ])
            ->findOrFail($stationId);

        return response()->json([
            'assignments' => $assignments
                ->map(fn ($assignment) => [
                    'id' => $assignment->id,
                    'status' => $assignment->status,
                    'assignment_type' => $assignment->assignment_type,
                    'assigned_at' => $assignment->assigned_at?->toISOString(),
                    'notes' => $assignment->notes,
                    'truck_ids' => $assignment->truck_ids ?: [],
                    'personnel_ids' => $assignment->personnel_ids ?: [],
                    'commander_id' => $assignment->commander_id,
                    'incident' => [
                        'id' => $assignment->incident->id,
                        'incident_number' => $assignment->incident->incident_number,
                        'title' => $assignment->incident->title,
                        'priority' => $assignment->incident->priority,
                        'severity' => $assignment->incident->severity,
                        'status' => $assignment->incident->status,
                        'barangay' => $assignment->incident->barangay,
                        'address' => $assignment->incident->address,
                    ],
                    'station' => [
                        'id' => $station->id,
                        'name' => $station->name,
                    ],
                ])
                ->values(),
            'available_personnel' => $station->personnel
                ->where('availability_status', 'available')
                ->values()
                ->map(fn ($person) => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'rank' => $person->rank,
                    'position' => $person->position,
                ]),
            'available_trucks' => $station->fireTrucks
                ->where('status', 'available')
                ->values()
                ->map(fn ($truck) => [
                    'id' => $truck->id,
                    'unit_code' => $truck->unit_code,
                    'name' => $truck->name,
                    'type' => $truck->type,
                    'water_capacity_liters' => $truck->water_capacity_liters,
                ]),
        ]);
    }

    public function storePersonnel(Request $request, Station $station): JsonResponse
    {
        abort_unless($request->user()->canManageStation($station->id), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:40'],
            'rank' => ['nullable', 'string', 'max:80'],
            'position' => ['nullable', 'string', 'max:120'],
            'availability_status' => [
                'required',
                Rule::in([
                    'available',
                    'assigned',
                    'off_duty',
                    'leave',
                    'unavailable',
                ]),
            ],
        ]);

        $user = User::query()->create(array_merge($data, [
            'password' => Hash::make($data['password']),
            'role' => Roles::BFP_PERSONNEL,
            'station_id' => $station->id,
            'province' => $station->province,
            'is_active' => true,
        ]));

        return response()->json([
            'message' => 'BFP personnel account created.',
            'personnel' => $user,
        ], 201);
    }

    public function updatePersonnel(
        Request $request,
        Station $station,
        User $personnel,
    ): JsonResponse {
        abort_unless(
            $request->user()->canManageStation($station->id)
                && (int) $personnel->station_id === (int) $station->id,
            403,
        );

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'rank' => ['nullable', 'string', 'max:80'],
            'position' => ['nullable', 'string', 'max:120'],
            'availability_status' => [
                'sometimes',
                Rule::in([
                    'available',
                    'assigned',
                    'off_duty',
                    'leave',
                    'unavailable',
                ]),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $personnel->update($data);

        return response()->json([
            'message' => 'Personnel record updated.',
            'personnel' => $personnel->fresh(),
        ]);
    }

    public function trucks(Request $request, Station $station): JsonResponse
    {
        return response()->json([
            'trucks' => $station->fireTrucks()
                ->orderBy('unit_code')
                ->get(),
        ]);
    }

    public function storeTruck(Request $request, Station $station): JsonResponse
    {
        abort_unless($request->user()->canManageStation($station->id), 403);

        $data = $this->validateTruck($request, $station);
        $truck = $station->fireTrucks()->create($data);

        return response()->json([
            'message' => 'Fire truck added.',
            'truck' => $truck,
        ], 201);
    }

    public function updateTruck(
        Request $request,
        Station $station,
        FireTruck $truck,
    ): JsonResponse {
        abort_unless(
            $request->user()->canManageStation($station->id)
                && (int) $truck->station_id === (int) $station->id,
            403,
        );

        $truck->update(
            $this->validateTruck($request, $station, $truck),
        );

        return response()->json([
            'message' => 'Fire truck updated.',
            'truck' => $truck->fresh(),
        ]);
    }

    public function resources(Request $request, Station $station): JsonResponse
    {
        return response()->json([
            'resources' => $station->resources()
                ->orderBy('category')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function upsertResource(Request $request, Station $station): JsonResponse
    {
        abort_unless($request->user()->canManageStation($station->id), 403);

        $data = $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:255'],
            'quantity_total' => ['required', 'integer', 'min:0'],
            'quantity_available' => [
                'required',
                'integer',
                'min:0',
                'lte:quantity_total',
            ],
            'condition_status' => [
                'required',
                Rule::in([
                    'serviceable',
                    'limited',
                    'maintenance',
                    'unserviceable',
                ]),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $resource = StationResource::query()->updateOrCreate([
            'station_id' => $station->id,
            'category' => $data['category'],
            'name' => $data['name'],
        ], $data);

        return response()->json([
            'message' => 'Station resource saved.',
            'resource' => $resource,
        ]);
    }

    private function validateStation(
        Request $request,
        ?Station $station = null,
    ): array {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('stations', 'code')->ignore($station?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'province' => ['required', 'string', 'max:120'],
            'municipality_city' => ['required', 'string', 'max:160'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'coverage_area' => ['nullable', 'string', 'max:3000'],
            'operating_status' => [
                'required',
                Rule::in(['operational', 'limited', 'offline']),
            ],
            'is_active' => ['required', 'boolean'],
            'municipal_admin_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query
                        ->where(
                            'role',
                            Roles::MUNICIPAL_BFP_ADMINISTRATOR,
                        )
                        ->where('is_active', true),
                ),
            ],
        ]);
    }

    private function validateTruck(
        Request $request,
        Station $station,
        ?FireTruck $truck = null,
    ): array {
        return $request->validate([
            'unit_code' => [
                'required',
                'string',
                'max:80',
                Rule::unique('fire_trucks', 'unit_code')
                    ->where('station_id', $station->id)
                    ->ignore($truck?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => [
                'required',
                Rule::in([
                    'fire_engine',
                    'tanker',
                    'rescue',
                    'ladder',
                    'ambulance',
                    'support',
                ]),
            ],
            'status' => [
                'required',
                Rule::in([
                    'available',
                    'assigned',
                    'responding',
                    'maintenance',
                    'out_of_service',
                ]),
            ],
            'water_capacity_liters' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'last_inspected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function ensureProvince(User $actor, string $province): void
    {
        if ($actor->province && $actor->province !== $province) {
            throw ValidationException::withMessages([
                'province' => [
                    'Provincial administrators may manage only their assigned province.',
                ],
            ]);
        }
    }

    private function syncMunicipalAdministrator(Station $station): void
    {
        if (!$station->municipal_admin_id) {
            return;
        }

        $administrator = User::query()->findOrFail(
            $station->municipal_admin_id,
        );

        if (
            $administrator->province
            && $administrator->province !== $station->province
        ) {
            throw ValidationException::withMessages([
                'municipal_admin_id' => [
                    'The municipal administrator must belong to the same province as the station.',
                ],
            ]);
        }

        Station::query()
            ->where(
                'municipal_admin_id',
                $station->municipal_admin_id,
            )
            ->where('id', '!=', $station->id)
            ->update(['municipal_admin_id' => null]);

        $administrator->update([
            'station_id' => $station->id,
            'province' => $station->province,
        ]);
    }
}
