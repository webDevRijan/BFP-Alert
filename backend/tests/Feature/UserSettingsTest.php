<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizen_can_save_personal_and_nearby_alert_settings(): void
    {
        $user = User::factory()->create([
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/settings/me', [
            'theme' => 'dark',
            'language' => 'fil',
            'nearby_incident_notifications' => true,
            'nearby_alert_radius_m' => 3000,
            'share_location_on_report' => true,
            'assignment_notifications' => true,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('settings.theme', 'dark')
            ->assertJsonPath('settings.nearby_alert_radius_m', 3000)
            ->assertJsonPath('settings.assignment_notifications', false);

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'theme' => 'dark',
            'language' => 'fil',
            'nearby_alert_radius_m' => 3000,
            'assignment_notifications' => false,
        ]);
    }

    public function test_citizen_can_request_and_cancel_account_deletion(): void
    {
        $user = User::factory()->create([
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/settings/account-deletion-request', [
            'reason' => 'Testing the request workflow.',
        ])->assertCreated();

        $this->assertDatabaseHas('account_deletion_requests', [
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $this->deleteJson('/api/settings/account-deletion-request')
            ->assertOk();

        $this->assertDatabaseHas('account_deletion_requests', [
            'user_id' => $user->id,
            'status' => 'cancelled',
        ]);
    }
}
