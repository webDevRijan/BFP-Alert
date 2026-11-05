<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SecurityLogService;
use App\Services\SettingsService;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];
    private const EXCHANGE_TTL_SECONDS = 120;

    public function __construct(
        private readonly SecurityLogService $securityLogService,
        private readonly SettingsService $settingsService,
    ) {
    }

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $this->ensureProvider($provider);

        $intent = $request->string('intent')->toString();
        abort_unless(in_array($intent, ['login', 'register'], true), 422, 'Invalid social authentication intent.');

        if ($intent === 'register') {
            if (!$this->settingsService->publicRegistrationAllowed()) {
                return $this->frontendError('registration_disabled', $provider);
            }

            if (!$request->boolean('terms_accepted')) {
                return $this->frontendError('terms_required', $provider);
            }
        }

        $request->session()->put('social_auth', [
            'provider' => $provider,
            'intent' => $intent,
            'terms_accepted' => $intent === 'register',
            'started_at' => now()->timestamp,
        ]);

        $driver = Socialite::driver($provider)->scopes(['email']);

        if ($provider === 'facebook') {
            $driver->fields(['name', 'email', 'picture']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->ensureProvider($provider);
        $context = $request->session()->pull('social_auth');

        if (!is_array($context)
            || ($context['provider'] ?? null) !== $provider
            || !in_array($context['intent'] ?? null, ['login', 'register'], true)
            || now()->timestamp - (int) ($context['started_at'] ?? 0) > 600) {
            return $this->frontendError('session_expired', $provider);
        }

        try {
            $providerUser = Socialite::driver($provider)->user();
            $providerId = trim((string) $providerUser->getId());
            $email = Str::lower(trim((string) $providerUser->getEmail()));

            if ($providerId === '') {
                return $this->frontendError('provider_identity_missing', $provider);
            }

            if ($email === '') {
                if ($provider === 'facebook') {
                    $rawProfile = $providerUser->getRaw();
                    $approvedScopes = (array) ($providerUser->approvedScopes ?? []);

                    Log::warning('Facebook OAuth returned no email address.', [
                        'profile_fields' => array_keys($rawProfile),
                        'email_field_present' => array_key_exists('email', $rawProfile),
                        'email_scope_reported' => in_array('email', $approvedScopes, true),
                        'reported_scope_names' => array_values(array_intersect(
                            $approvedScopes,
                            ['email', 'public_profile']
                        )),
                    ]);
                }

                return $this->frontendError('email_permission_required', $provider);
            }

            $socialAccount = SocialAccount::query()
                ->with('user')
                ->where('provider', $provider)
                ->where('provider_user_id', $providerId)
                ->first();

            if ($socialAccount) {
                $user = $socialAccount->user;

                if (!$user || !$user->isCitizen()) {
                    return $this->frontendError('citizen_only', $provider);
                }

                if (!$user->is_active) {
                    return $this->frontendError('account_inactive', $provider);
                }

                $socialAccount->update([
                    'provider_email' => $email,
                    'avatar_url' => $providerUser->getAvatar(),
                ]);
            } else {
                if (($context['intent'] ?? null) !== 'register') {
                    return $this->frontendError('social_account_not_registered', $provider);
                }

                if (!($context['terms_accepted'] ?? false)) {
                    return $this->frontendError('terms_required', $provider);
                }

                if (!$this->settingsService->publicRegistrationAllowed()) {
                    return $this->frontendError('registration_disabled', $provider);
                }

                if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    return $this->frontendError('email_already_registered', $provider);
                }

                $user = DB::transaction(function () use ($provider, $providerUser, $providerId, $email) {
                    $user = User::query()->create([
                        'name' => trim((string) $providerUser->getName()) ?: Str::before($email, '@'),
                        'email' => $email,
                        'email_verified_at' => now(),
                        'password' => Str::password(48),
                        'password_login_enabled' => false,
                        'role' => Roles::CITIZEN,
                        'is_active' => true,
                    ]);

                    SocialAccount::query()->create([
                        'user_id' => $user->id,
                        'provider' => $provider,
                        'provider_user_id' => $providerId,
                        'provider_email' => $email,
                        'avatar_url' => $providerUser->getAvatar(),
                        'terms_accepted_at' => now(),
                        'privacy_accepted_at' => now(),
                    ]);

                    return $user;
                });

                $this->securityLogService->audit(
                    $request,
                    scope: 'account',
                    action: 'social_account_registered',
                    description: "Citizen account registered with {$provider} for {$user->email}.",
                    actor: $user,
                    auditable: $user,
                    metadata: ['provider' => $provider],
                );
            }

            $code = Str::random(64);
            Cache::put($this->exchangeKey($code), [
                'user_id' => $user->id,
                'provider' => $provider,
            ], now()->addSeconds(self::EXCHANGE_TTL_SECONDS));

            return redirect()->away($this->frontendUrl('/oauth/callback').'?'.http_build_query([
                'code' => $code,
                'provider' => $provider,
            ]));
        } catch (Throwable $exception) {
            Log::warning('Citizen social authentication callback failed.', [
                'provider' => $provider,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->frontendError('provider_callback_failed', $provider);
        }
    }

    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:64'],
        ]);

        $exchangeKey = $this->exchangeKey($validated['code']);
        $payload = Cache::lock($exchangeKey.':lock', 5)
            ->get(fn () => Cache::pull($exchangeKey));

        if (!is_array($payload) || !isset($payload['user_id'])) {
            throw ValidationException::withMessages([
                'code' => ['This social sign-in code is invalid, expired, or has already been used.'],
            ]);
        }

        $user = User::query()->find($payload['user_id']);

        if (!$user || !$user->isCitizen() || !$user->is_active) {
            throw ValidationException::withMessages([
                'code' => ['This Citizen account is not available.'],
            ]);
        }

        $provider = in_array($payload['provider'] ?? null, self::PROVIDERS, true)
            ? $payload['provider']
            : 'social';

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken(
            "social-auth-{$provider}",
            ["auth:social:{$provider}"]
        )->plainTextToken;

        $this->securityLogService->login(
            $request,
            event: 'social_login_success',
            success: true,
            user: $user,
        );

        return response()->json([
            'message' => 'Social sign-in successful',
            'user' => $this->userPayload($user->fresh(), $provider),
            'token' => $token,
        ]);
    }

    private function userPayload(User $user, string $signInMethod): User
    {
        $payload = $user
            ->loadMissing('socialAccounts')
            ->append(['has_local_password', 'social_providers', 'auth_methods']);

        $payload->setAttribute('current_sign_in_method', $signInMethod);

        return $payload;
    }

    private function ensureProvider(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
    }

    private function exchangeKey(string $code): string
    {
        return 'social-auth-exchange:'.hash('sha256', $code);
    }

    private function frontendError(string $error, string $provider): RedirectResponse
    {
        return redirect()->away($this->frontendUrl('/oauth/callback').'?'.http_build_query([
            'error' => $error,
            'provider' => $provider,
        ]));
    }

    private function frontendUrl(string $path): string
    {
        return rtrim((string) config('services.frontend.url', 'http://localhost:5173'), '/').$path;
    }
}
