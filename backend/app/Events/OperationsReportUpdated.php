<?php
namespace App\Events;
use App\Models\Report;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
class OperationsReportUpdated implements ShouldBroadcastNow
{
 use Dispatchable,SerializesModels;
 public function __construct(public Report $report,public string $action='updated'){}
 public function broadcastOn(): array { return [new PrivateChannel('bfp.operations')]; }
 public function broadcastAs(): string { return 'report.updated'; }
 public function broadcastWith(): array { return ['action'=>$this->action,'report'=>['id'=>$this->report->id,'reference_number'=>$this->report->reference_number,'title'=>$this->report->title,'incident_type'=>$this->report->incident_type,'severity_reported'=>$this->report->severity_reported,'verification_status'=>$this->report->verification_status,'source'=>$this->report->source,'latitude'=>$this->report->latitude,'longitude'=>$this->report->longitude,'barangay'=>$this->report->barangay,'submitted_at'=>$this->report->submitted_at?->toISOString(),'incident_id'=>$this->report->incident_id]]; }
}
