<?php
namespace App\Http\Controllers;
use App\Http\Resources\UserNotificationResource;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class UserNotificationController extends Controller
{
 public function index(Request $request): JsonResponse
 {
  $p=UserNotification::query()->where('user_id',$request->user()->id)->latest('created_at')->paginate(min(max((int)$request->input('per_page',30),5),100));
  return response()->json(['notifications'=>UserNotificationResource::collection($p->getCollection())->resolve($request),'unread_count'=>UserNotification::query()->where('user_id',$request->user()->id)->whereNull('read_at')->count(),'meta'=>['current_page'=>$p->currentPage(),'last_page'=>$p->lastPage(),'total'=>$p->total()]]);
 }
 public function markRead(Request $request,UserNotification $notification): JsonResponse { abort_unless($notification->user_id===$request->user()->id,403); if(!$notification->read_at)$notification->update(['read_at'=>now()]); return response()->json(['notification'=>(new UserNotificationResource($notification->fresh()))->resolve($request)]); }
 public function markAllRead(Request $request): JsonResponse { UserNotification::query()->where('user_id',$request->user()->id)->whereNull('read_at')->update(['read_at'=>now()]); return response()->json(['message'=>'All notifications marked as read.']); }
}
