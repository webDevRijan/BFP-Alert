<?php

namespace Tests\Feature;

use App\Models\FireTruck;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\IncidentStationAssignment;
use App\Models\IncidentStatusHistory;
use App\Models\Report;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentRecordsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_provincial_admin_sees_only_records_in_their_province(): void
    {
        $admin = $this->user(Roles::PROVINCIAL_BFP_ADMINISTRATOR, 'Oriental Mindoro');
        $inside = $this->incident($this->station('NJN', 'Naujan Fire Station', 'Oriental Mindoro', 'Naujan'));
        $this->incident($this->station('SAB', 'Sablayan Fire Station', 'Occidental Mindoro', 'Sablayan'));

        $this->actingAs($admin)
            ->getJson('/api/admin/records')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('records.0.id', $inside->id)
            ->assertJsonPath('scope.type', 'province');
    }

    public function test_station_users_cannot_open_another_stations_record(): void
    {
        $own = $this->station('VIC', 'Victoria Fire Station', 'Oriental Mindoro', 'Victoria');
        $otherIncident = $this->incident($this->station('SOC', 'Socorro Fire Station', 'Oriental Mindoro', 'Socorro'));
        $personnel = $this->user(Roles::BFP_PERSONNEL, 'Oriental Mindoro', $own->id);

        $this->actingAs($personnel)
            ->getJson("/api/admin/records/{$otherIncident->id}")
            ->assertNotFound();
    }

    public function test_record_contains_reporter_dispatch_station_personnel_and_truck_chain(): void
    {
        $station = $this->station('CAL', 'Calapan City Fire Station', 'Oriental Mindoro', 'Calapan City');
        $operations = $this->user(Roles::PROVINCIAL_OPERATIONS_ADMIN, 'Oriental Mindoro');
        $municipal = $this->user(Roles::MUNICIPAL_BFP_ADMINISTRATOR, 'Oriental Mindoro', $station->id);
        $responder = $this->user(Roles::BFP_PERSONNEL, 'Oriental Mindoro', $station->id);
        $incident = $this->incident($station);
        $truck = FireTruck::query()->create([
            'station_id' => $station->id,
            'unit_code' => 'ENGINE-01',
            'name' => 'Engine 01',
            'type' => 'fire_engine',
            'status' => 'assigned',
            'is_active' => true,
        ]);

        Report::query()->create([
            'reference_number' => 'RPT-RECORD-001',
            'reporter_name' => 'Juan Citizen',
            'reporter_phone' => '09171234567',
            'source' => 'guest',
            'verification_status' => Report::STATUS_VERIFIED,
            'incident_id' => $incident->id,
            'is_primary' => true,
            'submitted_at' => now()->subMinutes(8),
            'decision_action' => 'verified',
            'decision_by' => $operations->id,
            'decision_at' => now()->subMinutes(5),
        ]);
        IncidentStatusHistory::query()->create([
            'incident_id' => $incident->id,
            'status' => Incident::STATUS_VERIFIED,
            'title' => 'Dispatch coordination claimed',
            'description' => 'Claimed for provincial coordination.',
            'changed_by' => $operations->id,
            'metadata' => ['actor_name' => $operations->name, 'actor_role' => $operations->role],
            'occurred_at' => now()->subMinutes(4),
        ]);
        IncidentStationAssignment::query()->create([
            'incident_id' => $incident->id,
            'station_id' => $station->id,
            'assigned_by' => $operations->id,
            'assignment_type' => 'primary',
            'status' => 'deployed',
            'assigned_at' => now()->subMinutes(3),
            'accepted_at' => now()->subMinutes(2),
            'accepted_by' => $municipal->id,
            'truck_ids' => [$truck->id],
            'personnel_ids' => [$responder->id],
            'commander_id' => $responder->id,
        ]);
        IncidentAssignment::query()->create([
            'incident_id' => $incident->id,
            'user_id' => $responder->id,
            'station_id' => $station->id,
            'assigned_by' => $municipal->id,
            'role_on_incident' => 'Response Commander',
            'status' => 'assigned',
            'assigned_at' => now()->subMinute(),
        ]);

        $this->actingAs($operations)
            ->getJson("/api/admin/records/{$incident->id}")
            ->assertOk()
            ->assertJsonPath('record.reports.0.reporter.name', 'Juan Citizen')
            ->assertJsonPath('record.dispatch.claim_history.0.actor.id', $operations->id)
            ->assertJsonPath('record.dispatch.station_assignments.0.selected_by.id', $operations->id)
            ->assertJsonPath('record.dispatch.station_assignments.0.accepted_by.id', $municipal->id)
            ->assertJsonPath('record.dispatch.station_assignments.0.trucks.0.unit_code', 'ENGINE-01')
            ->assertJsonPath('record.personnel_assignments.0.personnel.id', $responder->id);
    }

    public function test_index_keeps_summary_counts_and_truck_totals_after_query_optimization(): void
    {
        $station = $this->station('NJN', 'Naujan Fire Station', 'Oriental Mindoro', 'Naujan');
        $operations = $this->user(Roles::PROVINCIAL_OPERATIONS_ADMIN, 'Oriental Mindoro');
        $responder = $this->user(Roles::BFP_PERSONNEL, 'Oriental Mindoro', $station->id);
        $incident = $this->incident($station);
        $truck = FireTruck::query()->create([
            'station_id' => $station->id,
            'unit_code' => 'ENGINE-02',
            'name' => 'Engine 02',
            'type' => 'fire_engine',
            'status' => 'available',
            'is_active' => true,
        ]);

        Report::query()->create([
            'reference_number' => 'RPT-SUMMARY-001',
            'reporter_name' => 'Summary Reporter',
            'source' => 'citizen',
            'verification_status' => Report::STATUS_VERIFIED,
            'incident_id' => $incident->id,
            'is_primary' => true,
            'submitted_at' => now(),
        ]);

        IncidentStationAssignment::query()->create([
            'incident_id' => $incident->id,
            'station_id' => $station->id,
            'assigned_by' => $operations->id,
            'assignment_type' => 'primary',
            'status' => 'assigned',
            'assigned_at' => now(),
            'truck_ids' => [$truck->id],
            'personnel_ids' => [$responder->id],
        ]);

        IncidentAssignment::query()->create([
            'incident_id' => $incident->id,
            'user_id' => $responder->id,
            'station_id' => $station->id,
            'assigned_by' => $operations->id,
            'role_on_incident' => 'Responder',
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $this->actingAs($operations)
            ->getJson('/api/admin/records')
            ->assertOk()
            ->assertJsonPath('records.0.id', $incident->id)
            ->assertJsonPath('records.0.report_count', 1)
            ->assertJsonPath('records.0.personnel_count', 1)
            ->assertJsonPath('records.0.truck_count', 1)
            ->assertJsonPath('records.0.primary_station', 'Naujan Fire Station');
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
