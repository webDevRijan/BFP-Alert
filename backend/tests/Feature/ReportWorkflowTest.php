<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Report;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_submit_report_and_provincial_operations_admin_can_verify_it(): void
    {
        // Guest submits a public incident report.
        $response = $this->postJson('/api/reports', [
            'incident_type' => 'fire',
            'description' => 'Visible flames are coming from a residential building.',
            'severity_reported' => 'high',
            'latitude' => 13.3233,
            'longitude' => 121.3028,
            'barangay' => 'Poblacion',
        ]);

        $response->assertCreated();

        $report = Report::query()->firstOrFail();

        $this->assertSame(
            Report::STATUS_PENDING,
            $report->verification_status
        );

        // A Provincial Operations Admin claims the report for review.
        $provincialAdmin = User::factory()->create([
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($provincialAdmin);

        $this->postJson("/api/admin/reports/{$report->id}/start-review")
            ->assertOk();

        $report->refresh();

        $this->assertSame(
            Report::STATUS_UNDER_REVIEW,
            $report->verification_status
        );

        $this->assertSame(
            $provincialAdmin->id,
            $report->reviewed_by
        );

        // The same admin verifies the report and creates an official incident.
        $this->postJson("/api/admin/reports/{$report->id}/verify", [
            'priority' => 'high',
        ])->assertCreated();

        $report->refresh();

        $this->assertSame(
            Report::STATUS_VERIFIED,
            $report->verification_status
        );

        $this->assertNotNull($report->incident_id);

        $this->assertDatabaseHas('incidents', [
            'id' => $report->incident_id,
            'status' => Incident::STATUS_VERIFIED,
        ]);
    }

    public function test_citizen_can_save_incomplete_draft_then_complete_and_submit_it(): void
    {
        $citizen = User::factory()->create([
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($citizen);

        $this->postJson('/api/citizen/reports', [
            'incident_type' => 'smoke',
            'severity_reported' => 'medium',
            'save_as_draft' => true,
        ])->assertCreated();

        $report = Report::query()->firstOrFail();

        $this->assertSame(
            Report::STATUS_DRAFT,
            $report->verification_status
        );

        $this->postJson("/api/citizen/reports/{$report->id}", [
            'description' => 'Heavy smoke is visible behind several houses.',
            'latitude' => 13.3233,
            'longitude' => 121.3028,
        ])->assertOk();

        $this->postJson("/api/citizen/reports/{$report->id}/submit")
            ->assertOk();

        $this->assertSame(
            Report::STATUS_PENDING,
            $report->fresh()->verification_status
        );
    }

    public function test_system_administrator_cannot_access_operational_report_queue(): void
    {
        $system = User::factory()->create([
            'role' => Roles::SYSTEM_ADMINISTRATOR,
            'is_active' => true,
        ]);

        Sanctum::actingAs($system);

        $this->getJson('/api/admin/reports')
            ->assertForbidden();
    }
}