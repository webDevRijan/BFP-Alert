<?php
namespace App\Http\Controllers;
use App\Http\Resources\ReportResource;
use App\Models\Incident;
use App\Models\Report;
use App\Services\ReportWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class CitizenReportController extends Controller
{
 public function __construct(private readonly ReportWorkflowService $workflow){}
 public function index(Request $request): JsonResponse
 {
  $q=Report::query()->ownedBy($request->user())->with('media')->latest('updated_at');
  if($request->filled('status')) $q->where('verification_status',$request->input('status'));
  if($request->filled('type')) $q->where('incident_type',$request->input('type'));
  if($request->filled('search')) { $s=trim((string)$request->input('search')); $q->where(fn($b)=>$b->where('reference_number','like',"%{$s}%")->orWhere('title','like',"%{$s}%")->orWhere('barangay','like',"%{$s}%")->orWhere('address','like',"%{$s}%")); }
  $p=$q->paginate(min(max((int)$request->input('per_page',20),5),100));
  return response()->json(['reports'=>ReportResource::collection($p->getCollection())->resolve($request),'meta'=>['current_page'=>$p->currentPage(),'last_page'=>$p->lastPage(),'per_page'=>$p->perPage(),'total'=>$p->total()]]);
 }
 public function store(Request $request): JsonResponse
 {
  $draft=$request->boolean('save_as_draft'); $v=$this->validateReport($request,$draft); $v['source']='citizen';
  if($existing=$this->existingSynchronizedReport($request,$v)) return $this->alreadyReceived($request,$existing);
  try {
   $report=$this->workflow->create($request,$v,$request->user(),$draft,$request->user());
  } catch (UniqueConstraintViolationException $exception) {
   $existing=$this->existingSynchronizedReport($request,$v);
   if(!$existing) throw $exception;
   return $this->alreadyReceived($request,$existing);
  }
  return response()->json(['message'=>$draft?'Draft saved. BFP has not received it yet.':'Report submitted successfully and is awaiting BFP verification.','report'=>(new ReportResource($report))->resolve($request)],201);
 }
 public function show(Request $request,Report $report): JsonResponse
 {
  $this->ensureOwned($request,$report); $report->load(['media','reviewer','verifier','statusHistory.actor']);
  return response()->json(['report'=>(new ReportResource($report))->resolve($request)]);
 }
 public function update(Request $request,Report $report): JsonResponse
 {
  $this->ensureOwned($request,$report); $v=$this->validateReport($request,true);
  $report=$this->workflow->updateCitizenReport($request,$report,$v,$request->user());
  return response()->json(['message'=>'Report updated successfully.','report'=>(new ReportResource($report))->resolve($request)]);
 }
 public function submitDraft(Request $request,Report $report): JsonResponse
 {
  $this->ensureOwned($request,$report); $report=$this->workflow->submitDraft($request,$report,$request->user());
  return response()->json(['message'=>'Draft submitted to BFP for verification.','report'=>(new ReportResource($report))->resolve($request)]);
 }
 public function destroy(Request $request,Report $report): JsonResponse
 {
  $this->ensureOwned($request,$report); $this->workflow->deleteDraft($request,$report,$request->user()); return response()->json(['message'=>'Draft deleted.']);
 }
 public function dashboard(Request $request): JsonResponse
 {
  $u=$request->user(); $recent=Report::query()->ownedBy($u)->with('media')->latest('updated_at')->limit(6)->get();
  $ids=Report::query()->ownedBy($u)->whereNotNull('incident_id')->pluck('incident_id')->unique();
  return response()->json(['stats'=>[
   'total_reports'=>Report::query()->ownedBy($u)->where('verification_status','!=',Report::STATUS_DRAFT)->count(),
   'pending_verification'=>Report::query()->ownedBy($u)->whereIn('verification_status',[Report::STATUS_PENDING,Report::STATUS_UNDER_REVIEW,Report::STATUS_NEEDS_INFORMATION])->count(),
   'verified_reports'=>Report::query()->ownedBy($u)->whereIn('verification_status',[Report::STATUS_VERIFIED,Report::STATUS_DUPLICATE])->count(),
   'active_incidents'=>Incident::query()->whereIn('id',$ids)->active()->count(),
  ],'recent_reports'=>ReportResource::collection($recent)->resolve($request)]);
 }
 private function ensureOwned(Request $request,Report $report): void { abort_unless($report->reporter_user_id===$request->user()->id,403); }
 private function validateReport(Request $request,bool $partial=false): array
 {
  $req=$partial?'sometimes':'required';
  $data=$request->validate([
   'title'=>['nullable','string','max:255'],'incident_type'=>[$req,Rule::in(['fire','smoke','chemical','other'])],
   'description'=>[$req,'nullable','string','max:4000'],'severity_reported'=>[$req,Rule::in(['low','medium','high','critical'])],
   'people_at_risk'=>['sometimes','boolean'],'people_at_risk_details'=>['nullable','string','max:500'],
   'latitude'=>['nullable','required_with:longitude','numeric','between:-90,90'],'longitude'=>['nullable','required_with:latitude','numeric','between:-180,180'],
   'province'=>['nullable',Rule::in(['Oriental Mindoro'])],'municipality_city'=>['nullable','string','max:150'],'municipality_psgc_code'=>['nullable','digits:9'],
   'address'=>['nullable','string','max:500'],'barangay'=>['nullable','string','max:150'],'barangay_psgc_code'=>['nullable','digits:9'],'landmark'=>['nullable','string','max:255'],'additional_information'=>['nullable','string','max:3000'],
   'media'=>['nullable','array','max:5'],'media.*'=>['file','max:25600','mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime'],'save_as_draft'=>['sometimes','boolean'],
   'client_submission_id'=>['sometimes','uuid'],'original_reported_at'=>['sometimes','date','before_or_equal:now'],'offline_created_at'=>['sometimes','date','before_or_equal:now'],
  ]);
  if(!$partial) $this->ensureUsableLocation($data);
  return $data;
 }
 private function ensureUsableLocation(array $data): void
 {
  $hasCoordinates=isset($data['latitude'],$data['longitude']);
  $hasAdministrativeArea=filled($data['municipality_city']??null)&&filled($data['barangay']??null);
  $hasWrittenLocation=filled($data['address']??null)||filled($data['landmark']??null);
  if(!$hasCoordinates&&!$hasAdministrativeArea&&!$hasWrittenLocation) {
   throw ValidationException::withMessages([
    'location'=>['Select a municipality and barangay, provide a location description, or use GPS.'],
   ]);
  }
 }
 private function existingSynchronizedReport(Request $request,array $data): ?Report
 {
  $clientId=$data['client_submission_id']??null;
  if(!$clientId) return null;
  $report=Report::query()->where('client_submission_id',$clientId)->first();
  if($report && (int)$report->reporter_user_id !== (int)$request->user()->id) {
   throw ValidationException::withMessages(['client_submission_id'=>['This upload identifier is already in use.']]);
  }
  return $report;
 }
 private function alreadyReceived(Request $request,Report $report): JsonResponse
 {
  $report->loadMissing('media');
  return response()->json([
   'message'=>'This report was already received. No duplicate report was created.',
   'already_received'=>true,
   'report'=>(new ReportResource($report))->resolve($request),
  ]);
 }
}
