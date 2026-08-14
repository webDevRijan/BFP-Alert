<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentStationAssignment;
use App\Models\Report;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_provincial_operations_admin_sees_only_their_province(): void
    {
        $admin = $this->user(Roles::PROVINCIAL_OPERATIONS_ADMIN, 'Oriental Mindoro');
        $inside = $this->station('NJN', 'Naujan Fire Station', 'Oriental Mindoro', 'Naujan');
        $outside = $this->station('BACO', 'Baco Fire Station', 'Occidental Mindoro', 'Baco');

        $this->incident($inside);
        $this->incident($outside);

        $this->actingAs($admin)
            ->getJson('/api/admin/analytics?from='.now()->subDay()->toDateString().'&to='.now()->toDateString())
            ->assertOk()
            ->assertJsonPath('summary.total_incidents', 1)
            ->assertJsonPath('scope.type', 'province')
            ->assertJsonCount(1, 'filter_options.stations');
    }

    public function test_municipal_admin_cannot_select_another_station(): void
    {
        $own = $this->station('VIC', 'Victoria Fire Station', 'Oriental Mindoro', 'Victoria');
        $other = $this->station('SOC', 'Socorro Fire Station', 'Oriental Mindoro', 'Socorro');
        $admin = $this->user(Roles::MUNICIPAL_BFP_ADMINISTRATOR, 'Oriental Mindoro', $own->id);
        $own->update(['municipal_admin_id' => $admin->id]);

        $this->actingAs($admin)
            ->getJson('/api/admin/analytics?station_id='.$other->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('station_id');
    }

    public function test_bfp_personnel_receives_read_only_station_analytics(): void
    {
        $station = $this->station('CAL', 'Calapan City Fire Station', 'Oriental Mindoro', 'Calapan City');
        $personnel = $this->user(Roles::BFP_PERSONNEL, 'Oriental Mindoro', $station->id);
        $incident = $this->incident($station);
        IncidentStationAssignment::query()->create([
            'incident_id' => $incident->id,
            'station_id' => $station->id,
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);
        Report::query()->create([
            'reference_number' => 'RPT-TEST-001',
            'source' => 'citizen',
            'verification_status' => Report::STATUS_VERIFIED,
            'incident_id' => $incident->id,
            'submitted_at' => now()->subMinutes(5),
            'decision_at' => now(),
        ]);

        $this->actingAs($personnel)
            ->getJson('/api/admin/analytics?from='.now()->subDay()->toDateString().'&to='.now()->toDateString())
            ->assertOk()
            ->assertJsonPath('scope.type', 'station')
            ->assertJsonPath('scope.read_only', true)
            ->assertJsonPath('summary.total_reports', 1)
            ->assertJsonPath('summary.total_incidents', 1);
    }

    private function user(string $role, string $province, ?int $stationId = null): User
    {
        return User::query()->create([
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password123',
            'role' => $role,
            'province' => $province,
            'station_id' => $stationId,
            'availability_status' => 'available',
            'is_active' => true,
        ]);
    }

    private function station(string $code, string $name, string $province, string $municipality): Station
    {
        return Station::query()->create([
            'code' => $code,
            'name' => $name,
            'address' => $municipality,
            'province' => $province,
            'municipality_city' => $municipality,
            'operating_status' => 'operational',
            'is_active' => true,
        ]);
    }

    private function incident(Station $station): Incident
    {
        return Incident::query()->create([
            'incident_number' => 'INC-'.fake()->unique()->numerify('######'),
            'title' => 'Structure fire',
            'incident_type' => 'structure_fire',
            'priority' => 'high',
            'severity' => 'high',
            'status' => Incident::STATUS_VERIFIED,
            'station_id' => $station->id,
            'verified_at' => now(),
        ]);
    }
}
