<?php

namespace App\Http\Controllers;

use App\Models\BackupRequest;
use App\Models\Incident;
use App\Models\IncidentStationAssignment;
use App\Models\IncidentStatusHistory;
use App\Models\Station;
use App\Models\User;
use App\Services\UserNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BackupRequestController extends Controller
{
    public function __construct(
        private readonly UserNotificationService $notifications,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = BackupRequest::query()
            ->with(['incident', 'requestingStation', 'requestingAdmin', 'requestedStation', 'approver', 'rejector'])
            ->latest('requested_at');

        if ($request->user()->isMunicipalBfpAdministrator()) {
            $query->where('requesting_station_id', $request->user()->station_id)
                ->orWhere('requested_station_id', $request->user()->station_id);
        }

        return response()->json([
            'backup_requests' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'incident_id' => ['required', 'integer', 'exists:incidents,id'],
            'requested_station_id' => ['required', 'integer', 'exists:stations,id'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'requested_personnel' => ['nullable', 'string', 'max:255'],
            'requested_resources' => ['nullable', 'string', 'max:255'],
        ]);

        $incident = Incident::query()->findOrFail($validated['incident_id']);
        $requestedStation = Station::query()->findOrFail($validated['requested_station_id']);

        $actor = $request->user();
        abort_unless($actor->isMunicipalBfpAdministrator(), 403, 'Only municipal administrators can request backup.');
        abort_unless($actor->canManageStation($incident->station_id ?? $actor->station_id), 403, 'You can only request backup for incidents from your assigned station.');
        abort_unless((int) $requestedStation->id !== (int) ($incident->station_id ?? 0), 403, 'Backup requests must be sent to a different station.');

        $backupRequest = BackupRequest::query()->create([
            'incident_id' => $incident->id,
            'requesting_station_id' => $actor->station_id,
            'requesting_admin_id' => $actor->id,
            'requested_station_id' => $requestedStation->id,
            'reason' => $validated['reason'],
            'requested_personnel' => $validated['requested_personnel'] ?? null,
            'requested_resources' => $validated['requested_resources'] ?? null,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        $this->notifications->notifyOperationalUsers(
            'backup.requested',
            'Backup request pending',
            "{$incident->incident_number} requests backup from {$requestedStation->name}.",
            ['backup_request_id' => $backupRequest->id, 'incident_id' => $incident->id, 'url' => "/admin/backup-requests/{$backupRequest->id}"]
        );

        return response()->json([
            'message' => 'Backup request submitted to provincial approval.',
            'backup_request' => $backupRequest,
        ], 201);
    }

    public function approve(Request $request, BackupRequest $backupRequest): JsonResponse
    {
        abort_unless($request->user()->isProvincialBfpAdministrator() || $request->user()->isProvincialOperationsAdmin(), 403);

        if ($backupRequest->status !== 'pending') {
            throw ValidationException::withMessages(['backup_request' => ['This backup request is no longer pending.']]);
        }

        DB::transaction(function () use ($request, $backupRequest) {
            $backupRequest->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            IncidentStationAssignment::query()->updateOrCreate(
                ['incident_id' => $backupRequest->incident_id, 'station_id' => $backupRequest->requested_station_id],
                [
                    'assigned_by' => $request->user()->id,
                    'assignment_type' => 'backup',
                    'status' => 'assigned',
                    'assigned_at' => now(),
                    'notes' => 'Approved by provincial BFP after backup request.',
                ],
            );

            IncidentStatusHistory::query()->create([
                'incident_id' => $backupRequest->incident_id,
                'status' => Incident::STATUS_ASSIGNED,
                'title' => 'Backup approved',
                'description' => "Provincial BFP approved backup for {$backupRequest->requestedStation->name}.",
                'changed_by' => $request->user()->id,
                'occurred_at' => now(),
            ]);
        });

        $backupStationAdmin = $backupRequest->requestedStation?->municipalAdmin;
        if ($backupStationAdmin) {
            $this->notifications->create(
                $backupStationAdmin,
                'backup.approved',
                'Backup Request Approved',
                "Backup request approved for {$backupRequest->incident->incident_number} at {$backupRequest->incident->barangay}.",
                ['backup_request_id' => $backupRequest->id, 'incident_id' => $backupRequest->incident_id, 'url' => "/admin/incidents/{$backupRequest->incident_id}"]
            );
        }

        $requestingAdmin = $backupRequest->requestingAdmin;
        if ($requestingAdmin) {
            $this->notifications->create(
                $requestingAdmin,
                'backup.approved',
                'Backup Request Approved',
                "Provincial BFP approved backup from {$backupRequest->requestedStation->name} for {$backupRequest->incident->incident_number}.",
                ['backup_request_id' => $backupRequest->id, 'incident_id' => $backupRequest->incident_id, 'url' => "/admin/incidents/{$backupRequest->incident_id}"]
            );
        }

        return response()->json([
            'message' => 'Backup request approved.',
            'backup_request' => $backupRequest->fresh(['incident', 'requestingStation', 'requestedStation', 'requestingAdmin', 'approver']),
        ]);
    }

    public function reject(Request $request, BackupRequest $backupRequest): JsonResponse
    {
        abort_unless($request->user()->isProvincialBfpAdministrator() || $request->user()->isProvincialOperationsAdmin(), 403);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        if ($backupRequest->status !== 'pending') {
            throw ValidationException::withMessages(['backup_request' => ['This backup request is no longer pending.']]);
        }

        $backupRequest->update([
            'status' => 'rejected',
            'rejected_by' => $request->user()->id,
            'rejected_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        if ($backupRequest->requestingAdmin) {
            $this->notifications->create(
                $backupRequest->requestingAdmin,
                'backup.rejected',
                'Backup Request Rejected',
                "Backup request for {$backupRequest->incident->incident_number} was rejected: {$validated['rejection_reason']}",
                ['backup_request_id' => $backupRequest->id, 'incident_id' => $backupRequest->incident_id, 'url' => "/admin/incidents/{$backupRequest->incident_id}"]
            );
        }

        return response()->json([
            'message' => 'Backup request rejected.',
            'backup_request' => $backupRequest->fresh(['incident', 'requestingStation', 'requestedStation', 'requestingAdmin', 'rejector']),
        ]);
    }
}
