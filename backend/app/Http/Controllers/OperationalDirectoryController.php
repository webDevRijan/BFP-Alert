<?php
namespace App\Http\Controllers;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
class OperationalDirectoryController extends Controller
{
 public function stations(): JsonResponse { return response()->json(['stations'=>Station::query()->where('is_active',true)->orderBy('name')->get()->map(fn(Station $s)=>['id'=>$s->id,'code'=>$s->code,'name'=>$s->name,'address'=>$s->address,'contact_number'=>$s->contact_number,'latitude'=>$s->latitude,'longitude'=>$s->longitude,'operating_status'=>$s->operating_status])]); }
 public function personnel(): JsonResponse { return response()->json(['personnel'=>User::query()->where('role',Roles::BFP_PERSONNEL)->where('is_active',true)->with('station')->orderBy('name')->get()->map(fn(User $u)=>['id'=>$u->id,'name'=>$u->name,'position'=>$u->position,'department'=>$u->department,'station_id'=>$u->station_id,'station'=>$u->station?['id'=>$u->station->id,'name'=>$u->station->name]:null])]); }
}
