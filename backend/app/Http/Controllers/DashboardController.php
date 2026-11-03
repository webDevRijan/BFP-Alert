<?php

namespace App\Http\Controllers;

use App\Http\Resources\IncidentResource;
use App\Http\Resources\ReportResource;
use App\Models\FireTruck;
use App\Models\Incident;
use App\Models\Report;
use App\Models\Station;
use App\Models\User;
use App\Services\StationReadinessService;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly StationReadinessService $readiness) {}

    public function admin(Request $request): JsonResponse
    {
        $user=$request->user();
        $recent=Report::query()->operational()->with(['media','reviewer','decisionMaker','currentAiAssessment'])->latest('submitted_at')->limit(6)->get();
        $activeQuery=Incident::query()->active()->with(['station','assignments.personnel','stationAssignments.station','dispatchClaimOwner'])->latest('updated_at');
        if ($user->isBfpPersonnel() && $user->station_id) {
            $activeQuery->where(fn($q)=>$q->where('station_id',$user->station_id)->orWhereHas('stationAssignments',fn($a)=>$a->where('station_id',$user->station_id)));
        } elseif (!$user->canCoordinateProvincialDispatch() && $user->station_id) {
            $activeQuery->where(fn($q)=>$q->where('station_id',$user->station_id)->orWhereHas('stationAssignments',fn($a)=>$a->where('station_id',$user->station_id))->orWhereHas('assignments',fn($a)=>$a->where('user_id',$user->id)));
        }
        $active=$activeQuery->limit(20)->get();
        $stations=Station::query()->where('is_active',true)->with(['personnel','fireTrucks','resources','municipalAdmin'])->get();

        return response()->json([
            'role'=>$user->role,
            'stats'=>[
                'active_incidents'=>Incident::query()->active()->count(),
                'pending_verification'=>Report::query()->whereIn('verification_status',[Report::STATUS_PENDING,Report::STATUS_UNDER_REVIEW,Report::STATUS_NEEDS_INFORMATION])->count(),
                'unclaimed_reports'=>Report::query()->where('verification_status',Report::STATUS_PENDING)->count(),
                'dispatch_queue'=>Incident::query()->whereIn('status',[Incident::STATUS_VERIFIED,Incident::STATUS_DISPATCHING])->count(),
                'responding_incidents'=>Incident::query()->whereIn('status',[Incident::STATUS_RESPONDING,Incident::STATUS_ON_SCENE])->count(),
                'contained_incidents'=>Incident::query()->where('status',Incident::STATUS_CONTAINED)->count(),
                'resolved_incidents'=>Incident::query()->where('status',Incident::STATUS_RESOLVED)->count(),
                'available_personnel'=>User::query()->where('role',Roles::BFP_PERSONNEL)->where('is_active',true)->where('availability_status','available')->count(),
                'available_trucks'=>FireTruck::query()->where('is_active',true)->where('status','available')->count(),
                'ready_stations'=>$stations->filter(fn($station)=>$this->readiness->forStation($station)['readiness']['status']==='ready')->count(),
            ],
            'recent_reports'=>ReportResource::collection($recent)->resolve($request),
            'active_incidents'=>IncidentResource::collection($active)->resolve($request),
            'station_readiness'=>array_slice($this->readiness->forStations($stations),0,8),
        ]);
    }
}
