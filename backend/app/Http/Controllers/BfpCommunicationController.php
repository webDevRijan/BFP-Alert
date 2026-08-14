<?php

namespace App\Http\Controllers;

use App\Events\OperationsIncidentUpdated;
use App\Models\Incident;
use App\Models\IncidentMessage;
use App\Models\User;
use App\Services\RealtimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BfpCommunicationController extends Controller
{
    public function __construct(private readonly RealtimeService $realtime) {}

    public function threads(Request $request): JsonResponse
    {
        $user=$request->user();
        abort_unless($user->isBfpOperationalUser(),403);
        $query=Incident::query()->whereNotIn('status',[Incident::STATUS_RESOLVED,Incident::STATUS_CANCELLED]);
        if (!$user->canCoordinateProvincialDispatch()) {
            $query->where(function($q) use($user){
                $q->whereHas('assignments',fn($a)=>$a->where('user_id',$user->id)->whereNull('released_at'))
                  ->orWhereHas('stationAssignments',fn($a)=>$a->where('station_id',$user->station_id));
            });
        }
        $incidents=$query->with(['stationAssignments.station','messages'=>fn($q)=>$q->latest()->limit(1)])->latest('updated_at')->get();
        return response()->json(['threads'=>$incidents->map(fn($incident)=>[
            'incident_id'=>$incident->id,'incident_number'=>$incident->incident_number,'title'=>$incident->title,'status'=>$incident->status,'barangay'=>$incident->barangay,
            'stations'=>$incident->stationAssignments->map(fn($a)=>['id'=>$a->station_id,'name'=>$a->station?->name,'status'=>$a->status])->values(),
            'last_message'=>$incident->messages->first(),
        ])->values()]);
    }

    public function messages(Request $request, Incident $incident): JsonResponse
    {
        $this->authorizeIncident($request->user(),$incident);
        // Message identity is intentionally rendered from immutable snapshot
        // columns. Loading a partial sender User here is unnecessary and can
        // trigger appended role accessors without the role column selected.
        $page=$incident->messages()->paginate(min(max((int)$request->input('per_page',50),10),100));
        return response()->json(['messages'=>$page->getCollection(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function send(Request $request, Incident $incident): JsonResponse
    {
        $user=$request->user(); $this->authorizeIncident($user,$incident);
        $data=$request->validate(['message'=>['required','string','min:1','max:4000']]);
        $message=IncidentMessage::query()->create(['incident_id'=>$incident->id,'sender_id'=>$user->id,'message'=>$data['message'],'sender_name_snapshot'=>$user->name,'sender_role_snapshot'=>$user->role,'sender_rank_snapshot'=>$user->rank,'sender_position_snapshot'=>$user->position,'sender_station_id_snapshot'=>$user->station_id,'is_system_message'=>false]);
        $this->realtime->dispatch(new OperationsIncidentUpdated($incident->fresh(),'message_created'));
        return response()->json(['message'=>'Message sent.','data'=>$message],201);
    }

    private function authorizeIncident(User $user, Incident $incident): void
    {
        abort_unless($user->isBfpOperationalUser(),403);
        if ($user->canCoordinateProvincialDispatch()) return;
        $allowed=$incident->isAssignedTo($user) || $incident->stationAssignments()->where('station_id',$user->station_id)->exists();
        abort_unless($allowed,403);
    }
}
