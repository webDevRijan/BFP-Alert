<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingsRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_bfp_personnel_can_manage_personal_settings_but_not_operational_defaults(): void
    {
        $user = User::factory()->create([
            'role' => Roles::BFP_PERSONNEL,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/settings/me')->assertOk();
        $this->getJson('/api/admin/operational-settings')->assertForbidden();
        $this->getJson('/api/admin/system-settings')->assertForbidden();
    }

    public function test_provincial_bfp_administrator_can_manage_operational_settings(): void
    {
        $user = User::factory()->create([
            'role' => Roles::PROVINCIAL_BFP_ADMINISTRATOR,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/admin/operational-settings', [
            'default_alert_radius_m' => 3000,
            'public_alert_requires_manual_approval' => true,
            'public_alert_statuses' => ['verified', 'responding'],
        ])
            ->assertOk()
            ->assertJsonPath('settings.default_alert_radius_m', 3000);

        // Provincial BFP Administrators cannot manage technical system settings.
        $this->getJson('/api/admin/system-settings')->assertForbidden();
    }

    public function test_system_administrator_can_manage_global_settings(): void
    {
        $user = User::factory()->create([
            'role' => Roles::SYSTEM_ADMINISTRATOR,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/admin/system-settings', [
            'app_title' => 'BFP-Alert Test',
            'session_timeout_minutes' => 45,
            'allow_public_registration' => false,
        ])
            ->assertOk()
            ->assertJsonPath('settings.app_title', 'BFP-Alert Test')
            ->assertJsonPath('settings.session_timeout_minutes', 45);
    }
}