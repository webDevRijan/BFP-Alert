<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Report;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ProvincialOperationsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake();
    }

    public function test_only_one_operations_admin_can_own_an_active_report_review(): void
    {
        $maria=User::factory()->create(['role'=>Roles::PROVINCIAL_OPERATIONS_ADMIN]);
        $juan=User::factory()->create(['role'=>Roles::PROVINCIAL_OPERATIONS_ADMIN]);
        $report=$this->pendingReport();

        $this->actingAs($maria)->postJson("/api/admin/reports/{$report->id}/start-review")->assertOk();
        $this->actingAs($juan)->postJson("/api/admin/reports/{$report->id}/start-review")
            ->assertUnprocessable()->assertJsonValidationErrors('report');

        $report->refresh();
        $this->assertSame($maria->id,$report->reviewed_by);
        $this->assertSame(Roles::PROVINCIAL_OPERATIONS_ADMIN,$report->review_role_snapshot);
    }

    public function test_ordinary_personnel_can_view_but_cannot_claim_or_decide(): void
    {
        $personnel=User::factory()->create(['role'=>Roles::BFP_PERSONNEL]);
        $report=$this->pendingReport();

        $this->actingAs($personnel)->getJson("/api/admin/reports/{$report->id}")->assertOk();
        $this->actingAs($personnel)->postJson("/api/admin/reports/{$report->id}/start-review")->assertForbidden();
        $this->actingAs($personnel)->postJson("/api/admin/reports/{$report->id}/reject",['reason'=>'Not a valid fire report.'])->assertForbidden();
    }

    public function test_verification_snapshots_the_decision_role_and_creates_official_incident(): void
    {
        $admin=User::factory()->create([
            'role'=>Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'position'=>'Provincial Dispatcher',
            'rank'=>'FO3',
        ]);
        $report=$this->pendingReport();

        $this->actingAs($admin)->postJson("/api/admin/reports/{$report->id}/start-review")->assertOk();
        $response=$this->actingAs($admin)->postJson("/api/admin/reports/{$report->id}/verify",['priority'=>'high','severity'=>'high'])->assertCreated();

        $report->refresh();
        $incident=Incident::query()->findOrFail($response->json('incident_id'));
        $this->assertSame('verified',$report->decision_action);
        $this->assertSame($admin->name,$report->decision_name_snapshot);
        $this->assertSame(Roles::PROVINCIAL_OPERATIONS_ADMIN,$report->decision_role_snapshot);
        $this->assertSame('Provincial Dispatcher',$report->decision_position_snapshot);
        $this->assertSame(Roles::PROVINCIAL_OPERATIONS_ADMIN,$incident->verifier_role_snapshot);
        $this->assertSame($admin->name,$incident->verifier_name_snapshot);
    }

    private function pendingReport(): Report
    {
        return Report::query()->create([
            'reference_number'=>'RPT-'.uniqid(),
            'source'=>'guest','reporter_name'=>'Test Reporter','title'=>'Structure fire',
            'incident_type'=>'fire','description'=>'Visible fire and smoke from a residential structure.',
            'severity_reported'=>'high','people_at_risk'=>true,'latitude'=>13.3233,
            'longitude'=>121.3028,'barangay'=>'Test Barangay','verification_status'=>Report::STATUS_PENDING,
            'submitted_at'=>now(),
        ]);
    }
}
