<?php
namespace App\Events;
use App\Models\Incident;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
class PublicIncidentUpdated implements ShouldBroadcastNow
{
 use Dispatchable,SerializesModels;
 public function __construct(public Incident $incident){}
 public function broadcastOn(): array { return [new Channel('public-incidents')]; }
 public function broadcastAs(): string { return 'incident.public-updated'; }
 public function broadcastWith(): array { return ['incident'=>['id'=>$this->incident->id,'incident_number'=>$this->incident->incident_number,'title'=>$this->incident->title,'incident_type'=>$this->incident->incident_type,'priority'=>$this->incident->priority,'status'=>$this->incident->status,'latitude'=>$this->incident->latitude===null?null:round((float)$this->incident->latitude,3),'longitude'=>$this->incident->longitude===null?null:round((float)$this->incident->longitude,3),'barangay'=>$this->incident->barangay,'updated_at'=>$this->incident->updated_at?->toISOString()]]; }
}
