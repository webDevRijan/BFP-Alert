<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FireHeatmapTest extends TestCase
{
    use RefreshDatabase;

    private function fire(array $overrides = []): Incident
    {
        return Incident::query()->create(array_merge([
            'incident_number' => 'HEAT-' . fake()->unique()->numerify('########'),
            'title' => 'Test fire',
            'incident_type' => 'fire',
            'priority' => 'medium',
            'severity' => 'medium',
            'status' => Incident::STATUS_VERIFIED,
            'verified_at' => now()->subDay(),
            'latitude' => 13.3233,
            'longitude' => 121.3028,
        ], $overrides));
    }

    public function test_citizens_receive_only_aggregated_verified_fire_history(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => Roles::CITIZEN, 'is_active' => true]));
        $this->fire();
        $this->fire(['status' => Incident::STATUS_RESOLVED]);
        $this->fire(['latitude' => null, 'longitude' => null]);
        $this->fire(['status' => Incident::STATUS_CANCELLED]);
        $this->fire(['incident_type' => 'smoke']);
        $this->fire(['verified_at' => now()->subDays(100)]);
        $this->getJson('/api/citizen/fire-heatmap?days=90')
            ->assertOk()->assertJsonPath('total', 3)->assertJsonPath('mapped', 2)
            ->assertJsonPath('unmapped', 1)->assertJsonCount(1, 'cells')
            ->assertJsonPath('cells.0.count', 2)
            ->assertJsonMissingPath('cells.0.id')->assertJsonMissingPath('cells.0.address');
        $this->getJson('/api/citizen/fire-heatmap?days=365')->assertOk()->assertJsonPath('total', 4);
        $this->getJson('/api/citizen/fire-heatmap?days=500')->assertUnprocessable();
        $this->getJson('/api/admin/fire-heatmap')->assertForbidden();
    }

    public function test_municipal_admin_is_limited_to_assigned_station(): void
    {
        $a = Station::query()->create(['code' => 'HEAT-A', 'name' => 'Station A', 'is_active' => true]);
        $b = Station::query()->create(['code' => 'HEAT-B', 'name' => 'Station B', 'is_active' => true]);
        $this->fire(['station_id' => $a->id]);
        $this->fire(['station_id' => $b->id]);
        $this->fire();
        Sanctum::actingAs(User::factory()->create([
            'role' => Roles::MUNICIPAL_BFP_ADMINISTRATOR, 'is_active' => true, 'station_id' => $a->id,
        ]));
        $this->getJson('/api/admin/fire-heatmap')->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('scope', 'station');
    }

    public function test_technical_administrator_cannot_access_operational_heatmap(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => Roles::SYSTEM_ADMINISTRATOR, 'is_active' => true]));
        $this->getJson('/api/admin/fire-heatmap')->assertForbidden();
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/citizen/fire-heatmap')->assertUnauthorized();
        $this->getJson('/api/admin/fire-heatmap')->assertUnauthorized();
    }
}
