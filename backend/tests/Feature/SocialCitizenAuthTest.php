<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SecurityLogService;
use App\Services\SettingsService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class SocialCitizenAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.frontend.url' => 'http://localhost:5173']);
        $this->mock(SettingsService::class, fn ($mock) => $mock
            ->shouldReceive('publicRegistrationAllowed')
            ->andReturnTrue());
        $this->mock(SecurityLogService::class, fn ($mock) => $mock->shouldIgnoreMissing());
    }

    public function test_social_registration_requires_terms_acceptance(): void
    {
        $this->get('/auth/social/google/redirect?intent=register')
            ->assertRedirect('http://localhost:5173/oauth/callback?error=terms_required&provider=google');
    }

    public function test_google_registration_creates_only_a_citizen_and_exchanges_one_time_code(): void
    {
        $this->mockProvider('google', 'google-100', 'citizen@example.com', 'Maria Citizen');

        $response = $this->withSession(['social_auth' => [
            'provider' => 'google',
            'intent' => 'register',
            'terms_accepted' => true,
            'started_at' => now()->timestamp,
        ]])->get('/auth/social/google/callback');

        $response->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        $user = User::query()->where('email', 'citizen@example.com')->firstOrFail();
        $this->assertSame(Roles::CITIZEN, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-100',
        ]);
        $this->assertNotNull(SocialAccount::query()->firstOrFail()->terms_accepted_at);

        $this->postJson('/api/auth/social/exchange', ['code' => $query['code']])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', Roles::CITIZEN)
            ->assertJsonStructure(['token']);

        $this->postJson('/api/auth/social/exchange', ['code' => $query['code']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_provider_email_cannot_automatically_link_to_an_existing_bfp_account(): void
    {
        User::query()->create([
            'name' => 'Operations Admin',
            'email' => 'operations@example.com',
            'password' => 'password123',
            'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
            'is_active' => true,
        ]);
        $this->mockProvider('facebook', 'facebook-200', 'operations@example.com', 'Operations Admin');

        $this->withSession(['social_auth' => [
            'provider' => 'facebook',
            'intent' => 'register',
            'terms_accepted' => true,
            'started_at' => now()->timestamp,
        ]])->get('/auth/social/facebook/callback')
            ->assertRedirect('http://localhost:5173/oauth/callback?error=email_already_registered&provider=facebook');

        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_login_intent_does_not_silently_register_a_new_account(): void
    {
        $this->mockProvider('google', 'google-300', 'new@example.com', 'New Citizen');

        $this->withSession(['social_auth' => [
            'provider' => 'google',
            'intent' => 'login',
            'terms_accepted' => false,
            'started_at' => now()->timestamp,
        ]])->get('/auth/social/google/callback')
            ->assertRedirect('http://localhost:5173/oauth/callback?error=social_account_not_registered&provider=google');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    private function mockProvider(string $provider, string $id, string $email, string $name): void
    {
        $providerUser = (new SocialiteUser())->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => 'https://example.test/avatar.png',
        ]);
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($providerUser);
        Socialite::shouldReceive('driver')->once()->with($provider)->andReturn($driver);
    }
}
