<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class IncidentStationAssignment extends Model
{
    protected $fillable = ['incident_id','station_id','assigned_by','assignment_type','status','assigned_at','accepted_at','accepted_by','declined_at','declined_by','decline_reason','truck_ids','personnel_ids','commander_id','notes'];
    protected function casts(): array { return ['assigned_at'=>'datetime','accepted_at'=>'datetime','declined_at'=>'datetime','truck_ids'=>'array','personnel_ids'=>'array']; }
    public function incident(): BelongsTo { return $this->belongsTo(Incident::class); }
    public function station(): BelongsTo { return $this->belongsTo(Station::class); }
    public function assigner(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
    public function accepter(): BelongsTo { return $this->belongsTo(User::class, 'accepted_by'); }
    public function commander(): BelongsTo { return $this->belongsTo(User::class, 'commander_id'); }
}
