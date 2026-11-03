<?php
namespace Tests\Feature;

use App\Models\FireTruck;
use App\Models\Incident;
use App\Models\IncidentStationAssignment;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IncidentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_personnel_can_progress_incident_after_station_dispatch_and_team_composition(): void
    {
        // Create the station.
        $station = Station::query()->create([
            'code' => 'TEST-STATION',
            'name' => 'Test Fire Station',
            'is_active' => true,
        ]);

        // Create the municipal administrator assigned to this station.
        $municipalAdmin = User::factory()->create([
            'role' => Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            'is_active' => true,
            'station_id' => $station->id,
        ]);

        $station->update([
            'municipal_admin_id' => $municipalAdmin->id,
        ]);

        // Create the Provincial Operations Administrator.
        $provincialAdmin = User::factory()->create([
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'is_active' => true,
        ]);

        // Create available station personnel.
        $personnel = User::factory()->create([
            'role' => Roles::BFP_PERSONNEL,
            'is_active' => true,
            'station_id' => $station->id,
            'availability_status' => 'available',
        ]);

        // Create an available fire truck.
        $truck = FireTruck::query()->create([
            'station_id' => $station->id,
            'unit_code' => 'ENGINE-TEST-001',
            'name' => 'Test Fire Engine',
            'type' => 'fire_engine',
            'status' => 'available',
            'is_active' => true,
        ]);

        // Create a verified incident awaiting dispatch.
        $incident = Incident::query()->create([
            'incident_number' => 'INC-TEST-001',
            'title' => 'Test Fire',
            'incident_type' => 'fire',
            'priority' => 'high',
            'severity' => 'high',
            'latitude' => 13.3233,
            'longitude' => 121.3028,
            'status' => Incident::STATUS_VERIFIED,
            'verified_by' => $provincialAdmin->id,
            'verified_at' => now(),
        ]);

        // Step 1: Provincial Operations Administrator claims dispatch.
        Sanctum::actingAs($provincialAdmin);

        $this->postJson("/api/admin/dispatch/{$incident->id}/claim")
            ->assertOk();

        // Step 2: Provincial Operations Administrator assigns the station.
        $this->postJson("/api/admin/dispatch/{$incident->id}/stations", [
            'station_ids' => [$station->id],
            'notes' => 'Primary station assignment for testing.',
        ])->assertOk();

        $stationAssignment = IncidentStationAssignment::query()
            ->where('incident_id', $incident->id)
            ->where('station_id', $station->id)
            ->firstOrFail();

        $this->assertDatabaseHas('incident_station_assignments', [
            'incident_id' => $incident->id,
            'station_id' => $station->id,
            'status' => 'assigned',
        ]);

        // Step 3: Municipal administrator accepts the station assignment.
        Sanctum::actingAs($municipalAdmin);

        $this->postJson("/api/admin/station-assignments/{$stationAssignment->id}/accept")
            ->assertOk()
            ->assertJsonPath('assignment.status', 'accepted');

        // Step 4: Municipal administrator composes and deploys the response team.
        $this->postJson("/api/admin/station-assignments/{$stationAssignment->id}/compose-response", [
            'truck_ids' => [$truck->id],
            'personnel_ids' => [$personnel->id],
            'commander_id' => $personnel->id,
            'notes' => 'Test response team deployment.',
        ])
            ->assertOk()
            ->assertJsonPath('incident.status', Incident::STATUS_ASSIGNED);

        // Confirm that the personnel was assigned to the incident.
        $this->assertDatabaseHas('incident_assignments', [
            'incident_id' => $incident->id,
            'user_id' => $personnel->id,
            'station_id' => $station->id,
            'status' => 'assigned',
        ]);

        // Confirm that the personnel and truck are now assigned.
        $this->assertDatabaseHas('users', [
            'id' => $personnel->id,
            'availability_status' => 'assigned',
        ]);

        $this->assertDatabaseHas('fire_trucks', [
            'id' => $truck->id,
            'status' => 'assigned',
        ]);

        // Step 5: Assigned personnel can update the incident status.
        Sanctum::actingAs($personnel);

        $this->patchJson("/api/admin/incidents/{$incident->id}/status", [
            'status' => Incident::STATUS_RESPONDING,
        ])
            ->assertOk()
            ->assertJsonPath('incident.status', Incident::STATUS_RESPONDING);
    }

    public function test_unassigned_personnel_cannot_change_incident_status(): void
    {
        $admin = User::factory()->create([
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'is_active' => true,
        ]);

        $personnel = User::factory()->create([
            'role' => Roles::BFP_PERSONNEL,
            'is_active' => true,
        ]);

        $incident = Incident::query()->create([
            'incident_number' => 'INC-TEST-002',
            'title' => 'Test Fire',
            'incident_type' => 'fire',
            'priority' => 'medium',
            'severity' => 'medium',
            'status' => Incident::STATUS_ASSIGNED,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'assigned_at' => now(),
        ]);

        Sanctum::actingAs($personnel);

        $this->patchJson("/api/admin/incidents/{$incident->id}/status", [
            'status' => Incident::STATUS_RESPONDING,
        ])->assertUnprocessable();
    }
}
