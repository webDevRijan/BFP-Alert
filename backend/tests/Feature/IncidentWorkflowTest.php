<?php
namespace Tests\Feature;
use App\Models\Incident;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
class IncidentWorkflowTest extends TestCase
{
 use RefreshDatabase;
 public function test_bfp_admin_can_assign_personnel_and_assigned_personnel_can_progress_incident(): void
 {
  $station=Station::query()->create(['code'=>'TEST-STATION','name'=>'Test Fire Station','is_active'=>true]);
  $admin=User::factory()->create(['role'=>Roles::BFP_ADMINISTRATOR,'is_active'=>true,'station_id'=>$station->id]);
  $personnel=User::factory()->create(['role'=>Roles::BFP_PERSONNEL,'is_active'=>true,'station_id'=>$station->id]);
  $incident=Incident::query()->create(['incident_number'=>'INC-TEST-001','title'=>'Test Fire','incident_type'=>'fire','priority'=>'high','severity'=>'high','latitude'=>13.3233,'longitude'=>121.3028,'status'=>Incident::STATUS_VERIFIED,'verified_by'=>$admin->id,'verified_at'=>now()]);
  Sanctum::actingAs($admin);
  $this->postJson("/api/admin/incidents/{$incident->id}/assignments",['user_ids'=>[$personnel->id],'station_id'=>$station->id])->assertOk();
  $this->assertDatabaseHas('incident_assignments',['incident_id'=>$incident->id,'user_id'=>$personnel->id]);
  Sanctum::actingAs($personnel);
  $this->patchJson("/api/admin/incidents/{$incident->id}/status",['status'=>Incident::STATUS_RESPONDING])->assertOk()->assertJsonPath('incident.status',Incident::STATUS_RESPONDING);
 }
 public function test_unassigned_personnel_cannot_change_incident_status(): void
 {
  $admin=User::factory()->create(['role'=>Roles::BFP_ADMINISTRATOR,'is_active'=>true]);
  $personnel=User::factory()->create(['role'=>Roles::BFP_PERSONNEL,'is_active'=>true]);
  $incident=Incident::query()->create(['incident_number'=>'INC-TEST-002','title'=>'Test Fire','incident_type'=>'fire','priority'=>'medium','severity'=>'medium','status'=>Incident::STATUS_ASSIGNED,'verified_by'=>$admin->id,'verified_at'=>now(),'assigned_at'=>now()]);
  Sanctum::actingAs($personnel);
  $this->patchJson("/api/admin/incidents/{$incident->id}/status",['status'=>Incident::STATUS_RESPONDING])->assertUnprocessable();
 }
}
