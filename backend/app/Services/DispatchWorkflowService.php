<?php

namespace App\Services;

use App\Events\OperationsIncidentUpdated;
use App\Models\FireTruck;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\IncidentMessage;
use App\Models\IncidentStationAssignment;
use App\Models\IncidentStatusHistory;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchWorkflowService
{
    public function __construct(
        private readonly SecurityLogService $securityLog,
        private readonly UserNotificationService $notifications,
        private readonly RealtimeService $realtime,
    ) {}

    public function claim(Request $request, Incident $incident, User $actor, bool $takeOver = false, ?string $reason = null): Incident
    {
        abort_unless($actor->canCoordinateProvincialDispatch(), 403);
        if ($takeOver) abort_unless($actor->isProvincialBfpAdministrator(), 403);

        DB::transaction(function () use ($incident, $actor, $takeOver, $reason) {
            $locked = Incident::query()->lockForUpdate()->findOrFail($incident->id);
            $activeOtherClaim = $locked->hasActiveDispatchClaim()
                && (int) $locked->dispatch_claimed_by !== (int) $actor->id;

            if ($activeOtherClaim && !$takeOver) {
                throw ValidationException::withMessages(['incident' => ['Another Provincial Operations Administrator currently owns this dispatch.']]);
            }

            $previous = $locked->dispatch_claimed_by;
            $locked->update([
                'dispatch_claimed_by' => $actor->id,
                'dispatch_claimed_at' => now(),
                'dispatch_claim_expires_at' => now()->addMinutes((int) config('bfp_alert.dispatch_claim_minutes', 20)),
            ]);
            IncidentStatusHistory::query()->create([
                'incident_id' => $locked->id,
                'status' => $locked->status,
                'title' => $takeOver ? 'Dispatch coordination taken over' : 'Dispatch coordination claimed',
                'description' => $takeOver ? ($reason ?: 'Provincial supervisor reassigned dispatch ownership.') : 'A Provincial Operations Administrator claimed this incident for coordination.',
                'changed_by' => $actor->id,
                'metadata' => array_merge($this->historySnapshot($actor), ['previous_owner_id' => $previous]),
                'occurred_at' => now(),
            ]);
        });

        $this->securityLog->audit($request, scope:'operations', action:$takeOver ? 'dispatch_taken_over' : 'dispatch_claimed', description:"{$actor->email} claimed dispatch for {$incident->incident_number}.", actor:$actor, auditable:$incident, metadata:['reason'=>$reason]);
        $fresh = $incident->fresh(['dispatchClaimOwner', 'stationAssignments.station']);
        $this->realtime->dispatch(new OperationsIncidentUpdated($fresh, 'dispatch_claimed'));
        return $fresh;
    }

    public function release(Request $request, Incident $incident, User $actor): Incident
    {
        abort_unless($incident->dispatchClaimIsOwnedBy($actor) || $actor->isProvincialBfpAdministrator(), 403);
        $incident->update(['dispatch_claimed_by'=>null,'dispatch_claimed_at'=>null,'dispatch_claim_expires_at'=>null]);
        $this->securityLog->audit($request, scope:'operations', action:'dispatch_released', description:"{$actor->email} released dispatch for {$incident->incident_number}.", actor:$actor, auditable:$incident);
        return $incident->fresh(['dispatchClaimOwner', 'stationAssignments.station']);
    }

    public function assignStations(Request $request, Incident $incident, User $actor, array $data): Incident
    {
        $stationIds = array_values(array_unique(array_map('intval', $data['station_ids'])));

        if ($actor->isMunicipalBfpAdministrator()) {
            abort_unless(count($stationIds) === 1 && (int) $stationIds[0] === (int) $actor->station_id && $actor->canManageStation((int) $stationIds[0]), 403, 'You may only dispatch your own municipal station.');
        } else {
            $this->ensureDispatchOwner($incident, $actor);
        }

        $stations = Station::query()->whereIn('id', $stationIds)->where('is_active', true)->get();
        if ($stations->count() !== count($stationIds)) throw ValidationException::withMessages(['station_ids'=>['One or more selected stations are invalid or inactive.']]);

        DB::transaction(function () use ($incident, $actor, $stations, $data) {
            foreach ($stations as $index => $station) {
                IncidentStationAssignment::query()->updateOrCreate(
                    ['incident_id'=>$incident->id,'station_id'=>$station->id],
                    ['assigned_by'=>$actor->id,'assignment_type'=>$index === 0 ? 'primary' : 'mutual_aid','status'=>'assigned','assigned_at'=>now(),'notes'=>$data['notes'] ?? null],
                );
                $this->systemMessage($incident, $actor, "{$station->name} was assigned".($index === 0 ? ' as the primary station.' : ' as mutual aid.'));
                if ($station->municipalAdmin) {
                    $this->notifications->create($station->municipalAdmin, 'dispatch.station_assigned', 'New station assignment', "{$station->name} was assigned to {$incident->incident_number}.", ['incident_id'=>$incident->id,'url'=>"/admin/incidents/{$incident->id}"]);
                }
            }
            if ($incident->status === Incident::STATUS_VERIFIED) {
                $incident->update(['status'=>Incident::STATUS_DISPATCHING]);
                IncidentStatusHistory::query()->create(['incident_id'=>$incident->id,'status'=>Incident::STATUS_DISPATCHING,'title'=>'Stations assigned','description'=>'Provincial Operations assigned one or more stations.','changed_by'=>$actor->id,'metadata'=>array_merge($this->historySnapshot($actor),['station_ids'=>$stations->pluck('id')->all()]),'occurred_at'=>now()]);
            }
        });

        $this->securityLog->audit($request, scope:'operations', action:'stations_dispatched', description:"Stations assigned to {$incident->incident_number}.", actor:$actor, auditable:$incident, metadata:['station_ids'=>$stationIds]);
        $fresh = $incident->fresh(['dispatchClaimOwner','stationAssignments.station.municipalAdmin']);
        $this->realtime->dispatch(new OperationsIncidentUpdated($fresh, 'stations_assigned'));
        return $fresh;
    }

    public function acceptStation(Request $request, IncidentStationAssignment $assignment, User $actor): IncidentStationAssignment
    {
        abort_unless($actor->canManageStation($assignment->station_id), 403);
        if ($assignment->status !== 'assigned') throw ValidationException::withMessages(['assignment'=>['This station assignment is no longer awaiting a response.']]);
        $assignment->update(['status'=>'accepted','accepted_at'=>now(),'accepted_by'=>$actor->id]);
        $this->systemMessage($assignment->incident, $actor, "{$assignment->station->name} accepted the assignment.");
        return $assignment->fresh(['station','incident']);
    }

    public function declineStation(Request $request, IncidentStationAssignment $assignment, User $actor, string $reason): IncidentStationAssignment
    {
        abort_unless($actor->canManageStation($assignment->station_id), 403);
        $assignment->update(['status'=>'declined','declined_at'=>now(),'declined_by'=>$actor->id,'decline_reason'=>$reason]);
        $this->systemMessage($assignment->incident, $actor, "{$assignment->station->name} declined the assignment: {$reason}");
        return $assignment->fresh(['station','incident']);
    }

    public function composeResponse(Request $request, IncidentStationAssignment $stationAssignment, User $actor, array $data): Incident
    {
        abort_unless($actor->canManageStation($stationAssignment->station_id), 403);
        if ($stationAssignment->status !== 'accepted') throw ValidationException::withMessages(['assignment'=>['Accept the station assignment before selecting the response team.']]);

        $personnelIds = array_values(array_unique(array_map('intval', $data['personnel_ids'])));
        $truckIds = array_values(array_unique(array_map('intval', $data['truck_ids'])));
        $personnel = User::query()->whereIn('id',$personnelIds)->where('station_id',$stationAssignment->station_id)->where('role',Roles::BFP_PERSONNEL)->where('is_active',true)->where('availability_status','available')->get();
        $trucks = FireTruck::query()->whereIn('id',$truckIds)->where('station_id',$stationAssignment->station_id)->where('is_active',true)->where('status','available')->get();
        if ($personnel->count() !== count($personnelIds)) throw ValidationException::withMessages(['personnel_ids'=>['Every selected responder must be active, available, and assigned to this station.']]);
        if ($trucks->count() !== count($truckIds)) throw ValidationException::withMessages(['truck_ids'=>['Every selected fire truck must be active and available at this station.']]);
        if (!in_array((int)$data['commander_id'], $personnelIds, true)) throw ValidationException::withMessages(['commander_id'=>['The response commander must be part of the selected team.']]);

        $incident = $stationAssignment->incident;
        DB::transaction(function () use ($stationAssignment,$actor,$data,$personnel,$trucks,$incident) {
            foreach ($personnel as $person) {
                IncidentAssignment::query()->updateOrCreate(
                    ['incident_id'=>$incident->id,'user_id'=>$person->id,'released_at'=>null],
                    ['station_id'=>$stationAssignment->station_id,'assigned_by'=>$actor->id,'role_on_incident'=>$person->id === (int)$data['commander_id'] ? 'Response Commander' : 'Response Team','status'=>'assigned','assigned_at'=>now(),'notes'=>$data['notes'] ?? null],
                );
                $person->update(['availability_status'=>'assigned']);
                $this->notifications->create($person,'incident.assigned','Incident assignment',"You were assigned to {$incident->incident_number}.",['incident_id'=>$incident->id,'url'=>"/admin/incidents/{$incident->id}"]);
            }
            $trucks->each->update(['status'=>'assigned']);
            $stationAssignment->update(['status'=>'deployed','personnel_ids'=>$personnel->pluck('id')->all(),'truck_ids'=>$trucks->pluck('id')->all(),'commander_id'=>(int)$data['commander_id']]);
            $incident->update(['status'=>Incident::STATUS_ASSIGNED,'station_id'=>$incident->station_id ?: $stationAssignment->station_id,'commander_id'=>(int)$data['commander_id'],'assigned_at'=>$incident->assigned_at ?: now()]);
            IncidentStatusHistory::query()->create(['incident_id'=>$incident->id,'status'=>Incident::STATUS_ASSIGNED,'title'=>'Response team assigned','description'=>"{$stationAssignment->station->name} selected ".count($personnel).' personnel and '.count($trucks).' fire truck(s).','changed_by'=>$actor->id,'metadata'=>array_merge($this->historySnapshot($actor),['station_id'=>$stationAssignment->station_id,'personnel_ids'=>$personnel->pluck('id')->all(),'truck_ids'=>$trucks->pluck('id')->all()]),'occurred_at'=>now()]);
            $this->systemMessage($incident,$actor,"{$stationAssignment->station->name} deployed ".count($trucks).' truck(s) and '.count($personnel).' responder(s).');
        });
        $fresh = $incident->fresh(['stationAssignments.station','assignments.personnel','statusHistory.actor']);
        $this->realtime->dispatch(new OperationsIncidentUpdated($fresh, 'response_composed'));
        return $fresh;
    }

    private function ensureDispatchOwner(Incident $incident, User $actor): void
    {
        abort_unless($actor->canCoordinateProvincialDispatch(), 403);
        if (!$incident->dispatchClaimIsOwnedBy($actor)) throw ValidationException::withMessages(['incident'=>['Claim this incident before changing provincial dispatch assignments.']]);
    }

    private function systemMessage(Incident $incident, User $actor, string $message): void
    {
        IncidentMessage::query()->create(['incident_id'=>$incident->id,'sender_id'=>$actor->id,'message'=>$message,'sender_name_snapshot'=>$actor->name,'sender_role_snapshot'=>$actor->role,'sender_rank_snapshot'=>$actor->rank,'sender_position_snapshot'=>$actor->position,'sender_station_id_snapshot'=>$actor->station_id,'is_system_message'=>true]);
    }

    private function historySnapshot(User $actor): array
    {
        return ['actor_name'=>$actor->name,'actor_role'=>$actor->role,'actor_role_label'=>$actor->role_label,'actor_rank'=>$actor->rank,'actor_position'=>$actor->position,'actor_station_id'=>$actor->station_id];
    }
}
