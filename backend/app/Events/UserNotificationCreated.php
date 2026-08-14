<?php
namespace App\Events;
use App\Models\UserNotification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
class UserNotificationCreated implements ShouldBroadcastNow
{
 use Dispatchable,SerializesModels;
 public function __construct(public UserNotification $notification){}
 public function broadcastOn(): array { return [new PrivateChannel('user.'.$this->notification->user_id)]; }
 public function broadcastAs(): string { return 'notification.created'; }
 public function broadcastWith(): array { return ['notification'=>['id'=>$this->notification->id,'type'=>$this->notification->type,'title'=>$this->notification->title,'message'=>$this->notification->message,'data'=>$this->notification->data??[],'read_at'=>$this->notification->read_at?->toISOString(),'created_at'=>$this->notification->created_at?->toISOString()]]; }
}
