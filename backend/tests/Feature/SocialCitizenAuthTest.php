<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SecurityLogService;
use App\Services\SettingsService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        $this->assertFalse($user->password_login_enabled);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-100',
        ]);
        $this->assertNotNull(SocialAccount::query()->firstOrFail()->terms_accepted_at);

        $exchangeResponse = $this->postJson('/api/auth/social/exchange', ['code' => $query['code']])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', Roles::CITIZEN)
            ->assertJsonPath('user.has_local_password', false)
            ->assertJsonPath('user.social_providers.0', 'google')
            ->assertJsonPath('user.auth_methods.password', false)
            ->assertJsonPath('user.current_sign_in_method', 'google')
            ->assertJsonStructure(['token']);

        $this->withToken($exchangeResponse->json('token'))
            ->getJson('/api/auth/user')
            ->assertOk()
            ->assertJsonPath('current_sign_in_method', 'google');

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

    public function test_account_with_social_provider_can_use_manual_password_login(): void
    {
        $user = User::query()->create([
            'name' => 'Social Citizen',
            'email' => 'social@example.com',
            'password' => 'unusable-random-password',
            'password_login_enabled' => false,
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-social-only',
            'provider_email' => $user->email,
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'unusable-random-password',
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.has_local_password', true)
            ->assertJsonPath('user.auth_methods.password', true)
            ->assertJsonPath('user.current_sign_in_method', 'password')
            ->assertJsonStructure(['token']);

        $this->withToken($loginResponse->json('token'))
            ->getJson('/api/auth/user')
            ->assertOk()
            ->assertJsonPath('current_sign_in_method', 'password');

        $this->assertTrue($user->fresh()->password_login_enabled);

        $this->actingAs($user->fresh())->putJson('/api/auth/password', [
            'current_password' => 'unusable-random-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_social_only_account_cannot_change_the_internal_random_password(): void
    {
        $user = User::query()->create([
            'name' => 'Social Citizen',
            'email' => 'social-change@example.com',
            'password' => 'unusable-random-password',
            'password_login_enabled' => false,
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        $this->actingAs($user)->putJson('/api/auth/password', [
            'current_password' => 'unusable-random-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('unusable-random-password', $user->fresh()->password));
    }

    public function test_traditional_account_keeps_password_login_and_password_change(): void
    {
        $user = User::query()->create([
            'name' => 'Traditional Citizen',
            'email' => 'traditional@example.com',
            'password' => 'password123',
            'password_login_enabled' => true,
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJsonPath('user.has_local_password', true)
            ->assertJsonPath('user.auth_methods.password', true)
            ->assertJsonPath('user.current_sign_in_method', 'password')
            ->assertJsonStructure(['token']);

        $this->actingAs($user)->putJson('/api/auth/password', [
            'current_password' => 'password123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_logout_then_social_login_returns_the_different_social_citizen_everywhere(): void
    {
        $passwordCitizen = User::query()->create([
            'name' => 'Password Citizen',
            'email' => 'password-citizen@example.com',
            'password' => 'password123',
            'password_login_enabled' => true,
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        $socialCitizen = User::query()->create([
            'name' => 'Social Citizen',
            'email' => 'social-citizen@example.com',
            'password' => 'unusable-random-password',
            'password_login_enabled' => false,
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        SocialAccount::query()->create([
            'user_id' => $socialCitizen->id,
            'provider' => 'google',
            'provider_user_id' => 'google-account-switch',
            'provider_email' => $socialCitizen->email,
        ]);

        $passwordLogin = $this->postJson('/api/auth/login', [
            'email' => $passwordCitizen->email,
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $passwordCitizen->id)
            ->assertJsonPath('user.email', $passwordCitizen->email)
            ->assertJsonPath('user.current_sign_in_method', 'password');

        $passwordToken = $passwordLogin->json('token');

        $this->withToken($passwordToken)
            ->getJson('/api/auth/user')
            ->assertOk()
            ->assertJsonPath('id', $passwordCitizen->id);

        $this->withToken($passwordToken)
            ->postJson('/api/auth/logout')
            ->assertOk();

        // Laravel's test container can retain the resolved Sanctum guard
        // between simulated requests. Reset it so the deleted token is
        // authenticated again instead of reusing the previous User instance.
        $this->app['auth']->forgetGuards();

        $this->withToken($passwordToken)
            ->getJson('/api/auth/user')
            ->assertUnauthorized();

        $this->mockProvider(
            'google',
            'google-account-switch',
            $socialCitizen->email,
            $socialCitizen->name,
        );

        $callback = $this->withSession(['social_auth' => [
            'provider' => 'google',
            'intent' => 'login',
            'terms_accepted' => false,
            'started_at' => now()->timestamp,
        ]])->get('/auth/social/google/callback');

        $callback->assertRedirect();
        parse_str(parse_url($callback->headers->get('Location'), PHP_URL_QUERY), $query);

        $socialLogin = $this->postJson('/api/auth/social/exchange', [
            'code' => $query['code'],
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $socialCitizen->id)
            ->assertJsonPath('user.name', $socialCitizen->name)
            ->assertJsonPath('user.email', $socialCitizen->email)
            ->assertJsonPath('user.current_sign_in_method', 'google');

        $this->assertNotSame($passwordCitizen->id, $socialLogin->json('user.id'));

        $this->app['auth']->forgetGuards();

        $this->withToken($socialLogin->json('token'))
            ->getJson('/api/auth/user')
            ->assertOk()
            ->assertJsonPath('id', $socialCitizen->id)
            ->assertJsonPath('name', $socialCitizen->name)
            ->assertJsonPath('email', $socialCitizen->email)
            ->assertJsonPath('current_sign_in_method', 'google');
    }

    public function test_all_bfp_roles_and_system_administrator_keep_password_login_access(): void
    {
        $roles = [
            Roles::BFP_PERSONNEL,
            Roles::MUNICIPAL_BFP_ADMINISTRATOR,
            Roles::PROVINCIAL_OPERATIONS_ADMIN,
            Roles::PROVINCIAL_BFP_ADMINISTRATOR,
            Roles::SYSTEM_ADMINISTRATOR,
        ];

        foreach ($roles as $index => $role) {
            $user = User::query()->create([
                'name' => "Role Login {$index}",
                'email' => "role-login-{$index}@example.com",
                'password' => 'password123',
                'password_login_enabled' => true,
                'role' => $role,
                'is_active' => true,
            ]);

            // This is the endpoint used by the supplied Login.vue.
            $standardLogin = $this->postJson('/api/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ])
                ->assertOk()
                ->assertJsonPath('user.id', $user->id)
                ->assertJsonPath('user.role', $role)
                ->assertJsonPath('user.current_sign_in_method', 'password');

            // Each loop iteration uses a different bearer token. Forget the
            // guard so Laravel does not return the user authenticated during
            // the preceding iteration.
            $this->app['auth']->forgetGuards();

            $this->withToken($standardLogin->json('token'))
                ->getJson('/api/auth/user')
                ->assertOk()
                ->assertJsonPath('id', $user->id)
                ->assertJsonPath('role', $role);

            // Keep the dedicated BFP portal endpoint working as well.
            $bfpLogin = $this->postJson('/api/auth/bfp-login', [
                'email' => $user->email,
                'password' => 'password123',
            ])
                ->assertOk()
                ->assertJsonPath('user.id', $user->id)
                ->assertJsonPath('user.role', $role)
                ->assertJsonPath('user.current_sign_in_method', 'password');

            $this->app['auth']->forgetGuards();

            $this->withToken($bfpLogin->json('token'))
                ->getJson('/api/auth/user')
                ->assertOk()
                ->assertJsonPath('id', $user->id)
                ->assertJsonPath('role', $role);
        }
    }

    public function test_citizen_cannot_use_the_dedicated_bfp_login_endpoint(): void
    {
        $citizen = User::query()->create([
            'name' => 'Citizen Only',
            'email' => 'citizen-only@example.com',
            'password' => 'password123',
            'password_login_enabled' => true,
            'role' => Roles::CITIZEN,
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/bfp-login', [
            'email' => $citizen->email,
            'password' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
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
