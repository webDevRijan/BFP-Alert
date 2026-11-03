<?php
namespace App\Http\Controllers;
use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use App\Services\IncidentWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class IncidentController extends Controller
{
 public function __construct(private readonly IncidentWorkflowService $workflow){}
 public function adminIndex(Request $request): JsonResponse
 {
  $actor=$request->user();
  $q=Incident::query()->with(['station','assignments.personnel','stationAssignments.station','dispatchClaimOwner'])->latest('updated_at');
  $stationScope = function ($query) use ($actor) {
   if($actor?->isBfpPersonnel() && $actor->station_id) {
    $query->where(fn($scope)=>$scope->where('station_id',$actor->station_id)->orWhereHas('stationAssignments',fn($assignment)=>$assignment->where('station_id',$actor->station_id)));
   }
  };
  $q->when($stationScope, $stationScope);
  if($request->filled('status')) $q->where('status',$request->input('status')); if($request->filled('priority')) $q->where('priority',$request->input('priority'));
  if($request->filled('search')) { $s=trim((string)$request->input('search')); $q->where(fn($b)=>$b->where('incident_number','like',"%{$s}%")->orWhere('title','like',"%{$s}%")->orWhere('barangay','like',"%{$s}%")->orWhere('address','like',"%{$s}%")); }
  $p=$q->paginate(min(max((int)$request->input('per_page',25),5),100));
  $countsBase=Incident::query()->when($actor?->isBfpPersonnel() && $actor->station_id, fn($query)=>$query->where(fn($scope)=>$scope->where('station_id',$actor->station_id)->orWhereHas('stationAssignments',fn($assignment)=>$assignment->where('station_id',$actor->station_id))));
  return response()->json(['incidents'=>IncidentResource::collection($p->getCollection())->resolve($request),'meta'=>['current_page'=>$p->currentPage(),'last_page'=>$p->lastPage(),'per_page'=>$p->perPage(),'total'=>$p->total()],'counts'=>[
   'active'=>$countsBase->clone()->whereNotIn('status',[Incident::STATUS_RESOLVED,Incident::STATUS_CANCELLED])->count(),
   'verified'=>$countsBase->clone()->where('status',Incident::STATUS_VERIFIED)->count(),'dispatching'=>$countsBase->clone()->where('status',Incident::STATUS_DISPATCHING)->count(),'assigned'=>$countsBase->clone()->where('status',Incident::STATUS_ASSIGNED)->count(),'responding'=>$countsBase->clone()->whereIn('status',[Incident::STATUS_RESPONDING,Incident::STATUS_ON_SCENE])->count(),'contained'=>$countsBase->clone()->where('status',Incident::STATUS_CONTAINED)->count(),'resolved'=>$countsBase->clone()->where('status',Incident::STATUS_RESOLVED)->count(),
  ]]);
 }
 public function adminShow(Request $request,Incident $incident): JsonResponse
 {
  $actor=$request->user();
  if($actor?->isBfpPersonnel() && $actor->station_id) {
   $isInScope = (int)$incident->station_id === (int)$actor->station_id || $incident->stationAssignments()->where('station_id',$actor->station_id)->exists();
   abort_unless($isInScope,403,'You are only allowed to view incidents for your assigned station.');
  }
  $incident->load(['station','commander','reports.media','reports.statusHistory.actor','reports.decisionMaker','assignments.personnel','assignments.station','stationAssignments.station.municipalAdmin','dispatchClaimOwner','dispatchRecommendations.station','statusHistory.actor']);
  return response()->json(['incident'=>(new IncidentResource($incident))->resolve($request)]);
 }
 public function citizenShow(Request $request,Incident $incident): JsonResponse
 {
  abort_if($incident->status===Incident::STATUS_CANCELLED,404); $incident->load(['station','statusHistory.actor']);
  return response()->json(['incident'=>(new IncidentResource($incident))->resolve($request)]);
 }
 public function updateStatus(Request $request,Incident $incident): JsonResponse
 {
  $v=$request->validate(['status'=>['required',Rule::in([Incident::STATUS_ASSIGNED,Incident::STATUS_RESPONDING,Incident::STATUS_ON_SCENE,Incident::STATUS_CONTAINED,Incident::STATUS_RESOLVED,Incident::STATUS_CANCELLED])],'note'=>['nullable','string','max:2000']]);
  $i=$this->workflow->updateStatus($request,$incident,$request->user(),$v['status'],$v['note']??null); return response()->json(['message'=>'Incident status updated.','incident'=>(new IncidentResource($i))->resolve($request)]);
 }
 public function assign(Request $request,Incident $incident): JsonResponse
 {
  $v=$request->validate(['user_ids'=>['required','array','min:1'],'user_ids.*'=>['required','integer','distinct','exists:users,id'],'station_id'=>['nullable','integer','exists:stations,id'],'commander_id'=>['nullable','integer','exists:users,id'],'role_on_incident'=>['nullable','string','max:80'],'notes'=>['nullable','string','max:1000']]);
  $i=$this->workflow->assign($request,$incident,$request->user(),$v); return response()->json(['message'=>'Personnel assigned successfully.','incident'=>(new IncidentResource($i))->resolve($request)]);
 }
}
