<?php

namespace App\Http\Resources;

use App\Models\Incident;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer=$request->user();
        $ops=$viewer?->isBfpOperationalUser() ?? false;
        $lat=$this->latitude===null ? null : ($ops ? (float)$this->latitude : round((float)$this->latitude,3));
        $lng=$this->longitude===null ? null : ($ops ? (float)$this->longitude : round((float)$this->longitude,3));

        return [
            'id'=>$this->id,'incident_number'=>$this->incident_number,'title'=>$this->title,
            'incident_type'=>$this->incident_type,'priority'=>$this->priority,'severity'=>$this->severity,'status'=>$this->status,
            'location'=>['latitude'=>$lat,'longitude'=>$lng,'address'=>$ops?$this->address:null,'barangay'=>$this->barangay,'landmark'=>$ops?$this->landmark:null,'precision'=>$ops?'exact':'approximate'],
            'station'=>$this->whenLoaded('station',fn()=> $this->station ? ['id'=>$this->station->id,'name'=>$this->station->name,'contact_number'=>$this->station->contact_number] : null),
            'commander'=>$this->whenLoaded('commander',fn()=> $this->commander ? ['id'=>$this->commander->id,'name'=>$this->commander->name,'rank'=>$this->commander->rank,'position'=>$this->commander->position] : null),
            'verified_by'=>$ops ? ['id'=>$this->verified_by,'name'=>$this->verifier_name_snapshot,'role'=>$this->verifier_role_snapshot,'role_label'=>$this->verifier_role_snapshot ? Roles::label($this->verifier_role_snapshot) : null,'position'=>$this->verifier_position_snapshot,'station_id'=>$this->verifier_station_id_snapshot] : null,
            'verified_at'=>$this->verified_at?->toISOString(),'assigned_at'=>$this->assigned_at?->toISOString(),'responding_at'=>$this->responding_at?->toISOString(),
            'on_scene_at'=>$this->on_scene_at?->toISOString(),'contained_at'=>$this->contained_at?->toISOString(),'resolved_at'=>$this->resolved_at?->toISOString(),
            'cancelled_at'=>$this->cancelled_at?->toISOString(),'created_at'=>$this->created_at?->toISOString(),'updated_at'=>$this->updated_at?->toISOString(),
            'dispatch_claim'=>$ops ? [
                'active'=>$this->hasActiveDispatchClaim(),
                'claimed_at'=>$this->dispatch_claimed_at?->toISOString(),
                'expires_at'=>$this->dispatch_claim_expires_at?->toISOString(),
                'owned_by_viewer'=>$viewer ? $this->dispatchClaimIsOwnedBy($viewer) : false,
                'owner'=>$this->relationLoaded('dispatchClaimOwner') && $this->dispatchClaimOwner ? [
                    'id'=>$this->dispatchClaimOwner->id,'name'=>$this->dispatchClaimOwner->name,
                    'role'=>$this->dispatchClaimOwner->role,'role_label'=>$this->dispatchClaimOwner->role_label,
                ] : null,
            ] : null,
            'dispatch_capabilities'=>$ops ? [
                'can_claim'=>(bool)$viewer?->canCoordinateProvincialDispatch() && !$this->hasActiveDispatchClaim(),
                'can_coordinate'=>$viewer ? $this->dispatchClaimIsOwnedBy($viewer) : false,
                'can_take_over'=>(bool)$viewer?->isProvincialBfpAdministrator() && $this->hasActiveDispatchClaim() && (int)$this->dispatch_claimed_by !== (int)$viewer->id,
            ] : null,
            'reports'=>$this->whenLoaded('reports',fn()=>ReportResource::collection($this->reports)->resolve($request)),
            'assignments'=>$this->whenLoaded('assignments',fn()=> $this->assignments->map(fn($a)=>[
                'id'=>$a->id,'status'=>$a->status,'role_on_incident'=>$a->role_on_incident,'assigned_at'=>$a->assigned_at?->toISOString(),
                'accepted_at'=>$a->accepted_at?->toISOString(),'departed_at'=>$a->departed_at?->toISOString(),'arrived_at'=>$a->arrived_at?->toISOString(),'released_at'=>$a->released_at?->toISOString(),
                'personnel'=>$a->relationLoaded('personnel')&&$a->personnel ? ['id'=>$a->personnel->id,'name'=>$a->personnel->name,'rank'=>$a->personnel->rank,'position'=>$a->personnel->position] : null,
            ])->values()),
            'station_assignments'=>$this->whenLoaded('stationAssignments',fn()=> $this->stationAssignments->map(fn($a)=>[
                'id'=>$a->id,'status'=>$a->status,'assignment_type'=>$a->assignment_type,'assigned_at'=>$a->assigned_at?->toISOString(),
                'accepted_at'=>$a->accepted_at?->toISOString(),'declined_at'=>$a->declined_at?->toISOString(),'decline_reason'=>$a->decline_reason,
                'truck_ids'=>$a->truck_ids ?: [],'personnel_ids'=>$a->personnel_ids ?: [],'commander_id'=>$a->commander_id,
                'station'=>$a->relationLoaded('station')&&$a->station ? ['id'=>$a->station->id,'name'=>$a->station->name,'code'=>$a->station->code,'municipality_city'=>$a->station->municipality_city] : null,
                'can_manage'=>$viewer ? $viewer->canManageStation($a->station_id) : false,
            ])->values()),
            'dispatch_recommendations'=>$this->whenLoaded('dispatchRecommendations',fn()=> $this->dispatchRecommendations->map(fn($r)=>[
                'id'=>$r->id,'score'=>$r->score,'distance_km'=>$r->distance_km,'estimated_eta_minutes'=>$r->estimated_eta_minutes,'factors'=>$r->factors,'readiness_snapshot'=>$r->readiness_snapshot,
                'station'=>$r->relationLoaded('station')&&$r->station ? ['id'=>$r->station->id,'name'=>$r->station->name,'municipality_city'=>$r->station->municipality_city] : null,
            ])->values()),
            'status_history'=>$this->whenLoaded('statusHistory',fn()=> $this->statusHistory->map(fn($e)=>[
                'id'=>$e->id,'status'=>$e->status,'title'=>$e->title,'description'=>$ops?$e->description:$this->publicTimelineDescription($e->status),'occurred_at'=>$e->occurred_at?->toISOString(),
                'actor'=>$ops ? ['id'=>$e->changed_by,'name'=>$e->metadata['actor_name']??$e->actor?->name,'role'=>$e->metadata['actor_role']??$e->actor?->role,'role_label'=>$e->metadata['actor_role_label']??($e->actor?->role ? Roles::label($e->actor->role) : null),'position'=>$e->metadata['actor_position']??$e->actor?->position] : null,
            ])->values()),
            'allowed_transitions'=>$ops?$this->allowedTransitionsFor($viewer):[],
        ];
    }

    private function publicTimelineDescription(string $status): string
    {
        return match($status){
            Incident::STATUS_VERIFIED=>'BFP verified the incident.',Incident::STATUS_DISPATCHING=>'BFP is coordinating station dispatch.',
            Incident::STATUS_ASSIGNED=>'BFP responders were assigned.',Incident::STATUS_RESPONDING=>'Assigned BFP personnel are responding.',
            Incident::STATUS_ON_SCENE=>'BFP personnel arrived at the incident location.',Incident::STATUS_CONTAINED=>'BFP marked the incident as contained.',
            Incident::STATUS_RESOLVED=>'BFP completed the incident response.',default=>'The incident response record was updated.',
        };
    }

    private function allowedTransitionsFor($viewer): array
    {
        if(!$viewer) return [];
        $assigned=$this->isAssignedTo($viewer);
        $supervisor=$viewer->isProvincialBfpAdministrator();
        if(!$supervisor && !$assigned && !$viewer->canManageStation($this->station_id)) return [];
        return match($this->status){
            Incident::STATUS_VERIFIED=>$supervisor?[Incident::STATUS_CANCELLED]:[],
            Incident::STATUS_DISPATCHING=>$supervisor?[Incident::STATUS_CANCELLED]:[],
            Incident::STATUS_ASSIGNED=>$supervisor?[Incident::STATUS_RESPONDING,Incident::STATUS_CANCELLED]:[Incident::STATUS_RESPONDING],
            Incident::STATUS_RESPONDING=>$supervisor?[Incident::STATUS_ON_SCENE,Incident::STATUS_CONTAINED,Incident::STATUS_CANCELLED]:[Incident::STATUS_ON_SCENE,Incident::STATUS_CONTAINED],
            Incident::STATUS_ON_SCENE=>$supervisor?[Incident::STATUS_CONTAINED,Incident::STATUS_CANCELLED]:[Incident::STATUS_CONTAINED],
            Incident::STATUS_CONTAINED=>[Incident::STATUS_RESOLVED],default=>[],
        };
    }
}
