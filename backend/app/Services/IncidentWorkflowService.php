<?php

namespace App\Services;

use App\Events\OperationsIncidentUpdated;
use App\Events\PublicIncidentUpdated;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\IncidentStatusHistory;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncidentWorkflowService
{
    public function __construct(
        private readonly SecurityLogService $securityLogService,
        private readonly UserNotificationService $notifications,
        private readonly RealtimeService $realtime,
    ) {
    }

    public function assign(Request $request, Incident $incident, User $actor, array $data): Incident
    {
        if (!$actor->isBfpAdministrator()) {
            abort(403);
        }

        if (in_array($incident->status, [Incident::STATUS_RESOLVED, Incident::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'incident' => ['Closed incidents cannot receive new assignments.'],
            ]);
        }

        $requestedIds = array_values(array_unique(array_map('intval', $data['user_ids'])));

        $personnel = User::query()
            ->whereIn('id', $requestedIds)
            ->where('role', Roles::BFP_PERSONNEL)
            ->where('is_active', true)
            ->get();

        if ($personnel->count() !== count($requestedIds)) {
            throw ValidationException::withMessages([
                'user_ids' => ['One or more selected personnel accounts are invalid or inactive.'],
            ]);
        }

        $commanderId = isset($data['commander_id']) ? (int) $data['commander_id'] : null;

        if ($commanderId) {
            $commander = User::query()
                ->whereKey($commanderId)
                ->whereIn('role', Roles::operational())
                ->where('is_active', true)
                ->first();

            if (!$commander) {
                throw ValidationException::withMessages([
                    'commander_id' => ['The incident commander must be an active BFP operational user.'],
                ]);
            }

            if (
                $commander->isBfpPersonnel()
                && !in_array($commander->id, $requestedIds, true)
                && !$incident->isAssignedTo($commander)
            ) {
                throw ValidationException::withMessages([
                    'commander_id' => ['A BFP personnel commander must also be assigned to this incident.'],
                ]);
            }
        }

        $existingActiveIds = IncidentAssignment::query()
            ->where('incident_id', $incident->id)
            ->whereNull('released_at')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $newlyAssignedIds = array_values(array_diff($requestedIds, $existingActiveIds));

        DB::transaction(function () use ($incident, $actor, $data, $personnel, $commanderId, $newlyAssignedIds) {
            foreach ($personnel as $person) {
                $existing = IncidentAssignment::query()
                    ->where('incident_id', $incident->id)
                    ->where('user_id', $person->id)
                    ->whereNull('released_at')
                    ->first();

                if ($existing) {
                    // Update assignment details without moving an already responding/on-scene
                    // responder backwards to the "assigned" state.
                    $existing->update([
                        'station_id' => $data['station_id'] ?? $existing->station_id ?? $person->station_id,
                        'assigned_by' => $actor->id,
                        'role_on_incident' => $data['role_on_incident'] ?? $existing->role_on_incident ?? 'Response Team',
                        'notes' => $data['notes'] ?? $existing->notes,
                    ]);
                } else {
                    IncidentAssignment::query()->create([
                        'incident_id' => $incident->id,
                        'user_id' => $person->id,
                        'station_id' => $data['station_id'] ?? $person->station_id,
                        'assigned_by' => $actor->id,
                        'role_on_incident' => $data['role_on_incident'] ?? 'Response Team',
                        'status' => $this->assignmentStatusForIncident($incident->status),
                        'assigned_at' => now(),
                        'departed_at' => in_array($incident->status, [Incident::STATUS_RESPONDING, Incident::STATUS_ON_SCENE, Incident::STATUS_CONTAINED], true) ? now() : null,
                        'arrived_at' => in_array($incident->status, [Incident::STATUS_ON_SCENE, Incident::STATUS_CONTAINED], true) ? now() : null,
                        'notes' => $data['notes'] ?? null,
                    ]);
                }
            }

            $wasVerifiedOnly = $incident->status === Incident::STATUS_VERIFIED;

            $incident->update([
                'station_id' => $data['station_id'] ?? $incident->station_id,
                'commander_id' => $commanderId ?? $incident->commander_id,
                'status' => $wasVerifiedOnly ? Incident::STATUS_ASSIGNED : $incident->status,
                'assigned_at' => $incident->assigned_at ?? now(),
            ]);

            IncidentStatusHistory::query()->create([
                'incident_id' => $incident->id,
                'status' => $incident->fresh()->status,
                'title' => $wasVerifiedOnly ? 'Personnel assigned' : 'Personnel assignment updated',
                'description' => $personnel->count().' BFP personnel assignment(s) were approved for the incident.',
                'changed_by' => $actor->id,
                'metadata' => [
                    'user_ids' => $personnel->pluck('id')->all(),
                    'new_user_ids' => $newlyAssignedIds ?? [],
                    'station_id' => $data['station_id'] ?? null,
                    'commander_id' => $commanderId,
                ],
                'occurred_at' => now(),
            ]);
        });

        $this->securityLogService->audit(
            $request,
            scope: 'operations',
            action: 'incident_personnel_assigned',
            description: "{$actor->email} updated personnel assignments for {$incident->incident_number}.",
            actor: $actor,
            auditable: $incident,
            metadata: [
                'user_ids' => $personnel->pluck('id')->all(),
                'new_user_ids' => $newlyAssignedIds,
                'station_id' => $data['station_id'] ?? null,
                'commander_id' => $commanderId,
            ],
        );

        foreach ($personnel->whereIn('id', $newlyAssignedIds) as $person) {
            $this->notifications->create(
                $person,
                'incident.assigned',
                'New incident assignment',
                "You were assigned to {$incident->incident_number}: {$incident->title}.",
                ['incident_id' => $incident->id, 'url' => "/admin/incidents/{$incident->id}"],
            );
        }

        $incident->refresh();
        $this->realtime->dispatch(new OperationsIncidentUpdated($incident, 'assigned'));
        $this->realtime->dispatch(new PublicIncidentUpdated($incident));

        if ($newlyAssignedIds) {
            $this->notifyReporters(
                $incident,
                'incident.assigned',
                'BFP personnel assigned',
                "Responders were assigned to {$incident->incident_number}.",
            );
        }

        return $this->load($incident);
    }

    public function updateStatus(Request $request, Incident $incident, User $actor, string $status, ?string $note=null): Incident
    {
        $allowed=$this->allowedTransitions($incident,$actor);
        if(!in_array($status,$allowed,true)) throw ValidationException::withMessages(['status'=>['That incident status transition is not allowed for your role or the current incident state.']]);
        if($status===Incident::STATUS_CANCELLED && !filled($note)) throw ValidationException::withMessages(['note'=>['A reason is required when cancelling an incident.']]);

        $timestamps=match($status){
            Incident::STATUS_RESPONDING=>['responding_at'=>now()], Incident::STATUS_ON_SCENE=>['on_scene_at'=>now()],
            Incident::STATUS_CONTAINED=>['contained_at'=>now()], Incident::STATUS_RESOLVED=>['resolved_at'=>now()],
            Incident::STATUS_CANCELLED=>['cancelled_at'=>now()], default=>[],
        };
        $incident->update(['status'=>$status,...$timestamps,'cancellation_reason'=>$status===Incident::STATUS_CANCELLED?$note:$incident->cancellation_reason]);

        if ($status===Incident::STATUS_RESPONDING) {
            IncidentAssignment::query()->where('incident_id',$incident->id)->whereNull('released_at')->update(['status'=>'responding','departed_at'=>DB::raw('COALESCE(departed_at, CURRENT_TIMESTAMP)')]);
        } elseif ($status===Incident::STATUS_ON_SCENE) {
            IncidentAssignment::query()->where('incident_id',$incident->id)->whereNull('released_at')->update(['status'=>'on_scene','arrived_at'=>DB::raw('COALESCE(arrived_at, CURRENT_TIMESTAMP)')]);
        } elseif (in_array($status,[Incident::STATUS_RESOLVED,Incident::STATUS_CANCELLED],true)) {
            IncidentAssignment::query()->where('incident_id',$incident->id)->whereNull('released_at')->update(['status'=>'released','released_at'=>now()]);
        }

        IncidentStatusHistory::query()->create(['incident_id'=>$incident->id,'status'=>$status,'title'=>$this->statusTitle($status),'description'=>$note?:$this->statusDescription($status),'changed_by'=>$actor->id,'occurred_at'=>now()]);
        $this->securityLogService->audit($request,scope:'operations',action:'incident_status_updated',description:"{$actor->email} changed {$incident->incident_number} to {$status}.",actor:$actor,auditable:$incident,metadata:['status'=>$status,'note'=>$note]);
        $this->realtime->dispatch(new OperationsIncidentUpdated($incident->fresh(), 'status_changed'));
        $this->realtime->dispatch(new PublicIncidentUpdated($incident->fresh()));
        $this->notifyReporters($incident,'incident.status',$this->statusTitle($status),$this->citizenStatusMessage($incident,$status));
        return $this->load($incident);
    }

    public function allowedTransitions(Incident $incident, User $actor): array
    {
        if (!$actor->isBfpAdministrator() && !$incident->isAssignedTo($actor)) {
            return [];
        }

        return match ($incident->status) {
            // "assigned" is reached only through the administrator assignment action.
            Incident::STATUS_VERIFIED => $actor->isBfpAdministrator()
                ? [Incident::STATUS_CANCELLED]
                : [],
            Incident::STATUS_ASSIGNED => $actor->isBfpAdministrator()
                ? [Incident::STATUS_RESPONDING, Incident::STATUS_CANCELLED]
                : [Incident::STATUS_RESPONDING],
            Incident::STATUS_RESPONDING => $actor->isBfpAdministrator()
                ? [Incident::STATUS_ON_SCENE, Incident::STATUS_CONTAINED, Incident::STATUS_CANCELLED]
                : [Incident::STATUS_ON_SCENE, Incident::STATUS_CONTAINED],
            Incident::STATUS_ON_SCENE => $actor->isBfpAdministrator()
                ? [Incident::STATUS_CONTAINED, Incident::STATUS_CANCELLED]
                : [Incident::STATUS_CONTAINED],
            Incident::STATUS_CONTAINED => [Incident::STATUS_RESOLVED],
            default => [],
        };
    }

    private function assignmentStatusForIncident(string $incidentStatus): string
    {
        return match ($incidentStatus) {
            Incident::STATUS_RESPONDING => 'responding',
            Incident::STATUS_ON_SCENE, Incident::STATUS_CONTAINED => 'on_scene',
            default => 'assigned',
        };
    }

    private function notifyReporters(Incident $incident,string $type,string $title,string $message): void
    {
        $ids=$incident->reports()->whereNotNull('reporter_user_id')->pluck('reporter_user_id')->unique();
        User::query()->whereIn('id',$ids)->get()->each(fn(User $u)=>$this->notifications->create($u,$type,$title,$message,['incident_id'=>$incident->id,'url'=>"/citizen/incident/{$incident->id}"]));
    }
    private function statusTitle(string $status): string { return match($status){Incident::STATUS_ASSIGNED=>'Personnel assigned',Incident::STATUS_RESPONDING=>'Responders on the way',Incident::STATUS_ON_SCENE=>'BFP arrived on scene',Incident::STATUS_CONTAINED=>'Fire contained',Incident::STATUS_RESOLVED=>'Incident resolved',Incident::STATUS_CANCELLED=>'Incident cancelled',default=>ucfirst(str_replace('_',' ',$status))}; }
    private function statusDescription(string $status): string { return match($status){Incident::STATUS_RESPONDING=>'Assigned BFP personnel are responding to the incident.',Incident::STATUS_ON_SCENE=>'BFP personnel arrived at the incident location.',Incident::STATUS_CONTAINED=>'BFP marked the incident as contained.',Incident::STATUS_RESOLVED=>'BFP completed the incident response.',Incident::STATUS_CANCELLED=>'BFP cancelled the official incident record.',default=>'The incident status was updated.'}; }
    private function citizenStatusMessage(Incident $incident,string $status): string { return match($status){Incident::STATUS_RESPONDING=>"BFP responders are on the way to {$incident->incident_number}.",Incident::STATUS_ON_SCENE=>"BFP personnel arrived at {$incident->incident_number}.",Incident::STATUS_CONTAINED=>"{$incident->incident_number} has been contained.",Incident::STATUS_RESOLVED=>"{$incident->incident_number} has been resolved.",Incident::STATUS_CANCELLED=>"{$incident->incident_number} was cancelled by BFP.",default=>"{$incident->incident_number} was updated."}; }
    private function load(Incident $incident): Incident { return $incident->fresh(['station','commander','reports.media','assignments.personnel','assignments.station','statusHistory.actor']); }
}
