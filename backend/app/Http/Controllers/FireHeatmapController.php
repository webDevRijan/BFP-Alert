<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Station;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FireHeatmapController extends Controller
{
    public function citizen(Request $request): JsonResponse
    {
        return $this->heatmap($request, Incident::query(), 'public');
    }

    public function admin(Request $request): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor?->isBfpAdministrator(), 403);

        $query = Incident::query();
        if ($actor->isMunicipalBfpAdministrator()) {
            // Fail closed if the administrator has no assigned station.
            $stationId = $actor->station_id;
            abort_unless($stationId, 403, 'No assigned station.');
            $query->where(function (Builder $scope) use ($stationId) {
                $scope->where('station_id', $stationId)
                    ->orWhereHas('stationAssignments', fn (Builder $assignment) => $assignment->where('station_id', $stationId));
            });
            return $this->heatmap($request, $query, 'station');
        }

        // Province-wide admins see their assigned province. Unassigned incidents
        // require a matching primary report when the account has a province.
        if (filled($actor->province)) {
            $province = $actor->province;
            $stations = Station::query()->where('province', $province)->select('id');
            $query->where(function (Builder $scope) use ($stations, $province) {
                $scope->whereIn('station_id', $stations)
                    ->orWhereHas('stationAssignments', fn (Builder $assignment) => $assignment->whereIn('station_id', $stations))
                    ->orWhere(function (Builder $unassigned) use ($province) {
                        $unassigned->whereNull('station_id')->whereDoesntHave('stationAssignments')
                            ->whereHas('reports', fn (Builder $report) => $report->where('is_primary', true)->where('province', $province));
                    });
            });
        }

        return $this->heatmap($request, $query, 'province');
    }

    private function heatmap(Request $request, Builder $query, string $scope): JsonResponse
    {
        $input = $request->validate(['days' => ['sometimes', 'integer', Rule::in([30, 90, 365])]]);
        $days = (int) ($input['days'] ?? 90);
        $to = now();
        $from = $to->copy()->subDays($days);
        $query->where('incident_type', 'fire')
            ->whereBetween('verified_at', [$from, $to])
            ->where('status', '!=', Incident::STATUS_CANCELLED);

        // The canonical incidents table counts a fire once, even with many reports.
        // No per-report identifiers or precise coordinates are returned.
        $total = (clone $query)->count();
        $cells = $query->whereNotNull('latitude')->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])->whereBetween('longitude', [-180, 180])
            ->where(fn (Builder $location) => $location->where('latitude', '!=', 0)->orWhere('longitude', '!=', 0))
            ->selectRaw('ROUND(latitude, 2) AS cell_lat, ROUND(longitude, 2) AS cell_lng, COUNT(*) AS incident_count')
            ->groupByRaw('ROUND(latitude, 2), ROUND(longitude, 2)')
            ->toBase()->get()
            ->map(fn ($cell) => [
                'lat' => (float) $cell->cell_lat,
                'lng' => (float) $cell->cell_lng,
                'count' => (int) $cell->incident_count,
            ])->values();

        $mapped = $cells->sum('count');

        return response()->json([
            'scope' => $scope,
            'days' => $days,
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'total' => $total,
            'mapped' => $mapped,
            'unmapped' => max(0, $total - $mapped),
            'grid_degrees' => 0.01,
            'cells' => $cells,
        ])->header('Cache-Control', 'private, no-store');
    }
}
