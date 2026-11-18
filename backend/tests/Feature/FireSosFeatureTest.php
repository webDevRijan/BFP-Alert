<?php

namespace Tests\Feature;

use App\Models\FireSosAlert;
use App\Models\FireSosDeviceAccess;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FireSosFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('bfp_alert.integrations.firebase.push_enabled', false);
        config()->set('bfp_alert.integrations.email.enabled', false);
    }

    private function citizen(): User
    {
        return User::factory()->create([
            'role' => Roles::CITIZEN,
            'is_active' => true,
            'name' => 'Demo Citizen',
            'email' => 'sos-citizen@example.com',
            'phone' => '09171234567',
            'address' => 'Calapan City, Oriental Mindoro',
        ]);
    }

    private function saveDefault(): void
    {
        $this->putJson('/api/citizen/fire-sos/setup', [
            'default_location' => [
                'address' => 'Home, Calapan City, Oriental Mindoro',
                'lat' => 13.411,
                'lng' => 121.18,
            ],
            'intro_dismissed' => true,
        ])->assertOk()->assertJsonPath('intro_dismissed', true);
    }

    public function test_incomplete_profile_cannot_send_sos(): void
    {
        $citizen = $this->citizen();
        $citizen->update(['phone' => null]);
        Sanctum::actingAs($citizen);

        $this->saveDefault();
        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => (string) Str::uuid(), 'use_default' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('profile');

        $this->assertDatabaseCount('fire_sos_alerts', 0);
    }

    public function test_saved_default_and_new_location_create_separate_priority_alerts(): void
    {
        $citizen = $this->citizen();
        $admin = User::factory()->create([
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN, 'is_active' => true,
        ]);
        Sanctum::actingAs($citizen);

        $this->saveDefault();
        $requestId = (string) Str::uuid();
        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => $requestId, 'use_default' => true,
        ])->assertCreated()->assertJsonPath('alert.location_choice', 'default');

        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => $requestId, 'use_default' => true,
        ])->assertOk();
        $this->assertDatabaseCount('fire_sos_alerts', 1);
        $this->getJson('/api/citizen/fire-sos/setup')
            ->assertOk()
            ->assertJsonPath('active_alert.status', 'new')
            ->assertJsonPath('active_alert.reference_number', FireSosAlert::query()->firstOrFail()->reference_number);
        $this->assertSame(1, UserNotification::query()
            ->where('user_id', $admin->id)->where('type', 'sos.fire_alert')->count());

        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => (string) Str::uuid(), 'use_default' => false,
            'address' => 'Another place, Calapan City', 'lat' => 13.42, 'lng' => 121.19,
        ])->assertStatus(409);

        Sanctum::actingAs($admin);
        $alert = FireSosAlert::query()->firstOrFail();
        $this->postJson('/api/admin/emergency-alerts/'.$alert->id.'/claim')->assertOk();
        $this->patchJson('/api/admin/emergency-alerts/'.$alert->id.'/status', [
            'status' => 'acknowledged',
        ])->assertOk()->assertJsonPath('alert.status', 'acknowledged');

        $this->patchJson('/api/admin/emergency-alerts/'.$alert->id.'/status', [
            'status' => 'closed',
        ])->assertOk()->assertJsonPath('alert.status', 'closed');

        Sanctum::actingAs($citizen);
        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => (string) Str::uuid(), 'use_default' => false,
            'address' => 'Different fire location, Calapan', 'lat' => 13.45, 'lng' => 121.2,
        ])->assertCreated()->assertJsonPath('alert.location_choice', 'new');
        $this->assertDatabaseCount('fire_sos_alerts', 2);
    }

    public function test_only_provincial_verifiers_can_queue_one_standard_report_from_sos(): void
    {
        $citizen = $this->citizen();
        Sanctum::actingAs($citizen);
        $this->saveDefault();

        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => (string) Str::uuid(),
            'use_default' => true,
        ])->assertCreated();

        $alert = FireSosAlert::query()->firstOrFail();
        $endpoint = '/api/admin/emergency-alerts/'.$alert->id.'/queue-for-verification';

        $municipal = User::factory()->create([
            'role' => Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            'is_active' => true,
        ]);
        Sanctum::actingAs($municipal);
        $this->postJson($endpoint)->assertForbidden();
        $this->assertDatabaseCount('reports', 0);

        $provincial = User::factory()->create([
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'is_active' => true,
        ]);
        Sanctum::actingAs($provincial);
        $this->postJson('/api/admin/emergency-alerts/'.$alert->id.'/claim')->assertOk();
        $this->postJson($endpoint)
            ->assertOk()
            ->assertJsonPath('report.verification_status', 'pending');

        $reportId = $alert->fresh()->report_id;
        $this->assertNotNull($reportId);
        $this->assertDatabaseHas('reports', [
            'id' => $reportId,
            'reporter_user_id' => $citizen->id,
            'incident_type' => 'fire',
            'verification_status' => 'pending',
            'severity_reported' => 'critical',
        ]);
        $this->assertDatabaseCount('reports', 1);
        $this->assertDatabaseCount('incidents', 0);

        // A second handoff must reuse the linked report, not notify twice.
        $this->postJson($endpoint)->assertOk();
        $this->assertDatabaseCount('reports', 1);
    }

    public function test_rejected_sos_cannot_be_sent_to_report_review(): void
    {
        $citizen = $this->citizen();
        Sanctum::actingAs($citizen);
        $this->saveDefault();
        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => (string) Str::uuid(),
            'use_default' => true,
        ])->assertCreated();
        $alert = FireSosAlert::query()->firstOrFail();

        $provincial = User::factory()->create([
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'is_active' => true,
        ]);
        Sanctum::actingAs($provincial);
        $this->postJson('/api/admin/emergency-alerts/'.$alert->id.'/claim')->assertOk();
        $this->patchJson('/api/admin/emergency-alerts/'.$alert->id.'/status', [
            'status' => 'rejected',
        ])->assertOk();
        $this->postJson('/api/admin/emergency-alerts/'.$alert->id.'/queue-for-verification')
            ->assertStatus(409);
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_only_one_administrator_can_claim_and_handle_an_active_sos(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $citizen = $this->citizen();
        Sanctum::actingAs($citizen);
        $this->saveDefault();
        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => (string) Str::uuid(),
            'use_default' => true,
        ])->assertCreated();

        $alert = FireSosAlert::query()->firstOrFail();
        $municipal = User::factory()->create([
            'role' => Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            'is_active' => true,
        ]);
        $provincial = User::factory()->create([
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'is_active' => true,
        ]);
        $endpoint = '/api/admin/emergency-alerts/'.$alert->id;

        Sanctum::actingAs($municipal);
        $this->getJson('/api/admin/emergency-alerts')->assertOk()->assertJsonPath('unclaimed_count', 1);
        $this->patchJson($endpoint.'/status', ['status' => 'acknowledged'])->assertStatus(409);
        $this->postJson($endpoint.'/claim')->assertOk()->assertJsonPath('alert.claimed_by', $municipal->id);
        $this->postJson($endpoint.'/claim')->assertOk();
        $this->getJson('/api/admin/emergency-alerts')->assertJsonPath('unclaimed_count', 0);

        Sanctum::actingAs($provincial);
        $this->postJson($endpoint.'/claim')->assertStatus(409);
        $this->postJson($endpoint.'/release-claim')->assertStatus(409);
        $this->patchJson($endpoint.'/status', ['status' => 'acknowledged'])->assertStatus(409);
        $this->postJson($endpoint.'/queue-for-verification')->assertStatus(409);

        Sanctum::actingAs($municipal);
        $this->patchJson($endpoint.'/status', ['status' => 'acknowledged'])->assertOk();
        $this->postJson($endpoint.'/release-claim')->assertOk()->assertJsonPath('alert.claimed_by', null);
        $this->getJson('/api/admin/emergency-alerts')->assertJsonPath('unclaimed_count', 1);

        Sanctum::actingAs($provincial);
        $this->postJson($endpoint.'/claim')->assertOk()->assertJsonPath('alert.claimed_by', $provincial->id);
        $this->postJson($endpoint.'/queue-for-verification')->assertOk();
        $this->postJson($endpoint.'/release-claim')->assertStatus(409);
        $this->patchJson($endpoint.'/status', ['status' => 'closed'])->assertOk();
        $this->getJson('/api/admin/emergency-alerts')->assertJsonPath('unclaimed_count', 0);
    }

    public function test_citizen_enables_device_access_and_submits_after_logout_without_full_auth(): void
    {
        // This test covers authorization and the SOS workflow, not throttling.
        // Shared rate-limiter state from other feature tests can cause false 429s.
        // Route-level production throttling remains enabled and unchanged.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $citizen = $this->citizen();
        Sanctum::actingAs($citizen);

        // An SOS-specific pass must never be granted until the default is saved.
        $this->postJson('/api/citizen/fire-sos/device')
            ->assertUnprocessable()->assertJsonValidationErrors('default_location');
        $this->saveDefault();

        $enrollment = $this->postJson('/api/citizen/fire-sos/device')
            ->assertOk()->assertJsonPath('user_id', $citizen->id)
            ->json();
        $token = $enrollment['token'];
        $this->assertSame(64, strlen($token));
        $this->assertDatabaseCount('fire_sos_device_accesses', 1);
        $this->assertDatabaseMissing('fire_sos_device_accesses', ['token_hash' => $token]);

        $this->postJson('/api/auth/logout')->assertOk();
        app('auth')->forgetGuards();

        // Device-only access never authenticates normal account APIs.
        $this->getJson('/api/auth/user', [
            'X-Fire-SOS-Device' => $token,
        ])->assertUnauthorized();

        // This endpoint does not read Laravel's login token. Device pass only.
        $this->getJson('/api/public/fire-sos/device/setup')->assertUnauthorized();
        $this->getJson('/api/public/fire-sos/device/setup', [
            'X-Fire-SOS-Device' => str_repeat('0', 64),
        ])->assertUnauthorized();
        $this->getJson('/api/public/fire-sos/device/setup', [
            'X-Fire-SOS-Device' => $token,
        ])->assertOk()
            ->assertJsonPath('profile_complete', true)
            ->assertJsonPath('active_alert', null)
            ->assertJsonPath('citizen.name', 'Demo Citizen')
            ->assertJsonMissingPath('citizen.email');

        $this->postJson('/api/public/fire-sos/device/send', [
            'request_id' => (string) Str::uuid(),
            'use_default' => true,
        ], ['X-Fire-SOS-Device' => $token])
            ->assertCreated()
            ->assertJsonPath('alert.location_choice', 'default');
        $this->assertDatabaseCount('fire_sos_alerts', 1);
        $this->getJson('/api/public/fire-sos/device/setup', [
            'X-Fire-SOS-Device' => $token,
        ])->assertOk()
            ->assertJsonPath('active_alert.status', 'new')
            ->assertJsonPath('active_alert.reference_number', FireSosAlert::query()->firstOrFail()->reference_number);

        $this->deleteJson('/api/public/fire-sos/device', [], [
            'X-Fire-SOS-Device' => $token,
        ])->assertOk();
        $this->getJson('/api/public/fire-sos/device/setup', [
            'X-Fire-SOS-Device' => $token,
        ])->assertUnauthorized();
    }

    public function test_device_pass_expires_and_profile_changes_are_checked_by_server(): void
    {
        $citizen = $this->citizen();
        Sanctum::actingAs($citizen);
        $this->saveDefault();
        $token = $this->postJson('/api/citizen/fire-sos/device')->assertOk()->json('token');

        $citizen->update(['phone' => null]);
        $this->postJson('/api/public/fire-sos/device/send', [
            'request_id' => (string) Str::uuid(),
            'use_default' => true,
        ], ['X-Fire-SOS-Device' => $token])
            ->assertUnprocessable()->assertJsonValidationErrors('profile');
        $this->assertDatabaseCount('fire_sos_alerts', 0);

        $citizen->update(['phone' => '09171234567']);
        $this->travel(31)->days();
        $this->getJson('/api/public/fire-sos/device/setup', [
            'X-Fire-SOS-Device' => $token,
        ])->assertUnauthorized();
        $this->travelBack();
    }

    public function test_disabled_citizen_cannot_use_existing_device_pass(): void
    {
        $citizen = $this->citizen();
        Sanctum::actingAs($citizen);
        $this->saveDefault();
        $token = $this->postJson('/api/citizen/fire-sos/device')->assertOk()->json('token');

        $citizen->update(['is_active' => false]);
        $this->getJson('/api/public/fire-sos/device/setup', [
            'X-Fire-SOS-Device' => $token,
        ])->assertForbidden();
    }

    public function test_roles_are_restricted(): void
    {
        $this->getJson('/api/citizen/fire-sos/setup')->assertUnauthorized();
        $system = User::factory()->create([
            'role' => Roles::SYSTEM_ADMINISTRATOR, 'is_active' => true,
        ]);
        Sanctum::actingAs($system);
        $this->getJson('/api/admin/emergency-alerts')->assertForbidden();
        $this->getJson('/api/citizen/fire-sos/setup')->assertForbidden();

        $personnel = User::factory()->create([
            'role' => Roles::BFP_PERSONNEL, 'is_active' => true,
        ]);
        Sanctum::actingAs($personnel);
        $this->getJson('/api/admin/emergency-alerts')->assertForbidden();
    }
}
