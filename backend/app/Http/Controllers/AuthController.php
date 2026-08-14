<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SecurityLogService;
use App\Services\SettingsService;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly SecurityLogService $securityLogService,
        private readonly SettingsService $settingsService,
    ) {
    }

    public function register(Request $request): JsonResponse
    {
        if (!$this->settingsService->publicRegistrationAllowed()) {
            throw ValidationException::withMessages([
                'email' => ['Public registration is currently disabled.'],
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->create([
            ...$validated,
            'role' => Roles::CITIZEN,
            'is_active' => true,
            'last_login_at' => now(),
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        $this->securityLogService->login(
            $request,
            event: 'registration_login',
            success: true,
            user: $user,
        );

        $this->securityLogService->audit(
            $request,
            scope: 'account',
            action: 'account_registered',
            description: "Citizen account registered for {$user->email}.",
            actor: $user,
            auditable: $user,
        );

        return response()->json([
            'message' => 'Registration successful',
            'user' => $user->fresh(),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        return $this->attemptLogin($request);
    }

    public function bfpLogin(Request $request): JsonResponse
    {
        return $this->attemptLogin($request, Roles::adminSide());
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->securityLogService->login(
            $request,
            event: 'logout',
            success: true,
            user: $user,
        );

        $user->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        $before = $user->only(array_keys($validated));
        $user->update($validated);

        $this->securityLogService->audit(
            $request,
            scope: 'account',
            action: 'profile_updated',
            description: "{$user->email} updated their profile.",
            actor: $user,
            auditable: $user,
            metadata: [
                'before' => $before,
                'after' => $user->fresh()->only(array_keys($validated)),
            ],
        );

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->fresh(),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            $this->securityLogService->audit(
                $request,
                scope: 'security',
                action: 'password_change_failed',
                description: "Failed password-change attempt for {$user->email}.",
                actor: $user,
                auditable: $user,
            );

            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password' => $validated['password']]);

        $currentTokenId = $user->currentAccessToken()?->id;
        $user->tokens()
            ->when($currentTokenId, fn ($query) => $query->where('id', '!=', $currentTokenId))
            ->delete();

        $this->securityLogService->audit(
            $request,
            scope: 'security',
            action: 'password_changed',
            description: "Password changed for {$user->email}.",
            actor: $user,
            auditable: $user,
        );

        return response()->json([
            'message' => 'Password changed successfully',
        ]);
    }

    private function attemptLogin(
        Request $request,
        ?array $allowedRoles = null,
    ): JsonResponse {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $validated['email'])
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            $this->securityLogService->login(
                $request,
                event: 'login_failed',
                success: false,
                user: $user,
                emailAttempted: $validated['email'],
                failureReason: 'Invalid credentials',
            );

            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($allowedRoles !== null && !$user->hasAnyRole($allowedRoles)) {
            $this->securityLogService->login(
                $request,
                event: 'login_denied',
                success: false,
                user: $user,
                failureReason: 'Role is not allowed on the BFP login portal',
            );

            throw ValidationException::withMessages([
                'email' => ['This account is not authorized for the BFP portal.'],
            ]);
        }

        if (!$user->is_active) {
            $this->securityLogService->login(
                $request,
                event: 'login_blocked',
                success: false,
                user: $user,
                failureReason: 'Account is inactive',
            );

            throw ValidationException::withMessages([
                'email' => ['Your account has been deactivated.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('auth-token')->plainTextToken;

        $this->securityLogService->login(
            $request,
            event: 'login_success',
            success: true,
            user: $user,
        );

        return response()->json([
            'message' => 'Login successful',
            'user' => $user->fresh(),
            'token' => $token,
        ]);
    }
}
