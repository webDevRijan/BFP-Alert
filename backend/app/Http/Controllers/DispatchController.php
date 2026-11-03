<?php

namespace App\Http\Controllers;

use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use App\Models\IncidentStationAssignment;
use App\Services\DispatchAdvisorService;
use App\Services\DispatchWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DispatchController extends Controller
{
    public function __construct(
        private readonly DispatchWorkflowService $workflow,
        private readonly DispatchAdvisorService $advisor,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Incident::query()
            ->whereNotIn('status',[Incident::STATUS_RESOLVED,Incident::STATUS_CANCELLED])
            ->with(['dispatchClaimOwner','stationAssignments.station','reports.currentAiAssessment'])
            ->latest('verified_at');
        if ($request->filled('status')) $query->where('status',$request->string('status'));
        if ($request->filled('search')) {
            $search=trim((string)$request->input('search'));
            $query->where(fn($q)=>$q->where('incident_number','like',"%{$search}%")->orWhere('title','like',"%{$search}%")->orWhere('barangay','like',"%{$search}%"));
        }
        $page=$query->paginate(min(max((int)$request->input('per_page',20),5),100));

        // Sidebar attention count: only incidents that still need a provincial
        // dispatch owner. Assigned/responding/contained incidents are not
        // notification work even though they remain visible in the queue.
        $attentionRequired = Incident::query()
            ->whereIn('status', [
                Incident::STATUS_VERIFIED,
                Incident::STATUS_DISPATCHING,
            ])
            ->where(function ($builder) {
                $builder
                    ->whereNull('dispatch_claimed_by')
                    ->orWhereNull('dispatch_claim_expires_at')
                    ->orWhere('dispatch_claim_expires_at', '<=', now());
            })
            ->count();

        return response()->json([
            'incidents'=>IncidentResource::collection($page->getCollection())->resolve($request),
            'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'per_page'=>$page->perPage(),'total'=>$page->total()],
            'counts'=>[
                'attention_required'=>$attentionRequired,
            ],
        ]);
    }

    public function show(Request $request, Incident $incident): JsonResponse
    {
        $incident->load(['dispatchClaimOwner','stationAssignments.station.municipalAdmin','dispatchRecommendations.station','reports.currentAiAssessment','assignments.personnel','statusHistory.actor']);
        return response()->json(['incident'=>(new IncidentResource($incident))->resolve($request)]);
    }

    public function claim(Request $request, Incident $incident): JsonResponse
    {
        return response()->json(['message'=>'Dispatch coordination claimed.','incident'=>(new IncidentResource($this->workflow->claim($request,$incident,$request->user())))->resolve($request)]);
    }

    public function release(Request $request, Incident $incident): JsonResponse
    {
        return response()->json(['message'=>'Dispatch coordination released.','incident'=>(new IncidentResource($this->workflow->release($request,$incident,$request->user())))->resolve($request)]);
    }

    public function takeOver(Request $request, Incident $incident): JsonResponse
    {
        $data=$request->validate(['reason'=>['required','string','min:5','max:1000']]);
        return response()->json(['message'=>'Dispatch coordination transferred.','incident'=>(new IncidentResource($this->workflow->claim($request,$incident,$request->user(),true,$data['reason'])))->resolve($request)]);
    }

    public function recommend(Request $request, Incident $incident): JsonResponse
    {
        abort_unless($incident->dispatchClaimIsOwnedBy($request->user()),403);
        return response()->json($this->advisor->generate($incident,$request->user()));
    }

    public function assignStations(Request $request, Incident $incident): JsonResponse
    {
        $data=$request->validate(['station_ids'=>['required','array','min:1'],'station_ids.*'=>['integer','distinct','exists:stations,id'],'notes'=>['nullable','string','max:2000']]);
        $incident=$this->workflow->assignStations($request,$incident,$request->user(),$data);
        return response()->json(['message'=>'Station assignments sent.','incident'=>(new IncidentResource($incident))->resolve($request)]);
    }

    public function acceptStation(Request $request, IncidentStationAssignment $assignment): JsonResponse
    {
        return response()->json(['message'=>'Station assignment accepted.','assignment'=>$this->workflow->acceptStation($request,$assignment,$request->user())]);
    }

    public function declineStation(Request $request, IncidentStationAssignment $assignment): JsonResponse
    {
        $data=$request->validate(['reason'=>['required','string','min:5','max:1000']]);
        return response()->json(['message'=>'Station assignment declined.','assignment'=>$this->workflow->declineStation($request,$assignment,$request->user(),$data['reason'])]);
    }

    public function composeResponse(Request $request, IncidentStationAssignment $assignment): JsonResponse
    {
        $data=$request->validate([
            'truck_ids'=>['required','array','min:1'],'truck_ids.*'=>['integer','distinct','exists:fire_trucks,id'],
            'personnel_ids'=>['required','array','min:1'],'personnel_ids.*'=>['integer','distinct','exists:users,id'],
            'commander_id'=>['required','integer','exists:users,id'],'notes'=>['nullable','string','max:2000'],
        ]);
        $incident=$this->workflow->composeResponse($request,$assignment,$request->user(),$data);
        return response()->json(['message'=>'Response team deployed.','incident'=>(new IncidentResource($incident))->resolve($request)]);
    }
}
