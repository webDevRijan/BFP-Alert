<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SecurityLogService;
use App\Services\SettingsService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(SettingsService::class, fn ($mock) => $mock
            ->shouldReceive('publicRegistrationAllowed')
            ->andReturnTrue());
        $this->mock(SecurityLogService::class, fn ($mock) => $mock->shouldIgnoreMissing());
    }

    public function test_registration_requires_terms_and_privacy_acceptance(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms_accepted', 'privacy_accepted']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_valid_registration_creates_a_citizen_account(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData([
            'terms_accepted' => true,
            'privacy_accepted' => true,
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
        ]))
            ->assertCreated()
            ->assertJsonPath('user.role', Roles::CITIZEN)
            ->assertJsonStructure(['token']);

        $user = User::query()->firstOrFail();
        $this->assertSame(Roles::CITIZEN, $user->role);
        $this->assertTrue($user->password_login_enabled);
    }

    public function test_registration_rejects_unaccepted_consent_and_invalid_credentials(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData([
            'terms_accepted' => false,
            'privacy_accepted' => true,
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'terms_accepted',
                'email',
                'password',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'phone' => '09123456789',
            'address' => '123 Main Street',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }
}
