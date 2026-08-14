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
  $q=Incident::query()->with(['station','assignments.personnel','stationAssignments.station','dispatchClaimOwner'])->latest('updated_at');
  if($request->filled('status')) $q->where('status',$request->input('status')); if($request->filled('priority')) $q->where('priority',$request->input('priority'));
  if($request->filled('search')) { $s=trim((string)$request->input('search')); $q->where(fn($b)=>$b->where('incident_number','like',"%{$s}%")->orWhere('title','like',"%{$s}%")->orWhere('barangay','like',"%{$s}%")->orWhere('address','like',"%{$s}%")); }
  $p=$q->paginate(min(max((int)$request->input('per_page',25),5),100));
  return response()->json(['incidents'=>IncidentResource::collection($p->getCollection())->resolve($request),'meta'=>['current_page'=>$p->currentPage(),'last_page'=>$p->lastPage(),'per_page'=>$p->perPage(),'total'=>$p->total()],'counts'=>[
   'verified'=>Incident::query()->where('status',Incident::STATUS_VERIFIED)->count(),'dispatching'=>Incident::query()->where('status',Incident::STATUS_DISPATCHING)->count(),'assigned'=>Incident::query()->where('status',Incident::STATUS_ASSIGNED)->count(),'responding'=>Incident::query()->whereIn('status',[Incident::STATUS_RESPONDING,Incident::STATUS_ON_SCENE])->count(),'contained'=>Incident::query()->where('status',Incident::STATUS_CONTAINED)->count(),'resolved'=>Incident::query()->where('status',Incident::STATUS_RESOLVED)->count(),
  ]]);
 }
 public function adminShow(Request $request,Incident $incident): JsonResponse
 {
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
