<?php

namespace Tests\Feature;

use App\Models\FireSosAlert;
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
        $this->assertSame(1, UserNotification::query()
            ->where('user_id', $admin->id)->where('type', 'sos.fire_alert')->count());

        $this->postJson('/api/citizen/fire-sos', [
            'request_id' => (string) Str::uuid(), 'use_default' => false,
            'address' => 'Another place, Calapan City', 'lat' => 13.42, 'lng' => 121.19,
        ])->assertStatus(409);

        Sanctum::actingAs($admin);
        $alert = FireSosAlert::query()->firstOrFail();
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
