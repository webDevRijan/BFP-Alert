<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfflineReportSynchronizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('bfp-alert:nominatim-geocoding');
    }

    public function test_citizen_retry_returns_the_existing_report_without_creating_a_duplicate(): void
    {
        $citizen = User::factory()->create([
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);
        Sanctum::actingAs($citizen);

        $clientId = '11111111-1111-4111-8111-111111111111';
        $originalTime = now()->subMinutes(12)->toISOString();
        $payload = $this->reportPayload() + [
            'client_submission_id' => $clientId,
            'original_reported_at' => $originalTime,
            'offline_created_at' => $originalTime,
        ];

        $first = $this->postJson('/api/citizen/reports', $payload)->assertCreated();
        $second = $this->postJson('/api/citizen/reports', $payload)
            ->assertOk()
            ->assertJsonPath('already_received', true);

        $this->assertSame($first->json('report.id'), $second->json('report.id'));
        $this->assertSame(1, Report::query()->where('client_submission_id', $clientId)->count());

        $report = Report::query()->where('client_submission_id', $clientId)->firstOrFail();
        $this->assertSame($citizen->id, $report->reporter_user_id);
        $this->assertNotNull($report->offline_created_at);
        $this->assertNotNull($report->synced_at);
        $this->assertSame(
            now()->subMinutes(12)->format('Y-m-d H:i'),
            $report->original_reported_at->format('Y-m-d H:i'),
        );
    }

    public function test_guest_retry_is_also_idempotent(): void
    {
        $clientId = '22222222-2222-4222-8222-222222222222';
        $payload = $this->reportPayload() + [
            'client_submission_id' => $clientId,
            'original_reported_at' => now()->subMinute()->toISOString(),
            'offline_created_at' => now()->subMinute()->toISOString(),
        ];

        $first = $this->postJson('/api/reports', $payload)->assertCreated();
        $second = $this->postJson('/api/reports', $payload)
            ->assertOk()
            ->assertJsonPath('already_received', true);

        $this->assertSame($first->json('report.id'), $second->json('report.id'));
        $this->assertSame(1, Report::query()->where('client_submission_id', $clientId)->count());
    }

    public function test_a_citizen_cannot_reuse_another_citizens_upload_identifier(): void
    {
        $clientId = '33333333-3333-4333-8333-333333333333';
        $firstCitizen = User::factory()->create(['role' => Roles::CITIZEN, 'is_active' => true]);
        $secondCitizen = User::factory()->create(['role' => Roles::CITIZEN, 'is_active' => true]);

        Sanctum::actingAs($firstCitizen);
        $this->postJson('/api/citizen/reports', $this->reportPayload() + [
            'client_submission_id' => $clientId,
        ])->assertCreated();

        Sanctum::actingAs($secondCitizen);
        $this->postJson('/api/citizen/reports', $this->reportPayload() + [
            'client_submission_id' => $clientId,
        ])->assertUnprocessable()->assertJsonValidationErrors('client_submission_id');
    }

    public function test_offline_citizen_can_submit_dropdown_location_without_gps(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['lat' => '13.3233', 'lon' => '121.3028'],
            ]),
        ]);

        $citizen = User::factory()->create([
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);
        Sanctum::actingAs($citizen);

        $payload = $this->reportPayload();
        unset($payload['latitude'], $payload['longitude']);
        $payload = array_merge($payload, [
            'province' => 'Oriental Mindoro',
            'municipality_city' => 'Victoria',
            'municipality_psgc_code' => '175215000',
            'barangay' => 'Alcate',
            'barangay_psgc_code' => '175215001',
            'landmark' => 'Near the barangay covered court',
            'offline_created_at' => now()->subMinutes(5)->toISOString(),
        ]);

        $this->postJson('/api/citizen/reports', $payload)
            ->assertCreated()
            ->assertJsonPath('report.location.municipality_city', 'Victoria')
            ->assertJsonPath('report.location.barangay', 'Alcate')
            ->assertJsonPath('report.location.accuracy', 'approximate')
            ->assertJsonPath('report.location.requires_bfp_confirmation', true);

        $this->assertDatabaseHas('reports', [
            'reporter_user_id' => $citizen->id,
            'municipality_psgc_code' => '175215000',
            'barangay_psgc_code' => '175215001',
            'geocoding_status' => 'resolved',
            'location_source' => 'geocoded',
        ]);
    }

    public function test_report_is_still_received_when_automatic_geocoding_finds_no_match(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([]),
        ]);

        $payload = $this->reportPayload();
        unset($payload['latitude'], $payload['longitude']);
        $payload = array_merge($payload, [
            'province' => 'Oriental Mindoro',
            'municipality_city' => 'Naujan',
            'municipality_psgc_code' => '175208000',
            'barangay' => 'Poblacion I',
            'barangay_psgc_code' => '175208046',
        ]);

        $this->postJson('/api/reports', $payload)->assertCreated();

        $this->assertDatabaseHas('reports', [
            'source' => 'guest',
            'municipality_city' => 'Naujan',
            'barangay' => 'Poblacion I',
            'latitude' => null,
            'longitude' => null,
            'geocoding_status' => 'failed',
            'location_accuracy' => 'unconfirmed',
        ]);
    }

    public function test_report_without_gps_or_dropdown_location_is_rejected(): void
    {
        $payload = $this->reportPayload();
        unset($payload['latitude'], $payload['longitude'], $payload['barangay']);

        $this->postJson('/api/reports', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('location');
    }

    private function reportPayload(): array
    {
        return [
            'incident_type' => 'fire',
            'description' => 'Visible flames and heavy smoke are coming from a house.',
            'severity_reported' => 'high',
            'latitude' => 13.3233,
            'longitude' => 121.3028,
            'barangay' => 'Poblacion',
        ];
    }
}
