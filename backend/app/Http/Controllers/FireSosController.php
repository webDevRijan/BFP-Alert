<?php

namespace App\Http\Controllers;

use App\Models\CitizenSosSetting;
use App\Models\FireSosAlert;
use App\Models\FireSosDeviceAccess;
use App\Models\Report;
use App\Services\ReportWorkflowService;
use App\Models\User;
use App\Services\SecurityLogService;
use App\Services\UserNotificationService;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FireSosController extends Controller
{
    private const ADMIN_ROLES = [
        Roles::MUNICIPAL_BFP_ADMINISTRATOR,
        Roles::LEGACY_BFP_ADMINISTRATOR,
        Roles::PROVINCIAL_OPERATIONS_ADMIN,
        Roles::PROVINCIAL_BFP_ADMINISTRATOR,
    ];

    public function __construct(
        private readonly UserNotificationService $notifications,
        private readonly SecurityLogService $audit,
        private readonly ReportWorkflowService $reports,
    ) {}

    public function setup(Request $request): JsonResponse
    {
        $user = $this->citizen($request);
        $setting = CitizenSosSetting::query()->where('user_id', $user->id)->first();
        $activeAlert = $this->activeAlertFor($user);

        return response()->json([
            'active_alert' => $activeAlert ? [
                'reference_number' => $activeAlert->reference_number,
                'status' => $activeAlert->status,
                'created_at' => $activeAlert->created_at,
            ] : null,
            'profile_complete' => count($this->missingProfile($user)) === 0,
            'missing_profile_fields' => $this->missingProfile($user),
            'intro_dismissed' => (bool) ($setting?->intro_dismissed ?? false),
            'default_location' => $setting && filled($setting->default_address)
                && $setting->default_latitude !== null && $setting->default_longitude !== null
                ? [
                    'address' => $setting->default_address,
                    'lat' => $setting->default_latitude,
                    'lng' => $setting->default_longitude,
                ]
                : null,
        ]);
    }

    public function saveSetup(Request $request): JsonResponse
    {
        $user = $this->citizen($request);
        $data = $request->validate([
            'intro_dismissed' => ['sometimes', 'boolean'],
            'default_location' => ['sometimes', 'required', 'array'],
            'default_location.address' => ['required_with:default_location', 'string', 'min:5', 'max:500'],
            'default_location.lat' => ['required_with:default_location', 'numeric', 'between:-90,90'],
            'default_location.lng' => ['required_with:default_location', 'numeric', 'between:-180,180'],
        ]);

        if ($data === []) {
            throw ValidationException::withMessages(['setup' => ['No changes were provided.']]);
        }

        $attributes = [];
        if (array_key_exists('intro_dismissed', $data)) {
            $attributes['intro_dismissed'] = $data['intro_dismissed'];
        }
        if (isset($data['default_location'])) {
            $location = $data['default_location'];
            $attributes['default_address'] = trim($location['address']);
            $attributes['default_latitude'] = $location['lat'];
            $attributes['default_longitude'] = $location['lng'];
        }

        CitizenSosSetting::query()->updateOrCreate(['user_id' => $user->id], $attributes);

        return $this->setup($request);
    }

    /**
     * A citizen explicitly opts in on a trusted browser. Only an opaque,
     * revocable SOS capability is returned; never persist account credentials
     * or personal profile details in localStorage.
     */
    public function enrollDevice(Request $request): JsonResponse
    {
        $user = $this->citizen($request);
        if ($this->missingProfile($user) !== []) {
            throw ValidationException::withMessages([
                'profile' => ['Complete your name, email, phone and address before enabling device SOS.'],
            ]);
        }

        $setting = CitizenSosSetting::query()->where('user_id', $user->id)->first();
        if (! $setting || ! filled($setting->default_address)
            || $setting->default_latitude === null || $setting->default_longitude === null) {
            throw ValidationException::withMessages([
                'default_location' => ['Save a default Fire SOS location before enabling device access.'],
            ]);
        }

        $token = bin2hex(random_bytes(32));
        $pass = FireSosDeviceAccess::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(30),
        ]);

        $this->audit->audit(
            $request,
            scope: 'account',
            action: 'fire_sos_device_enabled',
            description: 'SOS-only access enabled for one browser.',
            actor: $user,
            auditable: $pass,
        );

        return response()->json([
            'token' => $token,
            'user_id' => $user->id,
            'expires_at' => $pass->expires_at->toISOString(),
        ])->header('Cache-Control', 'no-store');
    }

    /** Public endpoint: device-pass authentication, not a normal login. */
    public function deviceSetup(Request $request): JsonResponse
    {
        $user = $this->deviceCitizen($request);
        $request->setUserResolver(fn () => $user);
        $response = $this->setup($request);
        $payload = $response->getData(true);
        unset($payload['missing_profile_fields']);
        $payload['citizen'] = [
            'name' => $user->name,
            'phone' => $user->phone,
        ];
        return response()->json($payload)->header('Cache-Control', 'no-store');
    }

    public function deviceStore(Request $request): JsonResponse
    {
        $user = $this->deviceCitizen($request);
        $request->setUserResolver(fn () => $user);
        return $this->store($request)->header('Cache-Control', 'no-store');
    }

    /** An SOS pass can revoke itself even after normal logout. */
    public function revokeDevice(Request $request): JsonResponse
    {
        $pass = $this->requireDeviceAccess($request);
        $pass->update(['revoked_at' => now()]);
        return response()->json(['message' => 'SOS device access disabled.'])
            ->header('Cache-Control', 'no-store');
    }

    private function requireDeviceAccess(Request $request): FireSosDeviceAccess
    {
        $token = (string) $request->header('X-Fire-SOS-Device', '');
        abort_unless((bool) preg_match('/^[a-f0-9]{64}$/D', $token), 401, 'SOS access is missing or invalid.');

        $pass = FireSosDeviceAccess::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
        abort_unless($pass, 401, 'SOS device access expired or was revoked. Sign in to enable it again.');
        return $pass;
    }

    private function deviceCitizen(Request $request): User
    {
        $pass = $this->requireDeviceAccess($request);
        $user = $pass->user;
        abort_unless($user && $user->isCitizen() && $user->is_active, 403, 'SOS device access is no longer available.');
        $pass->update(['last_used_at' => now()]);
        return $user;
    }

    public function mine(Request $request): JsonResponse
    {
        $user = $this->citizen($request);

        return response()->json([
            'alerts' => FireSosAlert::query()
                ->where('citizen_id', $user->id)
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->citizen($request);
        $missing = $this->missingProfile($user);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'profile' => ['Complete your name, email, phone, and address before using Fire SOS.'],
            ]);
        }

        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'use_default' => ['required', 'boolean'],
            'address' => ['required_if:use_default,false', 'nullable', 'string', 'min:5', 'max:500'],
            'lat' => ['required_if:use_default,false', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['required_if:use_default,false', 'nullable', 'numeric', 'between:-180,180'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        [$alert, $created] = DB::transaction(function () use ($user, $data) {
            // Locking the user row serializes concurrent SOS submissions by this citizen.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $existing = FireSosAlert::query()
                ->where('citizen_id', $user->id)
                ->where('request_id', $data['request_id'])
                ->first();
            if ($existing) {
                return [$existing, false];
            }

            $active = $this->activeAlertFor($user);

            if ($active) {
                abort(409, 'You already have an active Fire SOS alert ('.$active->reference_number.'). Call 911 for another immediate emergency.');
            }

            $setting = CitizenSosSetting::query()->where('user_id', $user->id)->first();
            if (! $setting || ! filled($setting->default_address)
                || $setting->default_latitude === null || $setting->default_longitude === null) {
                throw ValidationException::withMessages([
                    'default_location' => ['Save your default SOS location before submitting an alert.'],
                ]);
            }

            $fromDefault = (bool) $data['use_default'];
            $alert = FireSosAlert::query()->create([
                'reference_number' => 'SOS-'.strtoupper((string) Str::ulid()),
                'citizen_id' => $user->id,
                'request_id' => $data['request_id'],
                'location_choice' => $fromDefault ? 'default' : 'new',
                'address' => $fromDefault ? $setting->default_address : trim($data['address']),
                'latitude' => $fromDefault ? $setting->default_latitude : $data['lat'],
                'longitude' => $fromDefault ? $setting->default_longitude : $data['lng'],
                'status' => FireSosAlert::NEW,
                'note' => $data['note'] ?? null,
            ]);

            return [$alert, true];
        });

        if ($created) {
            $this->audit->audit(
                $request,
                scope: 'reporting',
                action: 'fire_sos_submitted',
                description: 'Citizen submitted Fire SOS '.$alert->reference_number.'.',
                actor: $user,
                auditable: $alert,
                metadata: ['reference_number' => $alert->reference_number, 'location_choice' => $alert->location_choice],
            );

            // Prototype-wide BFP administrator queue: no automatic incident creation
            // or claims of dispatch. Routing by station requires verified boundaries.
            User::query()
                ->whereIn('role', self::ADMIN_ROLES)
                ->where('is_active', true)
                ->get()
                ->each(fn (User $admin) => $this->notifications->create(
                    $admin,
                    'sos.fire_alert',
                    'URGENT: New unverified Fire SOS',
                    $alert->reference_number.' — '.$alert->address,
                    ['sos_alert_id' => $alert->id, 'url' => '/admin/emergency-alerts'],
                ));
        }

        return response()->json([
            'message' => $created
                ? 'Fire SOS received by BFP-Alert. It has not yet been verified or acknowledged by BFP.'
                : 'This Fire SOS was already received.',
            'alert' => $alert,
        ], $created ? 201 : 200);
    }

    public function index(Request $request): JsonResponse
    {
        $this->administrator($request);

        return response()->json([
            'alerts' => FireSosAlert::query()
                ->with(['citizen:id,name,email,phone', 'claimant:id,name,role', 'report:id,reference_number,verification_status,incident_id'])
                ->latest('id')
                ->limit(100)
                ->get(),
            'unclaimed_count' => FireSosAlert::query()
                ->whereIn('status', [FireSosAlert::NEW, FireSosAlert::ACKNOWLEDGED])
                ->whereNull('claimed_by')
                ->count(),
        ]);
    }

    /**
     * Claiming is atomic. A second administrator cannot take ownership of an
     * active alert unless its current owner explicitly releases it.
     */
    public function claim(Request $request, FireSosAlert $fireSosAlert): JsonResponse
    {
        $admin = $this->administrator($request);
        $alert = DB::transaction(function () use ($fireSosAlert, $admin) {
            $locked = FireSosAlert::query()->lockForUpdate()->findOrFail($fireSosAlert->id);
            abort_if(
                in_array($locked->status, [FireSosAlert::CLOSED, FireSosAlert::REJECTED], true),
                409,
                'A closed or rejected Fire SOS cannot be claimed.'
            );
            abort_if(
                $locked->claimed_by !== null && (string) $locked->claimed_by !== (string) $admin->id,
                409,
                'This Fire SOS has already been claimed by another BFP administrator.'
            );
            if ($locked->claimed_by === null) {
                $locked->claimed_by = $admin->id;
                $locked->claimed_at = now();
                $locked->save();
            }

            return $locked;
        });

        return response()->json(['alert' => $alert->load('claimant:id,name,role')]);
    }

    public function releaseClaim(Request $request, FireSosAlert $fireSosAlert): JsonResponse
    {
        $admin = $this->administrator($request);
        $alert = DB::transaction(function () use ($fireSosAlert, $admin) {
            $locked = FireSosAlert::query()->lockForUpdate()->findOrFail($fireSosAlert->id);
            abort_if(
                in_array($locked->status, [FireSosAlert::CLOSED, FireSosAlert::REJECTED], true)
                    || $locked->report_id !== null,
                409,
                'A completed or already forwarded SOS cannot be released.'
            );
            $this->requireClaimOwner($locked, $admin);
            $locked->claimed_by = null;
            $locked->claimed_at = null;
            $locked->save();

            return $locked;
        });

        return response()->json(['alert' => $alert->load('claimant:id,name,role')]);
    }

    private function requireClaimOwner(FireSosAlert $alert, User $admin): void
    {
        abort_if(
            $alert->claimed_by === null,
            409,
            'Claim this Fire SOS first before taking action.'
        );
        abort_if(
            (string) $alert->claimed_by !== (string) $admin->id,
            409,
            'This Fire SOS is claimed by another BFP administrator.'
        );
    }

    /**
     * Provincial verification staff explicitly transfer an unverified SOS to the
     * normal reports queue. This is NOT official verification or dispatch.
     */
    public function queueForVerification(Request $request, FireSosAlert $fireSosAlert): JsonResponse
    {
        $actor = $this->administrator($request);
        abort_unless($actor->canVerifyReports(), 403);

        $result = DB::transaction(function () use ($request, $fireSosAlert, $actor) {
            $alert = FireSosAlert::query()->lockForUpdate()->findOrFail($fireSosAlert->id);
            $this->requireClaimOwner($alert, $actor);
            if ($alert->report_id) {
                return [Report::query()->findOrFail($alert->report_id), false];
            }
            abort_if(
                in_array($alert->status, [FireSosAlert::REJECTED, FireSosAlert::CLOSED], true),
                409,
                'Only active, non-rejected SOS alerts may be queued for verification.'
            );

            // Reuse the established report workflow: pending status, notifications,
            // history, geocoding and evidence safeguards are kept consistent.
            $report = $this->reports->create(
                $request,
                [
                    'source' => 'citizen',
                    'title' => 'Fire SOS — '.$alert->reference_number,
                    'incident_type' => 'fire',
                    'description' => 'Unverified Fire SOS '.$alert->reference_number.'. '.$alert->address.
                        (filled($alert->note) ? ' Reporter note: '.$alert->note : ''),
                    'severity_reported' => 'critical',
                    'latitude' => $alert->latitude,
                    'longitude' => $alert->longitude,
                    'address' => $alert->address,
                    'client_submission_id' => $alert->request_id,
                ],
                $alert->citizen,
                false,
                $actor
            );

            $alert->report_id = $report->id;
            $alert->save();
            return [$report, true];
        });

        [$report, $created] = $result;

        if ($created) $this->audit->audit(
            $request,
            scope: 'reporting',
            action: 'fire_sos_queued_for_verification',
            description: 'Fire SOS '.$fireSosAlert->reference_number.' linked to report '.$report->reference_number.'.',
            actor: $actor,
            auditable: $fireSosAlert,
            metadata: ['report_id' => $report->id, 'report_reference' => $report->reference_number],
        );

        return response()->json([
            'message' => 'SOS linked to a pending report. Provincial verification is still required.',
            'report' => [
                'id' => $report->id,
                'reference_number' => $report->reference_number,
                'verification_status' => $report->verification_status,
            ],
        ]);
    }

    public function changeStatus(Request $request, FireSosAlert $fireSosAlert): JsonResponse
    {
        $admin = $this->administrator($request);
        $data = $request->validate([
            'status' => ['required', Rule::in([
                FireSosAlert::ACKNOWLEDGED,
                FireSosAlert::CLOSED,
                FireSosAlert::REJECTED,
            ])],
        ]);

        $changed = DB::transaction(function () use ($fireSosAlert, $admin, $data) {
            $alert = FireSosAlert::query()->lockForUpdate()->findOrFail($fireSosAlert->id);
            $this->requireClaimOwner($alert, $admin);

            if (in_array($alert->status, [FireSosAlert::CLOSED, FireSosAlert::REJECTED], true)) {
                abort(409, 'This Fire SOS has already been closed.');
            }
            // After handoff, any rejection must go through the standard report
            // verification process so the linked records cannot disagree.
            if ($alert->report_id && $data['status'] === FireSosAlert::REJECTED) {
                abort(409, 'This SOS is already linked to a report. Decide its validity in the report verification queue.');
            }
            if ($alert->status === FireSosAlert::ACKNOWLEDGED
                && $data['status'] === FireSosAlert::ACKNOWLEDGED) {
                return [$alert, false];
            }
            if ($alert->status === FireSosAlert::NEW && $data['status'] === FireSosAlert::ACKNOWLEDGED) {
                $alert->acknowledged_by = $admin->id;
                $alert->acknowledged_at = now();
            } elseif ($data['status'] !== FireSosAlert::ACKNOWLEDGED) {
                $alert->closed_by = $admin->id;
                $alert->closed_at = now();
            } else {
                abort(409, 'Invalid SOS status transition.');
            }
            $alert->status = $data['status'];
            $alert->save();

            return [$alert, true];
        });

        [$alert, $updated] = $changed;
        if ($updated) {
            $this->audit->audit(
                $request,
                scope: 'reporting',
                action: 'fire_sos_'.$alert->status,
                description: $admin->email.' changed Fire SOS '.$alert->reference_number.' to '.$alert->status.'.',
                actor: $admin,
                auditable: $alert,
            );

            $citizen = $alert->citizen;
            if ($citizen && $citizen->is_active) {
                $this->notifications->create(
                    $citizen,
                    'sos.status_changed',
                    'Fire SOS status: '.$alert->status,
                    $alert->reference_number.' has been marked '.$alert->status.' by BFP.',
                    ['sos_alert_id' => $alert->id, 'url' => '/citizen/dashboard'],
                );
            }
        }

        return response()->json(['alert' => $alert->load('citizen:id,name,email,phone')]);
    }

    private function citizen(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user && $user->isCitizen() && $user->is_active, 403);

        return $user;
    }

    private function administrator(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user && $user->is_active && $user->hasAnyRole(self::ADMIN_ROLES), 403);

        return $user;
    }

    /**
     * A citizen may have only one unclosed Fire SOS at a time.
     * Both authenticated and device-only setup expose its reference to prevent
     * repeated submissions that would be rejected as conflicts.
     */
    private function activeAlertFor(User $user): ?FireSosAlert
    {
        return FireSosAlert::query()
            ->where('citizen_id', $user->id)
            ->whereIn('status', [FireSosAlert::NEW, FireSosAlert::ACKNOWLEDGED])
            ->latest('id')
            ->first();
    }

    private function missingProfile(User $user): array
    {
        return array_values(array_filter(
            ['name', 'email', 'phone', 'address'],
            fn (string $field) => ! filled($user->getAttribute($field)),
        ));
    }
}
