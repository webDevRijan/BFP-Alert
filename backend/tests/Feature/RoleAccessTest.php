<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizen_cannot_access_user_management(): void
    {
        $citizen = User::factory()->citizen()->create();

        $this->actingAs($citizen)
            ->getJson('/api/admin/users')
            ->assertForbidden();
    }

    public function test_municipal_bfp_administrator_only_receives_own_station_personnel(): void
    {
        // Create a station.
        $station = Station::query()->create([
            'code' => 'TEST-ROLE-STATION',
            'name' => 'Test Role Station',
            'is_active' => true,
        ]);

        // Create the municipal administrator assigned to that station.
        $admin = User::factory()->create([
            'role' => Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            'is_active' => true,
            'station_id' => $station->id,
        ]);

        // Designate the administrator as the station's official manager.
        $station->update([
            'municipal_admin_id' => $admin->id,
        ]);

        // Create accounts with different roles.
        User::factory()->create([
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        User::factory()->create([
            'role' => Roles::BFP_PERSONNEL,
            'is_active' => true,
            'station_id' => $station->id,
        ]);

        User::factory()->create([
            'role' => Roles::SYSTEM_ADMINISTRATOR,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/users')
            ->assertOk();

        $roles = collect($response->json('users'))
            ->pluck('role')
            ->unique()
            ->values()
            ->all();

        // Municipal administrators can only see their station personnel.
        $this->assertSame([
            Roles::BFP_PERSONNEL,
        ], $roles);

        $manageableRoles = collect($response->json('role_options'))
            ->pluck('value')
            ->all();

        $this->assertSame([
            Roles::BFP_PERSONNEL,
        ], $manageableRoles);
    }

    public function test_system_administrator_can_only_view_technical_administrator_accounts(): void
    {
        $systemAdmin = User::factory()->systemAdministrator()->create();

        // Create accounts outside the system administrator's authority.
        User::factory()->citizen()->create();
        User::factory()->bfpPersonnel()->create();
        User::factory()->bfpAdministrator()->create();

        $response = $this->actingAs($systemAdmin)
            ->getJson('/api/admin/users')
            ->assertOk();

        $roles = collect($response->json('users'))
            ->pluck('role')
            ->unique()
            ->values()
            ->all();

        // Only system administrator accounts should be visible.
        $this->assertSame([
            Roles::SYSTEM_ADMINISTRATOR,
        ], $roles);

        $manageableRoles = collect($response->json('role_options'))
            ->pluck('value')
            ->all();

        $this->assertSame([
            Roles::SYSTEM_ADMINISTRATOR,
        ], $manageableRoles);
    }
}