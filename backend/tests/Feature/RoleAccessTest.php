<?php

namespace Tests\Feature;

use App\Models\User;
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

    public function test_bfp_administrator_only_receives_manageable_roles(): void
    {
        $admin = User::factory()->bfpAdministrator()->create();
        User::factory()->citizen()->create();
        User::factory()->bfpPersonnel()->create();
        User::factory()->systemAdministrator()->create();

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/users')
            ->assertOk();

        $roles = collect($response->json('users'))->pluck('role')->unique();

        $this->assertTrue($roles->contains('citizen'));
        $this->assertTrue($roles->contains('bfp_personnel'));
        $this->assertFalse($roles->contains('system_administrator'));
    }

    public function test_system_administrator_can_view_all_account_roles(): void
    {
        $systemAdmin = User::factory()->systemAdministrator()->create();
        User::factory()->citizen()->create();
        User::factory()->bfpPersonnel()->create();
        User::factory()->bfpAdministrator()->create();

        $response = $this->actingAs($systemAdmin)
            ->getJson('/api/admin/users')
            ->assertOk();

        $roles = collect($response->json('users'))->pluck('role')->unique();

        $this->assertTrue($roles->contains('citizen'));
        $this->assertTrue($roles->contains('bfp_personnel'));
        $this->assertTrue($roles->contains('bfp_administrator'));
        $this->assertTrue($roles->contains('system_administrator'));
    }
}
