<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Report;
use App\Models\Station;
use App\Services\SecurityLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BarangayController extends Controller
{
    public function __construct(
        private readonly SecurityLogService $securityLogService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $province = trim((string) ($actor?->province ?? ''));
        $filters = $this->filters($request);

        $base = Barangay::query()
            ->when($province !== '', fn (Builder $query) => $query->where('province', $province));

        $query = (clone $base)
            ->select([
                'barangays.id',
                'barangays.psgc_code',
                'barangays.name',
                'barangays.municipality_city',
                'barangays.municipality_psgc_code',
                'barangays.province',
                'barangays.primary_station_id',
                'barangays.centroid_latitude',
                'barangays.centroid_longitude',
                'barangays.is_active',
                'barangays.created_at',
                'barangays.updated_at',
            ])
            ->with([
                'primaryStation:id,code,name,municipality_city,province,is_active',
            ])
            ->addSelect([
                'incident_count' => Report::query()
                    ->selectRaw('COUNT(DISTINCT incident_id)')
                    ->whereNotNull('incident_id')
                    ->whereColumn('barangay_psgc_code', 'barangays.psgc_code'),
                'last_incident_at' => Report::query()
                    ->selectRaw('MAX(incidents.verified_at)')
                    ->join('incidents', 'incidents.id', '=', 'reports.incident_id')
                    ->whereColumn('reports.barangay_psgc_code', 'barangays.psgc_code'),
                'report_count' => Report::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('barangay_psgc_code', 'barangays.psgc_code'),
            ]);

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort']);

        $page = $query->paginate($filters['per_page'])->withQueryString();

        $stations = Station::query()
            ->select(['id', 'code', 'name', 'municipality_city', 'province', 'is_active'])
            ->when($province !== '', fn (Builder $query) => $query->where('province', $province))
            ->where('is_active', true)
            ->orderBy('municipality_city')
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'assigned' => (clone $base)->whereNotNull('primary_station_id')->count(),
            'unassigned' => (clone $base)->whereNull('primary_station_id')->count(),
            'linked_incidents' => Report::query()
                ->join('barangays', 'barangays.psgc_code', '=', 'reports.barangay_psgc_code')
                ->when($province !== '', fn ($query) => $query->where('barangays.province', $province))
                ->whereNotNull('reports.incident_id')
                ->distinct('reports.incident_id')
                ->count('reports.incident_id'),
        ];

        return response()->json([
            'barangays' => collect($page->items())->map(fn (Barangay $barangay) => $this->payload($barangay))->values(),
            'summary' => $summary,
            'filter_options' => [
                'municipalities' => (clone $base)
                    ->whereNotNull('municipality_city')
                    ->distinct()
                    ->orderBy('municipality_city')
                    ->pluck('municipality_city')
                    ->values(),
                'stations' => $stations->map(fn (Station $station) => [
                    'id' => $station->id,
                    'code' => $station->code,
                    'name' => $station->name,
                    'municipality_city' => $station->municipality_city,
                    'province' => $station->province,
                ])->values(),
                'province' => $province !== '' ? $province : null,
            ],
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

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data = $this->normalizeForActor($request, $data);
        $this->assertStationMatchesProvince($data['primary_station_id'] ?? null, $data['province']);

        $barangay = Barangay::query()->create($data)->load('primaryStation');

        $this->securityLogService->audit(
            $request,
            scope: 'operations',
            action: 'barangay_created',
            description: "{$request->user()->email} created barangay {$barangay->name} ({$barangay->psgc_code}).",
            actor: $request->user(),
            auditable: $barangay,
            metadata: [
                'psgc_code' => $barangay->psgc_code,
                'municipality_city' => $barangay->municipality_city,
                'primary_station_id' => $barangay->primary_station_id,
            ],
        );

        return response()->json([
            'message' => 'Barangay created.',
            'barangay' => $this->payload($this->withStatistics($barangay)),
        ], 201);
    }

    public function update(Request $request, Barangay $barangay): JsonResponse
    {
        $this->assertInActorProvince($request, $barangay);

        $data = $this->validated($request, $barangay);
        $data = $this->normalizeForActor($request, $data);
        $this->assertStationMatchesProvince($data['primary_station_id'] ?? null, $data['province']);

        $before = $barangay->only([
            'psgc_code', 'name', 'municipality_city', 'municipality_psgc_code',
            'province', 'primary_station_id', 'centroid_latitude',
            'centroid_longitude', 'is_active',
        ]);

        $barangay->update($data);
        $barangay->refresh()->load('primaryStation');

        $this->securityLogService->audit(
            $request,
            scope: 'operations',
            action: 'barangay_updated',
            description: "{$request->user()->email} updated barangay {$barangay->name} ({$barangay->psgc_code}).",
            actor: $request->user(),
            auditable: $barangay,
            metadata: [
                'before' => $before,
                'after' => $barangay->only(array_keys($before)),
            ],
        );

        return response()->json([
            'message' => 'Barangay updated.',
            'barangay' => $this->payload($this->withStatistics($barangay)),
        ]);
    }

    public function toggleActive(Request $request, Barangay $barangay): JsonResponse
    {
        $this->assertInActorProvince($request, $barangay);

        $barangay->update(['is_active' => ! $barangay->is_active]);
        $barangay->refresh()->load('primaryStation');

        $this->securityLogService->audit(
            $request,
            scope: 'operations',
            action: $barangay->is_active ? 'barangay_activated' : 'barangay_deactivated',
            description: "{$request->user()->email} ".($barangay->is_active ? 'activated' : 'deactivated')." barangay {$barangay->name} ({$barangay->psgc_code}).",
            actor: $request->user(),
            auditable: $barangay,
            metadata: ['is_active' => $barangay->is_active],
        );

        return response()->json([
            'message' => $barangay->is_active ? 'Barangay activated.' : 'Barangay deactivated.',
            'barangay' => $this->payload($this->withStatistics($barangay)),
        ]);
    }

    public function destroy(Request $request, Barangay $barangay): JsonResponse
    {
        $this->assertInActorProvince($request, $barangay);

        if (Report::query()->where('barangay_psgc_code', $barangay->psgc_code)->exists()) {
            throw ValidationException::withMessages([
                'barangay' => ['This barangay is referenced by report history. Deactivate it instead of deleting it.'],
            ]);
        }

        $snapshot = $barangay->only(['id', 'psgc_code', 'name', 'municipality_city', 'province']);
        $barangay->delete();

        $this->securityLogService->audit(
            $request,
            scope: 'operations',
            action: 'barangay_deleted',
            description: "{$request->user()->email} deleted unused barangay {$snapshot['name']} ({$snapshot['psgc_code']}).",
            actor: $request->user(),
            auditable: $barangay,
            metadata: $snapshot,
        );

        return response()->json(['message' => 'Barangay deleted.']);
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
            'municipality' => ['nullable', 'string', 'max:160'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'assigned', 'unassigned'])],
            'sort' => ['nullable', Rule::in(['name_asc', 'name_desc', 'incidents_desc', 'recent_incident'])],
            'per_page' => ['nullable', 'integer', 'min:8', 'max:100'],
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'municipality' => trim((string) ($validated['municipality'] ?? '')),
            'station_id' => isset($validated['station_id']) ? (int) $validated['station_id'] : null,
            'status' => $validated['status'] ?? '',
            'sort' => $validated['sort'] ?? 'name_asc',
            'per_page' => (int) ($validated['per_page'] ?? 20),
        ];
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function (Builder $inner) use ($search) {
                $inner
                    ->where('barangays.psgc_code', 'like', "%{$search}%")
                    ->orWhere('barangays.name', 'like', "%{$search}%")
                    ->orWhere('barangays.municipality_city', 'like', "%{$search}%");
            });
        }

        if ($filters['municipality'] !== '') {
            $query->where('barangays.municipality_city', $filters['municipality']);
        }

        if ($filters['station_id']) {
            $query->where('barangays.primary_station_id', $filters['station_id']);
        }

        match ($filters['status']) {
            'active' => $query->where('barangays.is_active', true),
            'inactive' => $query->where('barangays.is_active', false),
            'assigned' => $query->whereNotNull('barangays.primary_station_id'),
            'unassigned' => $query->whereNull('barangays.primary_station_id'),
            default => null,
        };
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'name_desc' => $query->orderByDesc('barangays.name')->orderBy('barangays.municipality_city'),
            'incidents_desc' => $query->orderByDesc('incident_count')->orderBy('barangays.name'),
            'recent_incident' => $query->orderByRaw('last_incident_at IS NULL')->orderByDesc('last_incident_at')->orderBy('barangays.name'),
            default => $query->orderBy('barangays.name')->orderBy('barangays.municipality_city'),
        };
    }

    private function validated(Request $request, ?Barangay $barangay = null): array
    {
        $barangayId = $barangay?->id;
        $province = trim((string) ($request->user()?->province ?? $request->input('province', '')));

        return $request->validate([
            'psgc_code' => [
                'required', 'string', 'max:10',
                Rule::unique('barangays', 'psgc_code')->ignore($barangayId),
            ],
            'name' => [
                'required', 'string', 'max:160',
                Rule::unique('barangays', 'name')
                    ->where(fn ($query) => $query
                        ->where('province', $province)
                        ->where('municipality_city', (string) $request->input('municipality_city')))
                    ->ignore($barangayId),
            ],
            'municipality_city' => ['required', 'string', 'max:160'],
            'municipality_psgc_code' => ['nullable', 'string', 'max:10'],
            'province' => ['required', 'string', 'max:100'],
            'primary_station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'centroid_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'centroid_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function normalizeForActor(Request $request, array $data): array
    {
        $actorProvince = trim((string) ($request->user()?->province ?? ''));
        if ($actorProvince !== '') {
            $data['province'] = $actorProvince;
        }

        $data['psgc_code'] = trim($data['psgc_code']);
        $data['name'] = trim($data['name']);
        $data['municipality_city'] = trim($data['municipality_city']);
        $data['municipality_psgc_code'] = filled($data['municipality_psgc_code'] ?? null)
            ? trim((string) $data['municipality_psgc_code'])
            : null;

        return $data;
    }

    private function assertStationMatchesProvince(?int $stationId, string $province): void
    {
        if (! $stationId) {
            return;
        }

        $station = Station::query()->findOrFail($stationId);
        if (mb_strtolower(trim((string) $station->province)) !== mb_strtolower(trim($province))) {
            throw ValidationException::withMessages([
                'primary_station_id' => ['The primary responding station must belong to the same province as the barangay.'],
            ]);
        }
    }

    private function assertInActorProvince(Request $request, Barangay $barangay): void
    {
        $actorProvince = trim((string) ($request->user()?->province ?? ''));
        if ($actorProvince !== '' && strcasecmp($actorProvince, (string) $barangay->province) !== 0) {
            abort(404);
        }
    }

    private function withStatistics(Barangay $barangay): Barangay
    {
        return Barangay::query()
            ->select('barangays.*')
            ->whereKey($barangay->id)
            ->with('primaryStation:id,code,name,municipality_city,province,is_active')
            ->addSelect([
                'incident_count' => Report::query()
                    ->selectRaw('COUNT(DISTINCT incident_id)')
                    ->whereNotNull('incident_id')
                    ->whereColumn('barangay_psgc_code', 'barangays.psgc_code'),
                'last_incident_at' => Report::query()
                    ->selectRaw('MAX(incidents.verified_at)')
                    ->join('incidents', 'incidents.id', '=', 'reports.incident_id')
                    ->whereColumn('reports.barangay_psgc_code', 'barangays.psgc_code'),
                'report_count' => Report::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('barangay_psgc_code', 'barangays.psgc_code'),
            ])
            ->firstOrFail();
    }

    private function payload(Barangay $barangay): array
    {
        return [
            'id' => $barangay->id,
            'psgc_code' => $barangay->psgc_code,
            'name' => $barangay->name,
            'municipality_city' => $barangay->municipality_city,
            'municipality_psgc_code' => $barangay->municipality_psgc_code,
            'province' => $barangay->province,
            'centroid' => [
                'latitude' => $barangay->centroid_latitude,
                'longitude' => $barangay->centroid_longitude,
            ],
            'primary_station' => $barangay->primaryStation
                ? [
                    'id' => $barangay->primaryStation->id,
                    'code' => $barangay->primaryStation->code,
                    'name' => $barangay->primaryStation->name,
                    'municipality_city' => $barangay->primaryStation->municipality_city,
                    'province' => $barangay->primaryStation->province,
                    'is_active' => (bool) $barangay->primaryStation->is_active,
                ]
                : null,
            'is_active' => (bool) $barangay->is_active,
            'statistics' => [
                'incidents' => (int) ($barangay->incident_count ?? 0),
                'reports' => (int) ($barangay->report_count ?? 0),
                'last_incident_at' => $barangay->last_incident_at
                    ? (string) $barangay->last_incident_at
                    : null,
            ],
            'created_at' => $barangay->created_at?->toISOString(),
            'updated_at' => $barangay->updated_at?->toISOString(),
        ];
    }
}
