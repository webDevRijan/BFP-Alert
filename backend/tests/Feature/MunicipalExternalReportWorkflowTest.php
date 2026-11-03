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

class MunicipalExternalReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_municipal_admin_can_verify_external_phone_report_and_create_incident(): void
    {
        $station = $this->station('MUN', 'Municipal Fire Station', 'Oriental Mindoro', 'Calapan City');
        $municipal = $this->user(Roles::MUNICIPAL_BFP_ADMINISTRATOR, $station->id, $station);
        $provincial = $this->user(Roles::PROVINCIAL_BFP_ADMINISTRATOR, null, $station);
        $report = Report::query()->create([
            'reference_number' => 'RPT-MUN-001',
            'source' => 'station_call',
            'station_id' => $station->id,
            'reporter_name' => 'Citizen Caller',
            'reporter_phone' => '09171234567',
            'title' => 'House fire reported by phone',
            'incident_type' => 'fire',
            'description' => 'Caller reported visible flames and smoke from a residential house.',
            'severity_reported' => 'high',
            'people_at_risk' => true,
            'province' => 'Oriental Mindoro',
            'municipality_city' => 'Calapan City',
            'barangay' => 'San Vicente',
            'verification_status' => Report::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        $this->actingAs($municipal)
            ->postJson("/api/admin/reports/{$report->id}/verify-external", [
                'title' => 'House fire',
                'priority' => 'high',
                'severity' => 'high',
            ])
            ->assertCreated();

        $report->refresh();
        $incident = Incident::query()->where('verified_by', $municipal->id)->firstOrFail();

        $this->assertSame(Report::STATUS_VERIFIED, $report->verification_status);
        $this->assertSame($station->id, $incident->station_id);
        $this->assertSame($municipal->id, $incident->verified_by);

        $this->actingAs($provincial)
            ->getJson('/api/admin/incidents')
            ->assertOk()
            ->assertJsonFragment(['incident_number' => $incident->incident_number]);
    }

    public function test_municipal_admin_verification_assigns_incident_to_own_station(): void
    {
        $station = $this->station('MUN-VERIFY', 'Municipal Fire Station Verify', 'Oriental Mindoro', 'Calapan City');
        $municipal = $this->user(Roles::MUNICIPAL_BFP_ADMINISTRATOR, $station->id, $station);

        $report = Report::query()->create([
            'reference_number' => 'RPT-MUN-VERIFY-001',
            'source' => 'station_call',
            'station_id' => $station->id,
            'reporter_name' => 'Phone Caller',
            'reporter_phone' => '09181234567',
            'title' => 'Garage fire report',
            'incident_type' => 'fire',
            'description' => 'Fire seen near a garage structure.',
            'severity_reported' => 'high',
            'people_at_risk' => true,
            'province' => 'Oriental Mindoro',
            'municipality_city' => 'Calapan City',
            'barangay' => 'San Vicente',
            'verification_status' => Report::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        $this->actingAs($municipal)
            ->postJson("/api/admin/reports/{$report->id}/verify-external", [
                'title' => 'Garage fire',
                'priority' => 'high',
                'severity' => 'high',
            ])
            ->assertCreated();

        $incident = Incident::query()
            ->where('verified_by', $municipal->id)
            ->firstOrFail();

        $this->assertSame($station->id, $incident->station_id);
        $this->assertSame(Incident::STATUS_ASSIGNED, $incident->status);
    }

    public function test_municipal_admin_cannot_verify_another_stations_external_report(): void
    {
        $ownStation = $this->station('OWN', 'Own Fire Station', 'Oriental Mindoro', 'Calapan City');
        $otherStation = $this->station('OTHER', 'Other Fire Station', 'Oriental Mindoro', 'Naujan');

        $municipal = $this->user(
            Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            $ownStation->id,
            $ownStation
        );

        $report = Report::query()->create([
            'reference_number' => 'RPT-OTHER-001',
            'source' => 'station_call',
            'station_id' => $otherStation->id,
            'reporter_name' => 'Phone Caller',
            'reporter_phone' => '09181234567',
            'title' => 'Fire reported to another station',
            'incident_type' => 'fire',
            'description' => 'A fire was reported in another municipality.',
            'severity_reported' => 'high',
            'people_at_risk' => true,
            'province' => 'Oriental Mindoro',
            'municipality_city' => 'Naujan',
            'barangay' => 'Poblacion',
            'verification_status' => Report::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        $this->actingAs($municipal)
            ->postJson("/api/admin/reports/{$report->id}/verify-external", [
                'title' => 'Fire report',
                'priority' => 'high',
                'severity' => 'high',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'station_id' => $otherStation->id,
            'verification_status' => Report::STATUS_PENDING,
        ]);

        $this->assertDatabaseCount('incidents', 0);
    }

    public function test_municipal_admin_cannot_verify_citizen_reports(): void
    {
        $station = $this->station('CIT', 'Citizen Test Station', 'Oriental Mindoro', 'Calapan City');

        $municipal = $this->user(
            Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            $station->id,
            $station
        );

        $report = Report::query()->create([
            'reference_number' => 'RPT-CITIZEN-001',
            'source' => 'citizen',
            'station_id' => null,
            'reporter_name' => 'Citizen Reporter',
            'reporter_phone' => '09181234567',
            'title' => 'Citizen fire report',
            'incident_type' => 'fire',
            'description' => 'A citizen reported a residential fire.',
            'severity_reported' => 'high',
            'people_at_risk' => true,
            'province' => 'Oriental Mindoro',
            'municipality_city' => 'Calapan City',
            'barangay' => 'San Vicente',
            'verification_status' => Report::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        $this->actingAs($municipal)
            ->postJson("/api/admin/reports/{$report->id}/verify-external", [
                'title' => 'Citizen fire report',
                'priority' => 'high',
                'severity' => 'high',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'verification_status' => Report::STATUS_PENDING,
        ]);

        $this->assertDatabaseCount('incidents', 0);
    }

    public function test_municipal_admin_cannot_retry_another_stations_external_report(): void
    {
        $ownStation = $this->station(
            'RETRY-OWN',
            'Own Retry Station',
            'Oriental Mindoro',
            'Calapan City'
        );

        $otherStation = $this->station(
            'RETRY-OTHER',
            'Other Retry Station',
            'Oriental Mindoro',
            'Naujan'
        );

        $municipal = $this->user(
            Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            $ownStation->id,
            $ownStation
        );

        $submissionId = '550e8400-e29b-41d4-a716-446655440000';

        Report::query()->create([
            'reference_number' => 'RPT-RETRY-OTHER-001',
            'source' => 'station_call',
            'station_id' => $otherStation->id,
            'client_submission_id' => $submissionId,
            'reporter_name' => 'Phone Caller',
            'title' => 'External report from another station',
            'incident_type' => 'fire',
            'description' => 'A fire was reported in another municipality.',
            'severity_reported' => 'high',
            'people_at_risk' => true,
            'province' => 'Oriental Mindoro',
            'municipality_city' => 'Naujan',
            'barangay' => 'Poblacion',
            'verification_status' => Report::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        $this->actingAs($municipal)
            ->postJson('/api/admin/reports/manual', [
                'source' => 'station_call',
                'incident_type' => 'fire',
                'title' => 'Retry attempt',
                'description' => 'Testing unauthorized external report retry.',
                'severity_reported' => 'high',
                'province' => 'Oriental Mindoro',
                'municipality_city' => 'Naujan',
                'barangay' => 'Poblacion',
                'people_at_risk' => true,
                'client_submission_id' => $submissionId,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('reports', [
            'reference_number' => 'RPT-RETRY-OTHER-001',
            'station_id' => $otherStation->id,
            'client_submission_id' => $submissionId,
        ]);

        $this->assertDatabaseCount('incidents', 0);
    }

    public function test_municipal_admin_can_request_backup_and_provincial_admin_can_approve_it(): void
    {
        $primaryStation = $this->station('PRI', 'Primary Fire Station', 'Oriental Mindoro', 'Calapan City');
        $backupStation = $this->station('BKP', 'Backup Fire Station', 'Oriental Mindoro', 'Naujan');
        $municipal = $this->user(Roles::MUNICIPAL_BFP_ADMINISTRATOR, $primaryStation->id, $primaryStation);
        $provincial = $this->user(Roles::PROVINCIAL_BFP_ADMINISTRATOR, null, $primaryStation);
        $incident = Incident::query()->create([
            'incident_number' => 'INC-BACKUP-001',
            'title' => 'Warehouse fire',
            'incident_type' => 'fire',
            'priority' => 'high',
            'severity' => 'high',
            'status' => Incident::STATUS_ASSIGNED,
            'station_id' => $primaryStation->id,
            'verified_by' => $provincial->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($municipal)
            ->postJson('/api/admin/backup-requests', [
                'incident_id' => $incident->id,
                'requested_station_id' => $backupStation->id,
                'reason' => 'Need additional personnel and one tanker for containment.',
                'requested_personnel' => '2 firefighters',
                'requested_resources' => '1 tanker, 1 rescue support',
            ])
            ->assertCreated();

        $backupRequest = \App\Models\BackupRequest::query()->firstOrFail();
        $this->assertSame('pending', $backupRequest->status);

        $this->actingAs($provincial)
            ->postJson("/api/admin/backup-requests/{$backupRequest->id}/approve")
            ->assertOk();

        $backupRequest->refresh();
        $this->assertSame('approved', $backupRequest->status);
        $this->assertTrue(
            IncidentStationAssignment::query()
                ->where('incident_id', $incident->id)
                ->where('station_id', $backupStation->id)
                ->where('assignment_type', 'backup')
                ->exists()
        );
    }

    public function test_municipal_admin_can_encode_manual_external_report(): void
    {
        $station = $this->station('MUN2', 'Municipal Fire Station Two', 'Oriental Mindoro', 'Calapan City');
        $municipal = $this->user(Roles::MUNICIPAL_BFP_ADMINISTRATOR, $station->id, $station);

        $this->actingAs($municipal)
            ->postJson('/api/admin/reports/manual', [
                'source' => 'station_call',
                'incident_type' => 'fire',
                'title' => 'Warehouse blaze',
                'description' => 'Witnessed visible flames and smoke from a warehouse near the highway.',
                'severity_reported' => 'high',
                'province' => 'Oriental Mindoro',
                'municipality_city' => 'Calapan City',
                'barangay' => 'San Vicente',
                'people_at_risk' => true,
            ])
            ->assertCreated();

        $incident = Incident::query()->where('verified_by', $municipal->id)->firstOrFail();
        $this->assertDatabaseHas('reports', [
            'source' => 'station_call',
            'station_id' => $station->id,
            'incident_type' => 'fire',
            'verification_status' => Report::STATUS_VERIFIED,
            'incident_id' => $incident->id,
        ]);
        $this->assertSame($station->id, $incident->station_id);
        $this->assertSame(Incident::STATUS_ASSIGNED, $incident->status);
    }

    public function test_bfp_personnel_only_sees_incidents_from_their_assigned_station(): void
    {
        $naujanStation = $this->station('NAU', 'Naujan Fire Station', 'Oriental Mindoro', 'Naujan');
        $calapanStation = $this->station('CAL', 'Calapan Fire Station', 'Oriental Mindoro', 'Calapan City');
        $personnel = $this->user(Roles::BFP_PERSONNEL, $naujanStation->id, $naujanStation);

        $naujanIncident = Incident::query()->create([
            'incident_number' => 'INC-NAU-001',
            'title' => 'Naujan warehouse fire',
            'incident_type' => 'fire',
            'priority' => 'high',
            'severity' => 'high',
            'status' => Incident::STATUS_VERIFIED,
            'station_id' => $naujanStation->id,
            'verified_by' => $personnel->id,
            'verified_at' => now(),
        ]);

        Incident::query()->create([
            'incident_number' => 'INC-CAL-001',
            'title' => 'Calapan warehouse fire',
            'incident_type' => 'fire',
            'priority' => 'high',
            'severity' => 'high',
            'status' => Incident::STATUS_VERIFIED,
            'station_id' => $calapanStation->id,
            'verified_by' => $personnel->id,
            'verified_at' => now(),
        ]);

        Incident::query()->create([
            'incident_number' => 'INC-UNASSIGNED-001',
            'title' => 'Victoria test',
            'incident_type' => 'fire',
            'priority' => 'medium',
            'severity' => 'medium',
            'status' => Incident::STATUS_VERIFIED,
            'station_id' => null,
            'verified_by' => $personnel->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($personnel)
            ->getJson('/api/admin/incidents')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['incident_number' => $naujanIncident->incident_number])
            ->assertJsonMissing(['incident_number' => 'INC-CAL-001'])
            ->assertJsonMissing(['incident_number' => 'INC-UNASSIGNED-001']);

        $this->actingAs($personnel)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonFragment(['incident_number' => $naujanIncident->incident_number])
            ->assertJsonMissing(['incident_number' => 'INC-CAL-001'])
            ->assertJsonMissing(['incident_number' => 'INC-UNASSIGNED-001']);
    }

    public function test_municipal_admin_cannot_directly_dispatch_another_municipality_without_provincial_approval(): void
    {
        $primaryStation = $this->station('PRI2', 'Primary Fire Station Two', 'Oriental Mindoro', 'Calapan City');
        $otherStation = $this->station('OTH2', 'Other Municipal Fire Station', 'Oriental Mindoro', 'Puerto Galera');
        $municipal = $this->user(Roles::MUNICIPAL_BFP_ADMINISTRATOR, $primaryStation->id, $primaryStation);
        $incident = Incident::query()->create([
            'incident_number' => 'INC-BACKUP-002',
            'title' => 'Roadside vehicle fire',
            'incident_type' => 'fire',
            'priority' => 'medium',
            'severity' => 'high',
            'status' => Incident::STATUS_VERIFIED,
            'station_id' => $primaryStation->id,
            'verified_by' => $municipal->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($municipal)
            ->postJson("/api/admin/dispatch/{$incident->id}/stations", [
                'station_ids' => [$otherStation->id],
                'notes' => 'Direct dispatch attempt should be rejected.',
            ])
            ->assertStatus(403);
    }

    private function user(string $role, ?int $stationId, Station $station): User
    {
        $user = User::query()->create([
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password123',
            'role' => $role,
            'station_id' => $stationId,
            'province' => 'Oriental Mindoro',
            'availability_status' => 'available',
            'is_active' => true,
        ]);

        $station->update(['municipal_admin_id' => $user->id]);

        return $user;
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
}
