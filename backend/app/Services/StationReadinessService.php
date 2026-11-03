<?php

namespace App\Services;

use App\Models\Station;
use Illuminate\Support\Collection;

class StationReadinessService
{
    private const AGGREGATE_FIELDS = [
        'readiness_personnel_total',
        'readiness_personnel_available',
        'readiness_personnel_assigned',
        'readiness_personnel_off_duty',
        'readiness_trucks_total',
        'readiness_trucks_available',
        'readiness_trucks_responding',
        'readiness_trucks_maintenance',
        'readiness_resource_shortages',
        'readiness_active_incidents',
    ];

    public function forStation(Station $station): array
    {
        /*
         * The province-wide board receives aggregate aliases from the
         * controller. Use them directly so the board does not hydrate every
         * personnel/truck/resource row and does not execute per-station
         * incident count queries.
         */
        if ($this->hasAggregateReadiness($station)) {
            return $this->fromAggregates($station);
        }

        $station->loadMissing([
            'personnel',
            'fireTrucks',
            'resources',
            'municipalAdmin',
        ]);

        $personnel = $station->personnel->where('is_active', true);
        $trucks = $station->fireTrucks->where('is_active', true);

        $activeIncidents = $station->incidentAssignments()
            ->whereIn('status', ['assigned', 'accepted', 'deployed'])
            ->count();

        $availablePersonnel = $personnel
            ->where('availability_status', 'available')
            ->count();

        $availableTrucks = $trucks
            ->where('status', 'available')
            ->count();

        $resourceShortages = $station->resources
            ->filter(
                fn ($item) =>
                    $item->quantity_available === 0
                    || $item->condition_status !== 'serviceable',
            )
            ->count();

        return $this->payload(
            $station,
            [
                'personnel_total' => $personnel->count(),
                'personnel_available' => $availablePersonnel,
                'personnel_assigned' => $personnel
                    ->where('availability_status', 'assigned')
                    ->count(),
                'personnel_off_duty' => $personnel
                    ->where('availability_status', 'off_duty')
                    ->count(),
                'trucks_total' => $trucks->count(),
                'trucks_available' => $availableTrucks,
                'trucks_responding' => $trucks
                    ->where('status', 'responding')
                    ->count(),
                'trucks_maintenance' => $trucks
                    ->where('status', 'maintenance')
                    ->count(),
                'active_incidents' => $activeIncidents,
                'resource_shortages' => $resourceShortages,
            ],
        );
    }

    public function forStations(Collection $stations): array
    {
        return $stations
            ->map(fn (Station $station) => $this->forStation($station))
            ->values()
            ->all();
    }

    private function hasAggregateReadiness(Station $station): bool
    {
        $attributes = $station->getAttributes();

        foreach (self::AGGREGATE_FIELDS as $field) {
            if (!array_key_exists($field, $attributes)) {
                return false;
            }
        }

        return true;
    }

    private function fromAggregates(Station $station): array
    {
        return $this->payload(
            $station,
            [
                'personnel_total' =>
                    (int) $station->readiness_personnel_total,
                'personnel_available' =>
                    (int) $station->readiness_personnel_available,
                'personnel_assigned' =>
                    (int) $station->readiness_personnel_assigned,
                'personnel_off_duty' =>
                    (int) $station->readiness_personnel_off_duty,
                'trucks_total' =>
                    (int) $station->readiness_trucks_total,
                'trucks_available' =>
                    (int) $station->readiness_trucks_available,
                'trucks_responding' =>
                    (int) $station->readiness_trucks_responding,
                'trucks_maintenance' =>
                    (int) $station->readiness_trucks_maintenance,
                'active_incidents' =>
                    (int) $station->readiness_active_incidents,
                'resource_shortages' =>
                    (int) $station->readiness_resource_shortages,
            ],
        );
    }

    private function payload(Station $station, array $counts): array
    {
        $status = $this->status(
            (bool) $station->is_active,
            $station->operating_status,
            (int) $counts['personnel_available'],
            (int) $counts['trucks_available'],
            (int) $counts['resource_shortages'],
        );

        return [
            'station' => [
                'id' => $station->id,
                'code' => $station->code,
                'name' => $station->name,
                'address' => $station->address,
                'contact_number' => $station->contact_number,
                'province' => $station->province,
                'municipality_city' => $station->municipality_city,
                'latitude' => $station->latitude,
                'longitude' => $station->longitude,
                'coverage_area' => $station->coverage_area,
                'operating_status' => $station->operating_status,
                'is_active' => (bool) $station->is_active,
                'municipal_admin_id' => $station->municipal_admin_id,
                'municipal_admin' => $station->municipalAdmin
                    ? [
                        'id' => $station->municipalAdmin->id,
                        'name' => $station->municipalAdmin->name,
                        'rank' => $station->municipalAdmin->rank,
                        'position' => $station->municipalAdmin->position,
                    ]
                    : null,
            ],
            'readiness' => [
                'status' => $status,
                'personnel' => [
                    'total' => (int) $counts['personnel_total'],
                    'available' =>
                        (int) $counts['personnel_available'],
                    'assigned' =>
                        (int) $counts['personnel_assigned'],
                    'off_duty' =>
                        (int) $counts['personnel_off_duty'],
                ],
                'trucks' => [
                    'total' => (int) $counts['trucks_total'],
                    'available' =>
                        (int) $counts['trucks_available'],
                    'responding' =>
                        (int) $counts['trucks_responding'],
                    'maintenance' =>
                        (int) $counts['trucks_maintenance'],
                ],
                'active_incidents' =>
                    (int) $counts['active_incidents'],
                'resource_shortages' =>
                    (int) $counts['resource_shortages'],
            ],
        ];
    }

    private function status(
        bool $active,
        ?string $operatingStatus,
        int $personnel,
        int $trucks,
        int $shortages,
    ): string {
        if (!$active || $operatingStatus === 'offline') {
            return 'offline';
        }

        if ($trucks < 1 || $personnel < 2) {
            return 'unavailable';
        }

        if ($personnel < 4 || $shortages > 0) {
            return 'limited';
        }

        return 'ready';
    }
}
