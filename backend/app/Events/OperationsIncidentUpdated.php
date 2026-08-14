<?php
namespace App\Events;
use App\Models\Incident;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
class OperationsIncidentUpdated implements ShouldBroadcastNow
{
 use Dispatchable,SerializesModels;
 public function __construct(public Incident $incident,public string $action='updated'){}
 public function broadcastOn(): array { return [new PrivateChannel('bfp.operations')]; }
 public function broadcastAs(): string { return 'incident.updated'; }
 public function broadcastWith(): array { return ['action'=>$this->action,'incident'=>['id'=>$this->incident->id,'incident_number'=>$this->incident->incident_number,'title'=>$this->incident->title,'incident_type'=>$this->incident->incident_type,'priority'=>$this->incident->priority,'status'=>$this->incident->status,'latitude'=>$this->incident->latitude,'longitude'=>$this->incident->longitude,'barangay'=>$this->incident->barangay,'updated_at'=>$this->incident->updated_at?->toISOString()]]; }
}
