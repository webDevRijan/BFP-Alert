<?php
namespace App\Http\Controllers;
use App\Models\Incident;
use App\Services\GeoService;
use App\Services\ReportWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class PublicReportController extends Controller
{
 public function __construct(private readonly ReportWorkflowService $workflow){}
 public function store(Request $request): JsonResponse
 {
  $v=$this->validateReport($request); $v['source']='guest';
  $report=$this->workflow->create($request,$v,null,false,null);
  return response()->json(['message'=>'Your report was submitted and is awaiting BFP verification.','report'=>['id'=>$report->id,'reference_number'=>$report->reference_number,'verification_status'=>$report->verification_status,'submitted_at'=>$report->submitted_at?->toISOString()]],201);
 }
 public function incidents(Request $request): JsonResponse
 {
  $query=Incident::query()->where('status','!=',Incident::STATUS_CANCELLED)->latest('verified_at');
  if($request->filled('status')){
   $s=$request->string('status')->toString();
   if($s==='active') $query->whereNotIn('status',[Incident::STATUS_CONTAINED,Incident::STATUS_RESOLVED,Incident::STATUS_CANCELLED]);
   elseif(in_array($s,[Incident::STATUS_VERIFIED,Incident::STATUS_ASSIGNED,Incident::STATUS_RESPONDING,Incident::STATUS_ON_SCENE,Incident::STATUS_CONTAINED,Incident::STATUS_RESOLVED],true)) $query->where('status',$s);
  }
  $incidents=$query->limit(150)->get();
  $lat=$request->filled('lat')?(float)$request->input('lat'):null; $lng=$request->filled('lng')?(float)$request->input('lng'):null;
  $radius=min(max((float)$request->input('radius_km',0),0),50);
  $items=$incidents->map(function(Incident $i) use($lat,$lng){
   $distance=null;
   if($lat!==null&&$lng!==null&&$i->latitude!==null&&$i->longitude!==null) $distance=GeoService::distanceKm($lat,$lng,(float)$i->latitude,(float)$i->longitude);
   return ['id'=>$i->id,'incident_number'=>$i->incident_number,'title'=>$i->title,'incident_type'=>$i->incident_type,'priority'=>$i->priority,'severity'=>$i->severity,'status'=>$i->status,
    'location'=>['latitude'=>$i->latitude===null?null:round((float)$i->latitude,3),'longitude'=>$i->longitude===null?null:round((float)$i->longitude,3),'barangay'=>$i->barangay,'precision'=>'approximate'],
    'distance_km'=>$distance===null?null:round($distance,2),'verified_at'=>$i->verified_at?->toISOString(),'updated_at'=>$i->updated_at?->toISOString()];
  });
  if($radius>0&&$lat!==null&&$lng!==null) $items=$items->filter(fn($x)=>$x['distance_km']!==null&&$x['distance_km']<=$radius)->values();
  return response()->json(['incidents'=>$items,'stats'=>[
   'active'=>$incidents->whereNotIn('status',[Incident::STATUS_CONTAINED,Incident::STATUS_RESOLVED])->count(),
   'responding'=>$incidents->whereIn('status',[Incident::STATUS_RESPONDING,Incident::STATUS_ON_SCENE])->count(),
   'resolved'=>$incidents->where('status',Incident::STATUS_RESOLVED)->count(),
  ]]);
 }
 public function showIncident(Incident $incident): JsonResponse
 {
  abort_if($incident->status===Incident::STATUS_CANCELLED,404);
  $incident->load(['station','statusHistory']);
  return response()->json(['incident'=>[
   'id'=>$incident->id,'incident_number'=>$incident->incident_number,'title'=>$incident->title,'incident_type'=>$incident->incident_type,'priority'=>$incident->priority,'severity'=>$incident->severity,'status'=>$incident->status,
   'location'=>['latitude'=>$incident->latitude===null?null:round((float)$incident->latitude,3),'longitude'=>$incident->longitude===null?null:round((float)$incident->longitude,3),'barangay'=>$incident->barangay,'precision'=>'approximate'],
   'station'=>$incident->station?['id'=>$incident->station->id,'name'=>$incident->station->name,'contact_number'=>$incident->station->contact_number]:null,
   'verified_at'=>$incident->verified_at?->toISOString(),'assigned_at'=>$incident->assigned_at?->toISOString(),'responding_at'=>$incident->responding_at?->toISOString(),'on_scene_at'=>$incident->on_scene_at?->toISOString(),'contained_at'=>$incident->contained_at?->toISOString(),'resolved_at'=>$incident->resolved_at?->toISOString(),
   'status_history'=>$incident->statusHistory->map(fn($e)=>['id'=>$e->id,'status'=>$e->status,'title'=>$e->title,'description'=>$e->description,'occurred_at'=>$e->occurred_at?->toISOString()])->values(),
  ]]);
 }
 private function validateReport(Request $request): array
 {
  return $request->validate([
   'reporter_name'=>['nullable','string','max:255'],'reporter_phone'=>['nullable','string','max:40'],'reporter_email'=>['nullable','email','max:255'],
   'title'=>['nullable','string','max:255'],'incident_type'=>['required',Rule::in(['fire','smoke','chemical','other'])],'description'=>['required','string','min:10','max:4000'],
   'severity_reported'=>['required',Rule::in(['low','medium','high','critical'])],'people_at_risk'=>['nullable','boolean'],'people_at_risk_details'=>['nullable','string','max:500'],
   'latitude'=>['required','numeric','between:-90,90'],'longitude'=>['required','numeric','between:-180,180'],'address'=>['nullable','string','max:500'],'barangay'=>['nullable','string','max:150'],'landmark'=>['nullable','string','max:255'],
   'media'=>['nullable','array','max:5'],'media.*'=>['file','max:25600','mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime'],
  ]);
 }
}
