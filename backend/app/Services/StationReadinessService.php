<?php

namespace App\Services;

use App\Models\Station;
use Illuminate\Support\Collection;

class StationReadinessService
{
    public function forStation(Station $station): array
    {
        $station->loadMissing(['personnel', 'fireTrucks', 'resources', 'municipalAdmin']);

        $personnel = $station->personnel->where('is_active', true);
        $trucks = $station->fireTrucks->where('is_active', true);
        $activeIncidents = $station->incidentAssignments()
            ->whereIn('status', ['assigned', 'accepted', 'deployed'])
            ->count();

        $availablePersonnel = $personnel->where('availability_status', 'available')->count();
        $availableTrucks = $trucks->where('status', 'available')->count();
        $resourceShortages = $station->resources
            ->filter(fn ($item) => $item->quantity_available === 0 || $item->condition_status !== 'serviceable')
            ->count();

        $status = $this->status(
            $station->is_active,
            $station->operating_status,
            $availablePersonnel,
            $availableTrucks,
            $resourceShortages,
        );

        return [
            'station' => [
                'id' => $station->id,
                'code' => $station->code,
                'name' => $station->name,
                'address' => $station->address,
                'province' => $station->province,
                'municipality_city' => $station->municipality_city,
                'latitude' => $station->latitude,
                'longitude' => $station->longitude,
                'operating_status' => $station->operating_status,
                'is_active' => $station->is_active,
                'municipal_admin' => $station->municipalAdmin ? [
                    'id' => $station->municipalAdmin->id,
                    'name' => $station->municipalAdmin->name,
                    'rank' => $station->municipalAdmin->rank,
                    'position' => $station->municipalAdmin->position,
                ] : null,
            ],
            'readiness' => [
                'status' => $status,
                'personnel' => [
                    'total' => $personnel->count(),
                    'available' => $availablePersonnel,
                    'assigned' => $personnel->where('availability_status', 'assigned')->count(),
                    'off_duty' => $personnel->where('availability_status', 'off_duty')->count(),
                ],
                'trucks' => [
                    'total' => $trucks->count(),
                    'available' => $availableTrucks,
                    'responding' => $trucks->where('status', 'responding')->count(),
                    'maintenance' => $trucks->where('status', 'maintenance')->count(),
                ],
                'active_incidents' => $activeIncidents,
                'resource_shortages' => $resourceShortages,
            ],
        ];
    }

    public function forStations(Collection $stations): array
    {
        return $stations->map(fn (Station $station) => $this->forStation($station))->values()->all();
    }

    private function status(bool $active, ?string $operatingStatus, int $personnel, int $trucks, int $shortages): string
    {
        if (!$active || $operatingStatus === 'offline') return 'offline';
        if ($trucks < 1 || $personnel < 2) return 'unavailable';
        if ($personnel < 4 || $shortages > 0) return 'limited';
        return 'ready';
    }
}
