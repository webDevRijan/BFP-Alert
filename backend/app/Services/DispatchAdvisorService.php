<?php

namespace App\Services;

use App\Models\DispatchRecommendation;
use App\Models\Incident;
use App\Models\Station;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DispatchAdvisorService
{
    public function __construct(private readonly StationReadinessService $readiness) {}

    public function generate(Incident $incident, User $actor): array
    {
        abort_unless($actor->canCoordinateProvincialDispatch(), 403);

        $stations = Station::query()
            ->where('is_active', true)
            ->with(['personnel', 'fireTrucks', 'resources', 'municipalAdmin'])
            ->get();

        $ranked = $stations->map(function (Station $station) use ($incident) {
            $snapshot = $this->readiness->forStation($station);
            $ready = $snapshot['readiness'];
            $distance = $this->distance($incident, $station);
            $eta = $distance === null ? null : (int) ceil(4 + ($distance / 40) * 60);

            $statusScore = match ($ready['status']) {
                'ready' => 45, 'limited' => 25, 'unavailable' => 5, default => 0,
            };
            $resourceScore = min(25, $ready['personnel']['available'] * 2)
                + min(20, $ready['trucks']['available'] * 10);
            $distancePenalty = $distance === null ? 12 : min(35, $distance * 1.8);
            $loadPenalty = min(20, $ready['active_incidents'] * 7);
            $score = max(0, min(100, $statusScore + $resourceScore - $distancePenalty - $loadPenalty));

            return [
                'station' => $snapshot['station'],
                'score' => round($score, 2),
                'distance_km' => $distance === null ? null : round($distance, 2),
                'estimated_eta_minutes' => $eta,
                'factors' => [
                    'readiness_status' => $ready['status'],
                    'available_personnel' => $ready['personnel']['available'],
                    'available_trucks' => $ready['trucks']['available'],
                    'active_incidents' => $ready['active_incidents'],
                    'coverage_impact' => $ready['trucks']['available'] <= 1 ? 'high' : 'manageable',
                ],
                'readiness_snapshot' => $ready,
            ];
        })->sortByDesc('score')->values()->take(8);

        DB::transaction(function () use ($incident, $actor, $ranked) {
            DispatchRecommendation::query()->where('incident_id', $incident->id)->delete();
            foreach ($ranked as $item) {
                DispatchRecommendation::query()->create([
                    'incident_id' => $incident->id,
                    'station_id' => $item['station']['id'],
                    'score' => $item['score'],
                    'distance_km' => $item['distance_km'],
                    'estimated_eta_minutes' => $item['estimated_eta_minutes'],
                    'factors' => $item['factors'],
                    'readiness_snapshot' => $item['readiness_snapshot'],
                    'advisor_version' => 'transparent-rules-v1',
                    'generated_at' => now(),
                    'generated_by' => $actor->id,
                ]);
            }
        });

        return [
            'authority' => 'advisory_only',
            'generated_at' => now()->toISOString(),
            'recommendations' => $ranked->all(),
        ];
    }

    private function distance(Incident $incident, Station $station): ?float
    {
        if ($incident->latitude === null || $incident->longitude === null || $station->latitude === null || $station->longitude === null) return null;
        return GeoService::distanceKm((float) $incident->latitude, (float) $incident->longitude, (float) $station->latitude, (float) $station->longitude);
    }
}
